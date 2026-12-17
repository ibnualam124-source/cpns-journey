<?php

namespace App\Http\Controllers;

use App\Models\StudyTask;
use App\Services\StatsService;
use Illuminate\Http\Request;

class ProgressController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $stats = new StatsService($user);

        $exams = $user->exams()
            ->where('status', 'finished')
            ->orderBy('finished_at')
            ->get();

        $full = $exams->where('mode', 'FULL')->values();

        $scoreSeries = $full->map(fn ($exam) => [
            'label' => $exam->finished_at
                ? $exam->finished_at->format('d M Y')
                : '-',
            'total' => (int) $exam->score_total,
            'twk' => (int) $exam->score_twk,
            'tiu' => (int) $exam->score_tiu,
            'tkp' => (int) $exam->score_tkp,
        ])->values();

        // Jam belajar selama 8 minggu terakhir.
        $weeks = [];

        for ($i = 7; $i >= 0; $i--) {
            $start = now()->startOfWeek()->subWeeks($i);
            $end = $start->copy()->endOfWeek();

            $weeks[] = [
                'label' => $start->format('d M'),
                'hours' => round(
                    $stats->studyMinutes($start, $end) / 60,
                    1
                ),
            ];
        }

        // Aktivitas selesai selama 30 hari terakhir.
        $done = $user->studyTasks()
            ->where('status', 'completed')
            ->whereBetween('task_date', [
                now()->subDays(29)->toDateString(),
                today()->toDateString(),
            ])
            ->get(['category', 'start_time', 'end_time']);

        // Distribusi waktu berdasarkan kategori kalender.
        $dist = [];

        foreach (StudyTask::CATEGORIES as $key => $meta) {
            $tasks = $done->where('category', $key);

            $minutes = $tasks->sum(
                fn ($task) => $stats->taskDurationMinutes($task)
            );

            $dist[] = [
                'label' => $meta['label'],
                'color' => $meta['color'],
                'hours' => round($minutes / 60, 1),
            ];
        }

        $topics = $stats->topicPerformance();

        $weak = $topics
            ->where('n', '>=', 3)
            ->take(5)
            ->values();

        // Perubahan skor simulasi FULL.
        $trend = null;

        if ($full->count() >= 2) {
            $latest = $full->last();
            $previous = $full[$full->count() - 2];

            $trend = (int) $latest->score_total
                - (int) $previous->score_total;
        }

        $maxTotal = array_sum(config('cat.quota'))
            * config('cat.max_per_question');

        return view('progress.index', [
            'scoreSeries' => $scoreSeries,
            'weeks' => $weeks,
            'dist' => $dist,
            'accuracy' => $stats->categoryAccuracy(),
            'topics' => $topics,
            'weak' => $weak,

            'cards' => [
                'exams' => $exams->count(),
                'best' => $stats->bestFullScore(),
                'avg' => $full->count()
                    ? round($full->avg('score_total'))
                    : null,
                'streak' => $stats->streak(),
                'hours30' => round(
                    $stats->studyMinutes(
                        now()->subDays(29),
                        today()
                    ) / 60,
                    1
                ),
                'practice' => $user->practiceAnswers()->count(),
            ],

            'trend' => $trend,
            'maxTotal' => $maxTotal,
        ]);
    }
}
