<?php

namespace App\Services;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExamService
{
    /**
     * Susun ujian baru.
     * Hanya mengambil soal aktif dan mengacak soal per kategori.
     * Urutan kategori: TWK → TIU → TKP.
     */
    public function start(User $user, string $mode): ?Exam
    {
        $quota = config('cat.quota', []);

        $cats = $mode === 'FULL'
            ? array_keys($quota)
            : [$mode];

        $questions = collect();

        foreach ($cats as $cat) {
            if (!isset($quota[$cat])) {
                throw ValidationException::withMessages([
                    'mode' => "Mode ujian {$cat} tidak tersedia.",
                ]);
            }

            $required = (int) $quota[$cat];

            // Hitung hanya soal aktif.
            $available = Question::where('category', $cat)
                ->where('is_active', true)
                ->count();

            // Jangan mulai jika soal aktif belum mencukupi.
            if ($available < $required) {
                throw ValidationException::withMessages([
                    'mode' => "Soal aktif {$cat} belum mencukupi. "
                        . "Dibutuhkan {$required} soal, tersedia {$available} soal. "
                        . "Tambahkan atau aktifkan soal terlebih dahulu.",
                ]);
            }

            // Ambil soal aktif secara acak sesuai kuota.
            $selected = Question::where('category', $cat)
                ->where('is_active', true)
                ->inRandomOrder()
                ->limit($required)
                ->get();

            $questions = $questions->merge($selected);
        }

        if ($questions->isEmpty()) {
            throw ValidationException::withMessages([
                'mode' => 'Belum ada soal aktif untuk mode ujian ini.',
            ]);
        }

        // Waktu proporsional berdasarkan kuota ujian.
        $totalQuota = array_sum($quota);
        $fullDuration = (int) config('cat.full_duration', 6000);

        $duration = (int) max(
            300,
            ceil($questions->count() * $fullDuration / $totalQuota)
        );

        if ($mode === 'FULL') {
            $duration = $fullDuration;
        }

        return DB::transaction(function () use (
            $user,
            $mode,
            $questions,
            $duration
        ) {
            $exam = Exam::create([
                'user_id' => $user->id,
                'mode' => $mode,
                'status' => 'ongoing',
                'duration_seconds' => $duration,
                'started_at' => now(),
                'ends_at' => now()->addSeconds($duration),
                'total_questions' => $questions->count(),
            ]);

            foreach ($questions->values() as $i => $question) {
                ExamAnswer::create([
                    'exam_id' => $exam->id,
                    'question_id' => $question->id,
                    'position' => $i + 1,
                ]);
            }

            return $exam;
        });
    }

    /**
     * Hitung skor akhir dan kunci ujian.
     * Aman dipanggil berulang.
     */
    public function finalize(Exam $exam): Exam
    {
        if ($exam->status === 'finished') {
            return $exam;
        }

        return DB::transaction(function () use ($exam) {
            $scores = [
                'TWK' => 0,
                'TIU' => 0,
                'TKP' => 0,
            ];

            foreach ($exam->answers()->with('question')->get() as $answer) {
                if (!$answer->question) {
                    continue;
                }

                $category = $answer->question->category;
                $score = $answer->question->scoreFor($answer->answer);

                $answer->update([
                    'score' => $score,
                ]);

                if (array_key_exists($category, $scores)) {
                    $scores[$category] += $score;
                }
            }

            $exam->fill([
                'status' => 'finished',
                'finished_at' => now(),
                'score_twk' => $scores['TWK'],
                'score_tiu' => $scores['TIU'],
                'score_tkp' => $scores['TKP'],
                'score_total' => array_sum($scores),
            ])->save();

            $breakdown = $exam->breakdown();

            $exam->passed = $breakdown !== []
                && collect($breakdown)->every(
                    fn ($result) => $result['passed']
                );

            $exam->save();

            return $exam;
        });
    }
}
