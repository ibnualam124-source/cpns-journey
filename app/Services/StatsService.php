<?php

namespace App\Services;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StatsService
{
    public function __construct(private User $user) {}

    /**
     * Menghitung durasi aktivitas berdasarkan start_time dan end_time.
     */
    public function taskDurationMinutes(object $task): int
    {
        if (! $task->start_time || ! $task->end_time) {
            return 0;
        }

        $start = Carbon::parse($task->start_time);
        $end = Carbon::parse($task->end_time);

        // Jika aktivitas melewati tengah malam.
        if ($end->lessThan($start)) {
            $end->addDay();
        }

        return (int) ($end->getTimestamp() - $start->getTimestamp()) / 60;
    }

    public function topicPerformance(): Collection
    {
        $max = max(1, (int) config('cat.max_per_question', 5));

        $exam = DB::table('exam_answers')
            ->join('exams', 'exams.id', '=', 'exam_answers.exam_id')
            ->join('questions', 'questions.id', '=', 'exam_answers.question_id')
            ->where('exams.user_id', $this->user->id)
            ->where('exams.status', 'finished')
            ->whereNotNull('exam_answers.answer')
            ->select('questions.category', 'questions.topic', 'exam_answers.score');

        $practice = DB::table('practice_answers')
            ->join('questions', 'questions.id', '=', 'practice_answers.question_id')
            ->where('practice_answers.user_id', $this->user->id)
            ->select('questions.category', 'questions.topic', 'practice_answers.score');

        return DB::query()
            ->fromSub($exam->unionAll($practice), 't')
            ->selectRaw("category, COALESCE(topic, 'Umum') AS topic, COUNT(*) AS n, AVG(score) AS avg_score")
            ->groupBy('category', 'topic')
            ->get()
            ->map(fn ($row) => (object) [
                'category' => $row->category,
                'topic' => $row->topic,
                'n' => (int) $row->n,
                'avg_score' => round((float) $row->avg_score, 2),
                'pct' => min(100, max(0, round(((float) $row->avg_score / $max) * 100))),
            ])
            ->sortBy('pct')
            ->values();
    }

    public function categoryAccuracy(): array
    {
        $topics = $this->topicPerformance()->groupBy('category');
        $result = [];

        foreach (array_keys(config('cat.categories', [])) as $category) {
            $group = $topics->get($category);

            if (! $group || $group->isEmpty()) {
                $result[$category] = null;
                continue;
            }

            $totalQuestions = $group->sum('n');
            $totalScore = $group->sum(
                fn ($item) => $item->avg_score * $item->n
            );

            $max = max(1, (int) config('cat.max_per_question', 5));

            $result[$category] = round(
                ($totalScore / ($totalQuestions * $max)) * 100
            );
        }

        return $result;
    }

    /**
     * Total menit belajar CPNS dalam rentang tanggal.
     */
    public function studyMinutes(Carbon $from, Carbon $to): int
    {
        $tasks = $this->user->studyTasks()
            ->whereIn('category', ['TWK', 'TIU', 'TKP'])
            ->where('status', 'completed')
            ->whereBetween('task_date', [
                $from->toDateString(),
                $to->toDateString(),
            ])
            ->get(['start_time', 'end_time']);

        return (int) $tasks->sum(
            fn ($task) => $this->taskDurationMinutes($task)
        );
    }

    public function streak(): int
    {
        $days = $this->user->studyTasks()
            ->whereIn('category', ['TWK', 'TIU', 'TKP'])
            ->where('status', 'completed')
            ->where('task_date', '<=', today()->toDateString())
            ->pluck('task_date')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->unique()
            ->values();

        $cursor = today();

        if (! $days->contains($cursor->toDateString())) {
            $cursor = $cursor->copy()->subDay();
        }

        $streak = 0;

        while ($days->contains($cursor->toDateString())) {
            $streak++;
            $cursor->subDay();
        }

        return $streak;
    }

    public function bestFullScore(): ?int
    {
        $score = $this->user->exams()
            ->where('mode', 'FULL')
            ->where('status', 'finished')
            ->max('score_total');

        return $score !== null ? (int) $score : null;
    }
}
