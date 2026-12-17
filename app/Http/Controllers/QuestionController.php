<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\PracticeAnswer;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class QuestionController extends Controller
{
    private const KEYS = ['A', 'B', 'C', 'D', 'E'];

    public function index(Request $request)
    {
        $uid = $request->user()->id;
        $query = Question::query();

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }
        if ($request->filled('topic')) {
            $query->where('topic', $request->topic);
        }
        if ($request->filled('q')) {
            $query->where('question', 'like', '%'.$request->q.'%');
        }
        if ($request->filter === 'unanswered') {
            $query->whereNotIn('id', $this->answeredIds($uid));
        } elseif ($request->filter === 'wrong') {
            $query->whereIn('id', $this->wrongIds($uid));
        }

        $counts = Question::select('category', DB::raw('count(*) as n'))->groupBy('category')->pluck('n', 'category');

        return view('bank.index', [
            'questions' => $query->latest('id')->paginate(15)->withQueryString(),
            'counts' => $counts,
            'topics' => Question::whereNotNull('topic')->distinct()->orderBy('topic')->pluck('topic'),
            'accuracy' => (new StatsService($request->user()))->categoryAccuracy(),
            'wrongCount' => count($this->wrongIds($uid)),
        ]);
    }

    public function create()
    {
        return view('bank.form', ['question' => new Question(['category' => 'TWK', 'options' => []]), 'keys' => self::KEYS]);
    }

    public function store(Request $request)
    {
       $data = $this->validated($request);
        $data['created_by'] = $request->user()->id;
        $data['is_active'] = true;

Question::create($data);

        return redirect()->route('bank.index')->with('success', 'Soal berhasil ditambahkan.');
    }

    public function edit(Question $question)
    {
        return view('bank.form', ['question' => $question, 'keys' => self::KEYS]);
    }

    public function update(Request $request, Question $question)
    {
        $question->update($this->validated($request));

        return redirect()->route('bank.index')->with('success', 'Soal berhasil diperbarui.');
    }

    public function destroy(Question $question)
    {
        $question->delete();

        return redirect()->route('bank.index')->with('success', 'Soal dihapus.');
    }

    /* ---------- Latihan ---------- */

    
public function practice(Request $request)
{
    $uid = $request->user()->id;

    $request->validate([
        'category' => ['nullable', Rule::in(array_keys(config('cat.categories')))],
        'count' => ['nullable', 'integer', 'min:1', 'max:100'],
    ]);

    $query = Question::query();

    if ($request->filled('category')) {
        $query->where('category', $request->category);
    }

    if ($request->filled('topic')) {
        $query->where('topic', $request->topic);
    }

    if ($request->filter === 'wrong') {
        $query->whereIn('id', $this->wrongIds($uid));
    } elseif ($request->filter === 'unanswered') {
        $query->whereNotIn('id', $this->answeredIds($uid));
    }

    $set = $query->inRandomOrder()
        ->limit((int) ($request->count ?: 10))
        ->get();

    if ($set->isEmpty()) {
        return redirect()->route('bank.index')
            ->with('error', 'Tidak ada soal yang cocok dengan pilihan latihan tersebut.');
    }

    return view('bank.practice', [
        'payload' => $set->map(fn (Question $q) => [
            'id' => $q->id,
            'category' => $q->category,
            'topic' => $q->topic,
            'question' => $q->question,

            'options' => collect($q->options ?? [])
                ->map(fn ($option) => [
                    'key' => $option['key'] ?? $option['value'] ?? '',
                    'text' => $option['text'] ?? $option['label'] ?? '',
                    'score' => $option['score'] ?? null,
                ])
                ->values()
                ->all(),

            'answer' => $q->bestKey(),
            'explanation' => $q->explanation,
        ])->values(),
    ]);
}

    /* ---------- Impor CSV ---------- */

