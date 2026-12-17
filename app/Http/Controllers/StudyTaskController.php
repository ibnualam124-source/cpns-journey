<?php

namespace App\Http\Controllers;

use App\Models\StudyTask;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class StudyTaskController extends Controller
{
    public function index()
    {
        return view('planner.index', ['categories' => StudyTask::CATEGORIES]);
    }

    /** Data event untuk FullCalendar. */
    public function events(Request $request): JsonResponse
    {
        $query = $request->user()->studyTasks();

        if ($request->filled('start')) {
            $query->whereDate('task_date', '>=', Carbon::parse($request->start)->toDateString());
        }
        if ($request->filled('end')) {
            $query->whereDate('task_date', '<', Carbon::parse($request->end)->toDateString());
        }

        $cats = $request->input('categories', []);
        if (is_array($cats) && count($cats) > 0) {
            $query->whereIn('category', $cats);
        }

        return response()->json($query->get()->map(function (StudyTask $t) {
            $date = $t->task_date->format('Y-m-d');
            $done = $t->status === 'completed';

            return [
                'id' => $t->id,
                'title' => ($done ? '✓ ' : '').$t->title,
                'start' => $date.'T'.substr($t->start_time, 0, 8),
                'end' => $date.'T'.substr($t->end_time, 0, 8),
                'backgroundColor' => $t->color,
                'borderColor' => $t->color,
                'classNames' => $done ? ['task-done'] : [],
                'extendedProps' => [
                    'raw_title' => $t->title,
                    'category' => $t->category,
                    'description' => $t->description,
                    'status' => $t->status,
                    'task_date' => $date,
                    'start_time' => $t->start_hm,
                    'end_time' => $t->end_hm,
                ],
            ];
        }));
    }

    /** Ringkasan panel samping: agenda hari ini + statistik minggu ini. */
    public function summary(Request $request): JsonResponse
    {
        $date = $request->filled('date') ? Carbon::parse($request->date) : today();
        $tasks = $request->user()->studyTasks();

        $day = (clone $tasks)->whereDate('task_date', $date->toDateString())->orderBy('start_time')->get()
            ->map(fn (StudyTask $t) => [
                'id' => $t->id, 'title' => $t->title, 'category' => $t->category_label,
                'color' => $t->color, 'time' => $t->start_hm.' – '.$t->end_hm,
                'done' => $t->status === 'completed',
            ]);

        $week = (clone $tasks)->whereBetween('task_date', [
            $date->copy()->startOfWeek()->toDateString(), $date->copy()->endOfWeek()->toDateString(),
        ])->where('category', '!=', 'ISTIRAHAT')->get();

        return response()->json([
            'label' => $date->translatedFormat('l, d F Y'),
            'tasks' => $day,
            'week' => [
                'total' => $week->count(),
                'done' => $week->where('status', 'completed')->count(),
                'planned_hours' => round($week->sum->duration_minutes / 60, 1),
                'done_hours' => round($week->where('status', 'completed')->sum->duration_minutes / 60, 1),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        $data['user_id'] = $request->user()->id;
        $task = StudyTask::create($data);

        return response()->json([
            'message' => 'Jadwal berhasil ditambahkan.',
            'warning' => $this->overlapWarning($task),
        ], 201);
    }

    public function update(Request $request, StudyTask $studyTask): JsonResponse
    {
        $this->authorizeOwner($request, $studyTask);
        $studyTask->update($this->validated($request));

        return response()->json([
            'message' => 'Jadwal berhasil diperbarui.',
            'warning' => $this->overlapWarning($studyTask),
        ]);
    }

    /** Drag & drop / resize di kalender. */
    public function move(Request $request, StudyTask $studyTask): JsonResponse
    {
        $this->authorizeOwner($request, $studyTask);

        $data = $request->validate([
            'task_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
        ]);
        $studyTask->update($data);

        return response()->json(['message' => 'Jadwal dipindahkan.', 'warning' => $this->overlapWarning($studyTask)]);
    }

    public function toggle(Request $request, StudyTask $studyTask): JsonResponse
    {
        $this->authorizeOwner($request, $studyTask);

        $done = $studyTask->status !== 'completed';
        $studyTask->update([
            'status' => $done ? 'completed' : 'pending',
            'completed_at' => $done ? now() : null,
        ]);

        return response()->json([
            'message' => $done ? 'Aktivitas ditandai selesai. Kerja bagus!' : 'Tanda selesai dibatalkan.',
            'status' => $studyTask->status,
        ]);
    }

    public function destroy(Request $request, StudyTask $studyTask): JsonResponse
    {
        $this->authorizeOwner($request, $studyTask);
        $studyTask->delete();

        return response()->json(['message' => 'Jadwal berhasil dihapus.']);
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(array_keys(StudyTask::CATEGORIES))],
            'task_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(['pending', 'completed'])],
        ]);

        $data['calendar_type'] = StudyTask::groupFor($data['category']);
        $data['completed_at'] = $data['status'] === 'completed' ? now() : null;

        return $data;
    }

    private function authorizeOwner(Request $request, StudyTask $task): void
    {
        abort_unless($task->user_id === $request->user()->id, 403);
    }

    /** Peringatan jika jadwal bentrok dengan aktivitas lain (selain istirahat). */
    private function overlapWarning(StudyTask $task): ?string
    {
        if ($task->category === 'ISTIRAHAT') {
            return null;
        }

        $clash = StudyTask::where('user_id', $task->user_id)
            ->where('id', '!=', $task->id)
            ->whereDate('task_date', $task->task_date->toDateString())
            ->where('category', '!=', 'ISTIRAHAT')
            ->where('start_time', '<', $task->end_time)
            ->where('end_time', '>', $task->start_time)
            ->first();

        return $clash ? "Bentrok dengan \"{$clash->title}\" ({$clash->start_hm}–{$clash->end_hm})." : null;
    }
}
