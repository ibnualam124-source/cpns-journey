<?php

namespace Tests\Feature;

use App\Models\Exam;
use App\Models\Question;
use App\Models\StudyTask;
use App\Models\User;
use Database\Seeders\QuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AppFlowTest extends TestCase
{
    use RefreshDatabase;

    private function user(): User
    {
        return User::factory()->create();
    }

    private function taskPayload(array $o = []): array
    {
        return $o + ['title' => 'Belajar TIU', 'category' => 'TIU', 'task_date' => '2026-12-01',
            'start_time' => '08:00', 'end_time' => '10:00', 'status' => 'pending'];
    }

    public function test_guest_is_redirected_to_login(): void
    {
        foreach (['/', '/study-planner', '/bank-soal', '/simulasi', '/hasil', '/progress', '/formasi', '/dokumen', '/pengaturan'] as $url) {
            $this->get($url)->assertRedirect('/login');
        }
    }

    public function test_register_login_logout(): void
    {
        $this->post('/daftar', ['name' => 'Budi', 'email' => 'b@x.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertRedirect('/');
        $this->assertAuthenticated();
        $this->post('/logout')->assertRedirect('/login');
        $this->post('/login', ['email' => 'b@x.id', 'password' => 'salah'])->assertSessionHasErrors('email');
        $this->post('/login', ['email' => 'b@x.id', 'password' => 'rahasia123'])->assertRedirect('/');
    }

    public function test_first_registration_claims_orphan_tasks(): void
    {
        StudyTask::create($this->taskPayload(['calendar_type' => 'CPNS']));
        $this->post('/daftar', ['name' => 'A', 'email' => 'a@x.id', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123']);
        $this->assertSame(auth()->id(), StudyTask::first()->user_id);
    }

    public function test_all_pages_render_for_logged_in_user(): void
    {
        $this->seed(QuestionSeeder::class);
        $u = $this->user();
        foreach (['/', '/study-planner', '/bank-soal', '/bank-soal/tambah', '/simulasi', '/hasil', '/progress', '/formasi', '/formasi/tambah', '/dokumen', '/pengaturan', '/bank-soal/template.csv', '/bank-soal/latihan?count=5'] as $url) {
            $this->actingAs($u)->get($url)->assertOk();
        }
    }

    public function test_planner_crud_complete_and_ownership(): void
    {
        $u = $this->user();
        $other = $this->user();

        $this->actingAs($u)->postJson('/study-planner', $this->taskPayload())->assertCreated();
        $t = StudyTask::first();
        $this->assertSame($u->id, $t->user_id);
        $this->assertSame('CPNS', $t->calendar_type);

        // kategori baru tersimpan (dulu enum DB)
        $this->postJson('/study-planner', $this->taskPayload(['category' => 'SKRIPSI', 'start_time' => '13:00', 'end_time' => '14:00']))->assertCreated();
        $this->assertSame('KULIAH', StudyTask::where('category', 'SKRIPSI')->first()->calendar_type);

        $this->postJson('/study-planner', $this->taskPayload(['category' => 'ngawur']))->assertStatus(422);
        $this->postJson('/study-planner', $this->taskPayload(['end_time' => '07:00']))->assertStatus(422);

        // bentrok
        $this->postJson('/study-planner', $this->taskPayload(['title' => 'Bentrok', 'start_time' => '09:00', 'end_time' => '11:00']))
            ->assertCreated()->assertJsonPath('warning', fn ($w) => str_contains($w, 'Bentrok'));
        // istirahat tidak memicu bentrok
        $this->postJson('/study-planner', $this->taskPayload(['category' => 'ISTIRAHAT', 'start_time' => '09:00', 'end_time' => '09:30']))
            ->assertCreated()->assertJsonPath('warning', null);

        $this->putJson("/study-planner/{$t->id}", $this->taskPayload(['title' => 'Edit', 'category' => 'TWK']))->assertOk();
        $this->assertSame('Edit', $t->fresh()->title);

        $this->patchJson("/study-planner/{$t->id}/toggle")->assertOk()->assertJsonPath('status', 'completed');
        $this->assertNotNull($t->fresh()->completed_at);
        $this->patchJson("/study-planner/{$t->id}/toggle")->assertJsonPath('status', 'pending');

        $this->patchJson("/study-planner/{$t->id}/move", ['task_date' => '2026-12-02', 'start_time' => '10:00', 'end_time' => '11:00'])->assertOk();
        $this->assertSame('2026-12-02', $t->fresh()->task_date->toDateString());

        $this->getJson('/study-planner/events?start=2026-12-01&end=2026-12-31&categories[]=TWK')->assertOk()->assertJsonCount(1);
        $this->getJson('/study-planner/summary?date=2026-12-02')->assertOk()->assertJsonPath('tasks.0.title', 'Edit');

        // user lain tidak boleh menyentuh
        $this->actingAs($other)->putJson("/study-planner/{$t->id}", $this->taskPayload())->assertForbidden();
        $this->actingAs($other)->deleteJson("/study-planner/{$t->id}")->assertForbidden();
        $this->actingAs($other)->getJson('/study-planner/events')->assertJsonCount(0);

        $this->actingAs($u)->deleteJson("/study-planner/{$t->id}")->assertOk();
        $this->assertNull(StudyTask::find($t->id));
    }

    public function test_full_exam_flow_and_scoring(): void
    {
        $this->seed(QuestionSeeder::class);
        $u = $this->user();

        $resp = $this->actingAs($u)->post('/simulasi/mulai', ['mode' => 'FULL']);
        $exam = Exam::first();
        $resp->assertRedirect("/simulasi/{$exam->id}");
        $this->assertSame(Question::count(), $exam->total_questions);
        $this->assertSame(Question::count(), $exam->answers()->count());

        // tidak boleh mulai dua ujian bersamaan
        $this->post('/simulasi/mulai', ['mode' => 'TWK'])->assertRedirect("/simulasi/{$exam->id}");
        $this->assertSame(1, Exam::count());

        // halaman ujian tidak membocorkan kunci
        $html = $this->get("/simulasi/{$exam->id}")->assertOk()->getContent();
        $this->assertStringNotContainsString('"score"', $html);

        // jawab: semua TWK/TIU benar, TKP opsi terbaik
        foreach ($exam->answers()->with('question')->get() as $a) {
            $this->postJson("/simulasi/{$exam->id}/jawab", ['question_id' => $a->question_id, 'answer' => $a->question->bestKey(), 'doubtful' => false])->assertOk();
        }
        // jawaban orang lain / soal asing ditolak
        $this->actingAs($this->user())->postJson("/simulasi/{$exam->id}/jawab", ['question_id' => 1, 'answer' => 'A', 'doubtful' => false])->assertForbidden();

        $this->actingAs($u)->postJson("/simulasi/{$exam->id}/selesai")->assertOk()->assertJsonPath('redirect', url("/hasil/{$exam->id}"));
        $exam->refresh();
        $nTwk = Question::where('category', 'TWK')->count();
        $nTiu = Question::where('category', 'TIU')->count();
        $nTkp = Question::where('category', 'TKP')->count();
        $this->assertSame($nTwk * 5, $exam->score_twk);
        $this->assertSame($nTiu * 5, $exam->score_tiu);
        $this->assertSame($nTkp * 5, $exam->score_tkp);
        $this->assertTrue($exam->passed);

        // setelah selesai, jawaban ditolak & halaman diarahkan ke hasil
        $a = $exam->answers()->first();
        $this->postJson("/simulasi/{$exam->id}/jawab", ['question_id' => $a->question_id, 'answer' => 'A', 'doubtful' => false])->assertStatus(409);
        $this->get("/simulasi/{$exam->id}")->assertRedirect("/hasil/{$exam->id}");
        $this->get("/hasil/{$exam->id}")->assertOk()->assertSee('Memenuhi passing grade');
        $this->get("/hasil/{$exam->id}?filter=wrong")->assertOk();
        $this->actingAs($this->user())->get("/hasil/{$exam->id}")->assertForbidden();
    }

    public function test_exam_scoring_wrong_empty_and_tkp_weights(): void
    {
        $this->seed(QuestionSeeder::class);
        $u = $this->user();
        $this->actingAs($u)->post('/simulasi/mulai', ['mode' => 'TKP']);
        $exam = Exam::first();
        $rows = $exam->answers()->with('question')->get();

        // jawab satu dengan skor terburuk, satu dengan skor terbaik, sisanya kosong
        $worst = collect($rows[0]->question->options)->sortBy('score')->first()['key'];
        $this->postJson("/simulasi/{$exam->id}/jawab", ['question_id' => $rows[0]->question_id, 'answer' => $worst, 'doubtful' => true]);
        $this->postJson("/simulasi/{$exam->id}/jawab", ['question_id' => $rows[1]->question_id, 'answer' => $rows[1]->question->bestKey(), 'doubtful' => false]);
        $this->postJson("/simulasi/{$exam->id}/selesai");

        $this->assertSame(1 + 5, $exam->fresh()->score_tkp);
        $this->assertFalse($exam->fresh()->passed);
    }

    public function test_expired_exam_is_auto_finalized(): void
    {
        $this->seed(QuestionSeeder::class);
        $u = $this->user();
        $this->actingAs($u)->post('/simulasi/mulai', ['mode' => 'TWK']);
        $exam = Exam::first();
        $this->postJson("/simulasi/{$exam->id}/jawab", ['question_id' => $exam->answers()->first()->question_id, 'answer' => 'A', 'doubtful' => false]);
        $exam->update(['ends_at' => now()->subMinute()]);

        $this->postJson("/simulasi/{$exam->id}/jawab", ['question_id' => $exam->answers()->first()->question_id, 'answer' => 'B', 'doubtful' => false])->assertStatus(409);
        $this->get("/simulasi/{$exam->id}")->assertRedirect("/hasil/{$exam->id}");
        $this->assertSame('finished', $exam->fresh()->status);
    }

    public function test_practice_records_answers_and_wrong_filter(): void
    {
        $this->seed(QuestionSeeder::class);
        $u = $this->user();
        $q = Question::where('category', 'TWK')->first();
        $wrongKey = $q->answer === 'A' ? 'B' : 'A';

        $this->actingAs($u)->postJson('/bank-soal/latihan/jawab', ['question_id' => $q->id, 'answer' => $wrongKey])
            ->assertOk()->assertJson(['score' => 0, 'correct_key' => $q->answer]);
        $this->postJson('/bank-soal/latihan/jawab', ['question_id' => $q->id, 'answer' => 'Z'])->assertStatus(422);

        $this->get('/bank-soal?filter=wrong')->assertOk()->assertSee(substr($q->question, 0, 30));
        $this->get('/bank-soal/latihan?filter=wrong')->assertOk();

        // setelah dijawab benar, tidak lagi masuk "salah"
        $this->postJson('/bank-soal/latihan/jawab', ['question_id' => $q->id, 'answer' => $q->answer])->assertJson(['score' => 5]);
        $this->get('/bank-soal/latihan?filter=wrong')->assertRedirect('/bank-soal');
        $this->get('/progress')->assertOk();
    }

    public function test_question_crud_and_csv_import(): void
    {
        $u = $this->user();
        $this->actingAs($u)->post('/bank-soal', [
            'category' => 'TIU', 'topic' => 'Numerik', 'question' => '2+2?',
            'options' => ['A' => '3', 'B' => '4', 'C' => '5', 'D' => '6', 'E' => ''], 'answer' => 'B',
        ])->assertRedirect('/bank-soal');
        $q = Question::first();
        $this->assertCount(4, $q->options);
        $this->assertSame(5, $q->scoreFor('B'));
        $this->assertSame(0, $q->scoreFor('A'));

        // kunci yang menunjuk opsi kosong ditolak
        $this->post('/bank-soal', ['category' => 'TIU', 'question' => 'x', 'options' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4', 'E' => ''], 'answer' => 'E'])->assertSessionHasErrors('answer');

        $this->post('/bank-soal', [
            'category' => 'TKP', 'question' => 'Sikap?', 'options' => ['A' => 'a', 'B' => 'b', 'C' => 'c', 'D' => 'd'],
            'scores' => ['A' => 5, 'B' => 4, 'C' => 2, 'D' => 1],
        ])->assertRedirect('/bank-soal');
        $tkp = Question::where('category', 'TKP')->first();
        $this->assertSame(4, $tkp->scoreFor('B'));
        $this->assertSame('A', $tkp->bestKey());

        $csv = "category,topic,question,option_a,option_b,option_c,option_d,option_e,answer,explanation\n"
            ."TWK,Pancasila,\"Soal, dengan koma\",a,b,c,d,e,C,bahas\n"
            ."TKP,Pelayanan,Soal tkp,a,b,c,d,e,5|4|3|2|1,bahas\n"
            ."XXX,x,rusak,a,b,c,d,e,A,\n"
            ."TWK,x,kunci salah,a,b,,,,D,\n";
        $file = UploadedFile::fake()->createWithContent('s.csv', $csv);
        $this->post('/bank-soal/impor', ['file' => $file])->assertRedirect('/bank-soal')->assertSessionHas('success');
        $this->assertSame(2, Question::whereIn('topic', ['Pancasila', 'Pelayanan'])->count());
        $this->assertSame('Soal, dengan koma', Question::where('topic', 'Pancasila')->first()->question);

        $this->put("/bank-soal/{$q->id}", ['category' => 'TIU', 'question' => '3+3?', 'options' => ['A' => '6', 'B' => '7', 'C' => '8', 'D' => '9'], 'answer' => 'A'])->assertRedirect('/bank-soal');
        $this->assertSame('3+3?', $q->fresh()->question);
        $this->delete("/bank-soal/{$q->id}")->assertRedirect('/bank-soal');
        $this->assertNull(Question::find($q->id));
    }

    public function test_formations_crud_scoped_to_user(): void
    {
        $u = $this->user();
        $this->actingAs($u)->post('/formasi', ['agency' => 'Kemenkeu', 'position' => 'Analis', 'track' => 'PUSAT', 'status' => 'incaran', 'target_score' => 400, 'deadline' => '2026-12-31'])
            ->assertRedirect('/formasi');
        $f = $u->formations()->first();
        $this->post('/formasi', ['agency' => 'Pemprov DKI', 'position' => 'Staf', 'track' => 'DKI', 'status' => 'siap'])->assertRedirect();
        $this->get('/formasi?track=DKI')->assertOk()->assertSee('Pemprov DKI')->assertDontSee('Kemenkeu');
        $this->post('/formasi', ['agency' => '', 'position' => 'x', 'track' => 'PUSAT', 'status' => 'incaran'])->assertSessionHasErrors('agency');
        $this->post('/formasi', ['agency' => 'a', 'position' => 'x', 'track' => 'MARS', 'status' => 'incaran'])->assertSessionHasErrors('track');

        $this->actingAs($this->user())->get("/formasi/{$f->id}/edit")->assertForbidden();
        $this->actingAs($u)->put("/formasi/{$f->id}", ['agency' => 'Kemenkeu', 'position' => 'Analis Madya', 'track' => 'PUSAT', 'status' => 'terdaftar'])->assertRedirect('/formasi');
        $this->assertSame('Analis Madya', $f->fresh()->position);
        $this->delete("/formasi/{$f->id}")->assertRedirect('/formasi');
        $this->assertSame(1, $u->formations()->count());
    }

    public function test_documents_checklist_upload_and_privacy(): void
    {
        Storage::fake('local');
        $u = $this->user();
        $this->actingAs($u)->get('/dokumen')->assertOk();
        $this->assertGreaterThan(5, $u->documents()->count());
        $d = $u->documents()->first();

        $this->patch("/dokumen/{$d->id}/toggle");
        $this->assertSame('siap', $d->fresh()->status);

        $this->put("/dokumen/{$d->id}", ['name' => $d->name, 'scope' => 'ALL', 'status' => 'proses', 'file' => UploadedFile::fake()->create('ktp.pdf', 100, 'application/pdf')])->assertRedirect();
        $d->refresh();
        $this->assertSame('ktp.pdf', $d->file_name);
        Storage::disk('local')->assertExists($d->file_path);

        $this->put("/dokumen/{$d->id}", ['name' => $d->name, 'scope' => 'ALL', 'status' => 'proses', 'file' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('file');

        $this->get("/dokumen/{$d->id}/unduh")->assertOk();
        $this->actingAs($this->user())->get("/dokumen/{$d->id}/unduh")->assertForbidden();

        $this->actingAs($u)->delete("/dokumen/{$d->id}");
        Storage::disk('local')->assertMissing($d->file_path);
    }

    public function test_settings_and_calendar_export(): void
    {
        $u = $this->user();
        $this->actingAs($u)->postJson('/study-planner', $this->taskPayload(['title' => 'Tes; koma, ics']));

        $this->put('/pengaturan/belajar', ['exam_date' => '2027-01-10', 'daily_goal_hours' => 4])->assertRedirect();
        $this->assertSame(4.0, $u->fresh()->daily_goal_hours);
        $this->put('/pengaturan/profil', ['name' => 'Baru', 'email' => $u->email])->assertRedirect();
        $this->put('/pengaturan/password', ['current_password' => 'salah', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHasErrors('current_password');
        $this->put('/pengaturan/password', ['current_password' => 'password', 'password' => 'baru12345', 'password_confirmation' => 'baru12345'])->assertSessionHasNoErrors();

        $ics = $this->get('/pengaturan/kalender.ics')->assertOk()->getContent();
        $this->assertStringContainsString('BEGIN:VCALENDAR', $ics);
        $this->assertStringContainsString('SUMMARY:[TIU] Tes\\; koma\\, ics', $ics);
        $this->assertStringContainsString('DTSTART;TZID=Asia/Jakarta:20261201T080000', $ics);

        $this->post('/pengaturan/kalender-token');
        $token = $u->fresh()->calendar_token;
        $this->assertSame(40, strlen($token));
        auth()->logout();
        $this->get("/kalender/{$token}.ics")->assertOk()->assertSee('BEGIN:VCALENDAR');
        $this->get('/kalender/salah.ics')->assertNotFound();
    }
}