public function practiceAnswer(Request $request)
{
    $data = $request->validate([
        'question_id' => ['required', 'exists:questions,id'],
        'answer' => ['required', Rule::in(self::KEYS)],
    ]);

    $question = Question::findOrFail($data['question_id']);

    $score = $question->scoreFor($data['answer']);

    PracticeAnswer::updateOrCreate(
        [
            'user_id' => $request->user()->id,
            'question_id' => $question->id,
        ],
        [
            'answer' => $data['answer'],
            'score' => $score,
        ]
    );

    return response()->json([
        'score' => $score,
        'correct_key' => $question->bestKey(),
    ]);
}

    public function import(Request $request)
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $first = fgets($handle);
        $delim = substr_count($first, ';') > substr_count($first, ',') ? ';' : ',';
        rewind($handle);

        $ok = 0;
        $errors = [];
        $row = 0;
        while (($cols = fgetcsv($handle, 0, $delim)) !== false) {
            $row++;
            if ($row === 1) {
                $cols[0] = ltrim($cols[0], "\xEF\xBB\xBF");
                if (strtolower(trim($cols[0])) === 'category') {
                    continue;
                }
            }
            if (count(array_filter($cols, 'strlen')) === 0) {
                continue;
            }

            [$cat, $topic, $text] = [strtoupper(trim($cols[0] ?? '')), trim($cols[1] ?? ''), trim($cols[2] ?? '')];
            $answer = strtoupper(trim($cols[8] ?? ''));
            $options = [];
            $scores = $cat === 'TKP' ? array_map('intval', explode('|', $answer)) : [];

            foreach (self::KEYS as $i => $key) {
                $t = trim($cols[3 + $i] ?? '');
                if ($t !== '') {
                    $options[] = ['key' => $key, 'text' => $t, 'score' => $cat === 'TKP' ? ($scores[$i] ?? 0) : null];
                }
            }

            $valid = in_array($cat, array_keys(config('cat.categories')), true)
    && $text !== ''
    && count($options) === 5
    && (
        $cat === 'TKP'
            ? count($scores) === 5
                && min($scores) >= 1
                && max($scores) <= 5
            : in_array($answer, array_column($options, 'key'), true)
    );

            if (! $valid) {
                $errors[] = $row;
                continue;
            }

           Question::create([
            'category' => $cat,
            'topic' => $topic ?: null,
            'question' => $text,
            'options' => $options,
            'answer' => $cat === 'TKP' ? null : $answer,
            'explanation' => trim($cols[9] ?? '') ?: null,
            'created_by' => $request->user()->id,
            'is_active' => true,
             ]);
            $ok++;
        }
        fclose($handle);

        $msg = "$ok soal berhasil diimpor.";
        if ($errors) {
            $msg .= ' Baris dilewati karena tidak valid: '.implode(', ', array_slice($errors, 0, 15)).'.';
        }

        return redirect()->route('bank.index')->with($ok ? 'success' : 'error', $msg);
    }

    public function template()
    {
        $csv = "category,topic,question,option_a,option_b,option_c,option_d,option_e,answer,explanation\n"
            ."TWK,Pancasila,\"Sila ke-3 Pancasila berbunyi...\",Ketuhanan Yang Maha Esa,Kemanusiaan yang adil dan beradab,Persatuan Indonesia,Kerakyatan,Keadilan sosial,C,\"Sila ketiga: Persatuan Indonesia.\"\n"
            ."TKP,Pelayanan Publik,\"Contoh soal TKP (kolom answer = skor opsi A..E dipisah |)\",Opsi terbaik,Opsi baik,Opsi cukup,Opsi kurang,Opsi terburuk,5|4|3|2|1,\"Pembahasan singkat\"\n";

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-soal.csv"',
        ]);
    }

    /* ---------- helper ---------- */

    private function validated(Request $request): array
    {
        $request->validate([
            'category' => ['required', Rule::in(array_keys(config('cat.categories')))],
            'topic' => ['nullable', 'string', 'max:80'],
            'question' => ['required', 'string'],
            'options' => ['required', 'array'],
            'options.A' => ['required', 'string'],
            'options.B' => ['required', 'string'],
            'options.C' => ['required', 'string'],
            'options.D' => ['required', 'string'],
            'options.E' => ['required', 'string'],
            'explanation' => ['nullable', 'string'],
        ]);

        $cat = $request->category;
        $options = [];
        foreach (self::KEYS as $key) {
            $text = trim((string) $request->input("options.$key"));
            if ($text === '') {
                continue;
            }
            $options[] = ['key' => $key, 'text' => $text,
                'score' => $cat === 'TKP' ? max(1, min(5, (int) $request->input("scores.$key", 1))) : null];
        }

        $keys = array_column($options, 'key');
        if ($cat !== 'TKP') {
            $request->validate(['answer' => ['required', Rule::in($keys)]], ['answer.required' => 'Pilih kunci jawaban.', 'answer.in' => 'Kunci jawaban harus salah satu opsi yang terisi.']);
        }

        return [
            'category' => $cat,
            'topic' => $request->topic ?: null,
            'question' => trim($request->question),
            'options' => $options,
            'answer' => $cat === 'TKP' ? null : $request->answer,
            'explanation' => $request->explanation ?: null,
        ];
    }

    private function answeredIds(int $uid): array
    {
        return DB::table('practice_answers')->where('user_id', $uid)->pluck('question_id')
            ->merge(DB::table('exam_answers')->join('exams', 'exams.id', '=', 'exam_answers.exam_id')
                ->where('exams.user_id', $uid)->where('exams.status', 'finished')
                ->whereNotNull('exam_answers.answer')->pluck('exam_answers.question_id'))
            ->unique()->values()->all();
    }

    /** Soal yang jawaban terakhirnya belum bernilai penuh. */
    private function wrongIds(int $uid): array
    {
        $max = config('cat.max_per_question');
        $wrong = [];
        $latest = [];

        foreach (DB::table('practice_answers')->where('user_id', $uid)->orderBy('id')->get(['question_id', 'score']) as $r) {
            $latest[$r->question_id] = $r->score;
        }
        foreach (DB::table('exam_answers')->join('exams', 'exams.id', '=', 'exam_answers.exam_id')
            ->where('exams.user_id', $uid)->where('exams.status', 'finished')->whereNotNull('exam_answers.answer')
            ->orderBy('exams.finished_at')->get(['exam_answers.question_id', 'exam_answers.score']) as $r) {
            $latest[$r->question_id] = $r->score;
        }
        foreach ($latest as $qid => $score) {
            if ($score < $max) {
                $wrong[] = $qid;
            }
        }

        return $wrong;
    }
}
