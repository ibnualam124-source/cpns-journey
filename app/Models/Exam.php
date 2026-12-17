<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Exam extends Model
{
    protected $fillable = [
        'user_id', 'mode', 'status', 'duration_seconds', 'started_at', 'ends_at',
        'finished_at', 'total_questions', 'score_twk', 'score_tiu', 'score_tkp',
        'score_total', 'passed',
    ];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime',
            'ends_at' => 'datetime',
            'finished_at' => 'datetime',
            'passed' => 'boolean',
        ];
    }

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
    public function answers(): HasMany { return $this->hasMany(ExamAnswer::class)->orderBy('position'); }

    public function isOngoing(): bool { return $this->status === 'ongoing'; }

    public function remainingSeconds(): int
    {
        return max(0, $this->ends_at->getTimestamp() - now()->getTimestamp());
    }

    public function modeLabel(): string
    {
        return $this->mode === 'FULL' ? 'SKD Lengkap' : 'Latihan '.$this->mode;
    }

    /**
     * Rincian per kategori: skor, skor maksimum, ambang batas (diskalakan
     * dengan jumlah soal yang dikerjakan) dan status lulus.
     */
    public function breakdown(): array
    {
        $counts = $this->answers()->join('questions', 'questions.id', '=', 'exam_answers.question_id')
            ->selectRaw('questions.category as cat, count(*) as n')
            ->groupBy('questions.category')->pluck('n', 'cat');

        $out = [];
        foreach (config('cat.passing') as $cat => $pass) {
            $n = (int) ($counts[$cat] ?? 0);
            if ($n === 0) {
                continue;
            }
            $score = (int) $this->{'score_'.strtolower($cat)};
            $max = $n * config('cat.max_per_question');
            $threshold = (int) ceil($pass * $n / config('cat.quota')[$cat]);
            $out[$cat] = [
                'label' => config('cat.categories')[$cat],
                'count' => $n,
                'score' => $score,
                'max' => $max,
                'threshold' => $threshold,
                'passed' => $score >= $threshold,
            ];
        }

        return $out;
    }
}
