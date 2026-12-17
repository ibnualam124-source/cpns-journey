<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\Question;
use App\Services\ExamService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExamController extends Controller
{
    public function __construct(private ExamService $service) {}

    public function index(Request $request)
    {
        $user = $request->user();

        // Hanya hitung soal aktif untuk pilihan Simulasi CAT.
        $avail = Question::where('is_active', true)
            ->selectRaw('category, count(*) as n')
            ->groupBy('category')
            ->pluck('n', 'category');

        $ongoing = $user->exams()
            ->where('status', 'ongoing')
            ->latest()
            ->first();

        if ($ongoing && $ongoing->ends_at->isPast()) {
            $this->service->finalize($ongoing);
            $ongoing = null;
        }

        $modes = [];

        foreach ([
            'FULL' => ['SKD Lengkap', array_keys(config('cat.quota'))],
            'TWK' => ['Latihan TWK', ['TWK']],
            'TIU' => ['Latihan TIU', ['TIU']],
            'TKP' => ['Latihan TKP', ['TKP']],
        ] as $mode => [$label, $cats]) {

            $questionsCount = collect($cats)->sum(
                fn ($category) => min(
                    (int) ($avail[$category] ?? 0),
                    (int) config("cat.quota.{$category}", 0)
                )
            );

            $totalQuota = array_sum(config('cat.quota'));
            $fullDuration = (int) config('cat.full_duration');

            $seconds = $mode === 'FULL'
                && $questionsCount >= $totalQuota
                    ? $fullDuration
                    : max(
                        300,
                        (int) ceil(
                            $questionsCount * $fullDuration / $totalQuota
                        )
                    );

        $canStart = collect($cats)->every(
             fn ($category) =>
                (int) ($avail[$category] ?? 0)
                >= (int) config("cat.quota.{$category}", 0)
             );

        $modes[$mode] = [
            'label' => $label,
            'questions' => $questionsCount,
            'minutes' => (int) ceil($seconds / 60),
            'can_start' => $canStart,
        ];
        }

        return view('cat.index', [
            'modes' => $modes,
            'ongoing' => $ongoing,
            'quota' => config('cat.quota'),
            'available' => $avail,

            // Riwayat ujian lama tetap ditampilkan.
            'recent' => $user->exams()
                ->where('status', 'finished')
                ->latest('finished_at')
                ->take(5)
                ->get(),
        ]);
    }

    public function start(Request $request)
    {
        $data = $request->validate([
            'mode' => [
                'required',
                Rule::in(['FULL', 'TWK', 'TIU', 'TKP']),
            ],
        ]);

        $user = $request->user();

        $ongoing = $user->exams()
            ->where('status', 'ongoing')
            ->where('ends_at', '>', now())
            ->latest()
            ->first();

        if ($ongoing) {
            return redirect()
                ->route('cat.show', $ongoing)
                ->with(
                    'error',
                    'Masih ada ujian yang sedang berjalan. Selesaikan dulu.'
                );
        }

        // Tutup ujian lama yang waktunya sudah habis.
        foreach (
            $user->exams()->where('status', 'ongoing')->get()
            as $stale
        ) {
            $this->service->finalize($stale);
        }

        try {
            $exam = $this->service->start($user, $data['mode']);
        } catch (ValidationException $exception) {
            return back()->with(
                'error',
                collect($exception->errors())->flatten()->first()
            );
        }

        if (!$exam) {
            return back()->with(
                'error',
                'Belum ada soal aktif untuk mode ini. Tambahkan soal di Bank Soal.'
            );
        }

        return redirect()->route('cat.show', $exam);
    }

    public function show(Request $request, Exam $exam)
    {
        $this->own($request, $exam);

        if ($exam->isOngoing() && $exam->ends_at->isPast()) {
            $this->service->finalize($exam);
        }

        if (!$exam->isOngoing()) {
            return redirect()->route('results.show', $exam);
        }

        $rows = $exam->answers()
            ->with('question')
            ->get()
            ->map(fn (ExamAnswer $answer) => [
                'qid' => $answer->question_id,
                'category' => $answer->question->category,
                'topic' => $answer->question->topic,
                'question' => $answer->question->question,

                // Kunci dan skor tidak dikirim ke browser selama ujian.
                'options' => collect($answer->question->options)
                    ->map(fn ($option) => [
                        'key' => $option['value'] ?? $option['key'] ?? '',
                        'text' => $option['label'] ?? $option['text'] ?? '',
                    ])
                    ->all(),

                'doubtful' => $answer->doubtful,
            ]);

        return view('cat.work', [
            'exam' => $exam,
            'payload' => [
                'rows' => $rows,
                'remaining' => $exam->remainingSeconds(),
            ],
        ]);
    }

    public function answer(Request $request, Exam $exam)
    {
        $this->own($request, $exam);

        if (!$exam->isOngoing() || $exam->ends_at->isPast()) {
            return response()->json([
                'message' => 'Waktu ujian telah habis.',
                'expired' => true,
            ], 409);
        }

        $data = $request->validate([
            'question_id' => ['required', 'integer'],
            'answer' => [
                'nullable',
                Rule::in(['A', 'B', 'C', 'D', 'E']),
            ],
            'doubtful' => ['required', 'boolean'],
        ]);

        $row = $exam->answers()
            ->where('question_id', $data['question_id'])
            ->firstOrFail();

        $row->update([
            'answer' => $data['answer'],
            'doubtful' => $data['doubtful'],
        ]);

        return response()->json(['ok' => true]);
    }

    public function finish(Request $request, Exam $exam)
    {
        $this->own($request, $exam);

        $this->service->finalize($exam);

        $url = route('results.show', $exam);

        return $request->expectsJson()
            ? response()->json(['redirect' => $url])
            : redirect($url);
    }

    private function own(Request $request, Exam $exam): void
    {
        abort_unless(
            $exam->user_id === $request->user()->id,
            403
        );
    }
}
