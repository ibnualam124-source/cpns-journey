<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use Illuminate\Http\Request;

class ResultController extends Controller
{
    public function index(Request $request)
    {
        $q = $request->user()->exams()
            ->where('status', 'finished');

        if ($request->filled('mode')) {
            $q->where('mode', $request->mode);
        }

        return view('results.index', [
            'exams' => $q->latest('finished_at')
                ->paginate(10)
                ->withQueryString(),
            'all' => $request->user()->exams()
                ->where('status', 'finished')
                ->count(),
        ]);
    }

    public function show(Request $request, Exam $exam)
    {
        abort_unless(
            $exam->user_id === $request->user()->id,
            403
        );

        if ($exam->isOngoing()) {
            return redirect()->route('cat.show', $exam);
        }

        $answers = $exam->answers()
            ->with('question')
            ->get();

        $filter = $request->query('filter', 'all');

        $max = (int) config('cat.max_per_question', 5);

        $isTKP = $exam->mode === 'TKP';

        $shown = match ($filter) {
            'wrong' => $answers->filter(
                fn ($a) => $a->answer
                    && $a->score < $max
            ),
            'score_1' => $answers->filter(
                fn ($a) => $a->question?->category === 'TKP'
                    && $a->answer
                    && $a->score === 1
            ),
            'score_2' => $answers->filter(
                fn ($a) => $a->question?->category === 'TKP'
                    && $a->answer
                    && $a->score === 2
            ),
            'score_3' => $answers->filter(
                fn ($a) => $a->question?->category === 'TKP'
                    && $a->answer
                    && $a->score === 3
            ),
            'score_4' => $answers->filter(
                fn ($a) => $a->question?->category === 'TKP'
                    && $a->answer
                    && $a->score === 4
            ),
            'empty' => $answers->filter(
                fn ($a) => !$a->answer
            ),
            'doubt' => $answers->filter(
                fn ($a) => $a->doubtful
            ),
            default => $answers,
        };

        $summary = [
            'right' => $answers->filter(
                fn ($a) => $a->answer && $a->score >= $max
            )->count(),
            'wrong' => $answers->filter(
                fn ($a) => $a->answer && $a->score < $max
            )->count(),
            'empty' => $answers->filter(
                fn ($a) => !$a->answer
            )->count(),
            'doubt' => $answers->where('doubtful', true)->count(),
        ];

        $tkpDistribution = [
            1 => 0,
            2 => 0,
            3 => 0,
            4 => 0,
            5 => 0,
        ];

        foreach ($answers as $answer) {
            if (
                $answer->question?->category === 'TKP'
                && $answer->answer
            ) {
                $score = (int) $answer->score;

                if (array_key_exists($score, $tkpDistribution)) {
                    $tkpDistribution[$score]++;
                }
            }
        }

        $tkpAnswered = array_sum($tkpDistribution);

        return view('results.show', [
            'exam' => $exam,
            'breakdown' => $exam->breakdown(),
            'answers' => $shown,
            'filter' => $filter,
            'summary' => $summary,
            'isTKP' => $isTKP,
            'tkpDistribution' => $tkpDistribution,
            'tkpAnswered' => $tkpAnswered,
            'tkpAverage' => $tkpAnswered
                ? round(
                    collect($answers)
                        ->filter(fn ($a) =>
                            $a->question?->category === 'TKP'
                            && $a->answer
                        )
                        ->sum('score') / $tkpAnswered,
                    2
                )
                : 0,
            'duration' => $exam->finished_at
                ? $exam->started_at->diffInMinutes(
                    $exam->finished_at
                )
                : 0,
        ]);
    }
}
