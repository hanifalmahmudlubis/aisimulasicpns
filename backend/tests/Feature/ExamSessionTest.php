<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\ExamAnswer;
use App\Models\ExamPackage;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\ExamType;
use App\Models\PassingGrade;
use App\Models\Question;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ExamSessionTest extends TestCase
{
    private User $user;

    private ExamPackage $package;

    protected function setUp(): void
    {
        parent::setUp();
        $this->freezeSecond(); // Batas waktu diuji tepat, tanpa terpengaruh kecepatan mesin.
        $this->seedCatalog();
        $this->user = $this->userAs();
        $this->actingAs($this->user);

        // Paket mini: 2 TWK, 2 TIU, 2 TKP. Bank berisi 4 soal per subtes, cukup untuk dua simulasi.
        $this->package = ExamPackage::first();
        foreach ($this->package->sections()->with('category.subcategories')->get() as $section) {
            $subcategory = $section->category->subcategories->first();
            $section->rules()->delete();
            $section->rules()->create(['subcategory_id' => $subcategory->id, 'question_count' => 2]);
            foreach (range(1, 4) as $i) {
                $this->makeQuestion($subcategory->id, $section->category->code === 'TKP');
            }
        }
    }

    private function start(string $mode = 'tryout'): TestResponse
    {
        return $this->postJson('/api/v1/exam-sessions', ['mode' => $mode, 'package' => $this->package->slug]);
    }

    private function answer(string $id, int $position, ?int $optionId, int $revision = 1, array $extra = []): TestResponse
    {
        return $this->putJson("/api/v1/exam-sessions/$id/answers/$position", ['option_id' => $optionId, 'is_flagged' => false, 'revision' => $revision, 'seconds_spent' => 5, ...$extra]);
    }

    private function optionWithWeight(string $id, int $position, int $weight): int
    {
        return ExamAnswer::where('exam_session_id', $id)->where('position', $position)->first()->question->options->firstWhere('weight', $weight)->id;
    }

    public function test_soal_urut_per_subtes_dan_kunci_tidak_pernah_terkirim(): void
    {
        $response = $this->start()->assertCreated()->assertJsonCount(6, 'data.questions');
        $id = $response->json('data.id');

        $this->assertSame(['TWK', 'TWK', 'TIU', 'TIU', 'TKP', 'TKP'], $response->json('data.questions.*.category.code'));

        $bodies = [
            $response->getContent(),
            $this->getJson("/api/v1/exam-sessions/$id")->getContent(),
            $this->answer($id, 1, $response->json('data.questions.0.options.0.id'))->assertOk()->getContent(),
            $this->getJson('/api/v1/exam-sessions')->getContent(),
            $this->getJson('/api/v1/exam-sessions/active')->getContent(),
        ];
        foreach ($bodies as $body) {
            $this->assertStringNotContainsString('RAHASIA', $body);
            $this->assertStringNotContainsString('weight', $body);
            $this->assertStringNotContainsString('explanation', $body);
        }
        $this->getJson("/api/v1/exam-sessions/$id/review")->assertForbidden()->assertJsonPath('code', 'session_not_finished');
        $this->getJson("/api/v1/exam-sessions/$id/result")->assertForbidden();
    }

    public function test_urutan_tetap_sama_setelah_dimuat_ulang(): void
    {
        $first = $this->start()->json('data');
        $second = $this->getJson("/api/v1/exam-sessions/{$first['id']}")->json('data');

        $this->assertSame($first['questions'], $second['questions']);
    }

    public function test_nilai_biner_dan_berbobot(): void
    {
        $id = $this->start()->json('data.id');
        $this->answer($id, 1, $this->optionWithWeight($id, 1, 1));   // TWK benar: 5
        $this->answer($id, 2, $this->optionWithWeight($id, 2, 0));   // TWK salah: 0
        $this->answer($id, 3, $this->optionWithWeight($id, 3, 1));   // TIU benar: 5, soal 4 kosong
        $this->answer($id, 5, $this->optionWithWeight($id, 5, 5));   // TKP: 5
        $this->answer($id, 6, $this->optionWithWeight($id, 6, 3));   // TKP: 3

        $result = $this->postJson("/api/v1/exam-sessions/$id/submit")->assertOk()->json('data');

        $this->assertSame([5, 5, 8], array_column($result['sections'], 'score'));
        $this->assertSame([10, 10, 10], array_column($result['sections'], 'max_score'));
        $this->assertSame([65, 80, 166], array_column($result['sections'], 'min_score'));
        $this->assertSame([18, 30, false], [$result['total_score'], $result['max_score'], $result['passed']]);
        $this->assertSame([3, 2, 1], [$result['correct_count'], $result['wrong_count'], $result['blank_count']]);
        $this->assertSame(['correct', 'wrong', 'correct', 'blank', 'correct', 'partial'], array_column($result['map'], 'outcome'));
        $this->assertSame('submitted', $result['finish_reason']);

        $review = $this->getJson("/api/v1/exam-sessions/$id/review")->assertOk()->json('data');
        $this->assertStringStartsWith('RAHASIA-PEMBAHASAN', $review[0]['explanation']);
        $this->assertSame([1, 0, 0, 0, 0], collect($review[0]['options'])->pluck('weight')->sortDesc()->values()->all());
    }

    public function test_jalur_dengan_nilai_kumulatif(): void
    {
        $grade = PassingGrade::where('min_total', 311)->first();
        $grade->update(['min_total' => 11]);
        $grade->items()->update(['min_score' => 5]); // hanya TIU
        $id = $this->postJson('/api/v1/exam-sessions', ['mode' => 'tryout', 'package' => $this->package->slug, 'passing_grade_id' => $grade->id])->json('data.id');
        $this->answer($id, 3, $this->optionWithWeight($id, 3, 1));
        $this->answer($id, 5, $this->optionWithWeight($id, 5, 5));

        // TIU memenuhi, tetapi total 10 masih di bawah 11.
        $result = $this->postJson("/api/v1/exam-sessions/$id/submit")->json('data');
        $this->assertSame([null, true, null], array_column($result['sections'], 'passed'));
        $this->assertFalse($result['passed']);
    }

    public function test_perubahan_aturan_tidak_mengubah_sesi_berjalan(): void
    {
        $data = $this->start()->json('data');
        $this->package->update(['duration_minutes' => 5]);
        $this->package->sections()->update(['correct_score' => 1]);
        PassingGrade::query()->update(['min_total' => 0]);
        $this->answer($data['id'], 1, $this->optionWithWeight($data['id'], 1, 1));

        $this->assertSame($data['ends_at'], $this->getJson("/api/v1/exam-sessions/{$data['id']}")->json('data.ends_at'));
        $this->assertSame(5, $this->postJson("/api/v1/exam-sessions/{$data['id']}/submit")->json('data.sections.0.score'));
    }

    public function test_simpan_yang_tiba_terbalik_tidak_menimpa(): void
    {
        $data = $this->start()->json('data');
        [$a, $b] = array_column($data['questions'][0]['options'], 'id');

        $this->answer($data['id'], 1, $b, 2)->assertOk();
        $this->answer($data['id'], 1, $a, 1)->assertOk()->assertJsonPath('data.selected_option_id', $b)->assertJsonPath('data.revision', 2);
        $this->answer($data['id'], 1, null, 3)->assertOk()->assertJsonPath('data.selected_option_id', null);
    }

    public function test_opsi_soal_lain_dan_posisi_tak_ada_ditolak(): void
    {
        $data = $this->start()->json('data');

        $this->answer($data['id'], 1, $data['questions'][1]['options'][0]['id'])->assertStatus(422);
        $this->answer($data['id'], 99, null)->assertNotFound();
    }

    public function test_waktu_habis_ditentukan_server(): void
    {
        $data = $this->start()->json('data');
        $option = $this->optionWithWeight($data['id'], 1, 1);
        $this->answer($data['id'], 1, $option)->assertOk();

        $this->travelTo(Carbon::parse($data['ends_at'])->addSeconds(2));
        $this->answer($data['id'], 2, null, 1)->assertOk(); // Masih dalam kelonggaran jaringan.

        $this->travelTo(Carbon::parse($data['ends_at'])->addSeconds(10));
        $this->answer($data['id'], 1, null, 5)->assertStatus(409)->assertJsonPath('code', 'session_finished');

        $result = $this->getJson("/api/v1/exam-sessions/{$data['id']}/result")->assertOk()->json('data');
        $this->assertSame(['timeout', 5, 6000], [$result['finish_reason'], $result['total_score'], $result['duration_seconds']]);
        $this->assertTrue(Carbon::parse($data['ends_at'])->equalTo($result['finished_at']));
    }

    public function test_scheduler_menilai_ujian_yang_ditinggalkan(): void
    {
        $id = $this->start()->json('data.id');
        $this->artisan('exams:finish-expired')->expectsOutput('0 sesi ditutup.');
        $this->travel(101)->minutes();
        $this->artisan('exams:finish-expired')->expectsOutput('1 sesi ditutup.');

        $this->assertDatabaseHas('exam_results', ['exam_session_id' => $id, 'blank_count' => 6]);
    }

    public function test_jeda_menggeser_batas_dan_menyembunyikan_soal(): void
    {
        $data = $this->start()->json('data');
        $this->travel(10)->minutes();
        $this->postJson("/api/v1/exam-sessions/{$data['id']}/pause")->assertOk()->assertJsonPath('data.questions', [])->assertJsonPath('data.remaining_seconds', 5400);
        $this->answer($data['id'], 1, null)->assertStatus(409)->assertJsonPath('code', 'session_paused');

        $this->travel(3)->hours();
        $this->artisan('exams:finish-expired')->expectsOutput('0 sesi ditutup.');
        $this->postJson("/api/v1/exam-sessions/{$data['id']}/resume")->assertOk()->assertJsonCount(6, 'data.questions')->assertJsonPath('data.remaining_seconds', 5400);

        $this->travel(5)->minutes();
        $this->assertSame(900, $this->postJson("/api/v1/exam-sessions/{$data['id']}/submit")->json('data.duration_seconds'));
    }

    public function test_jeda_singkat_berulang_tidak_menambah_waktu(): void
    {
        $id = $this->start()->json('data.id');
        $end = ExamSession::find($id)->ends_at;

        foreach (range(1, 5) as $_) {
            $this->travelTo(now()->addSecond()->setMicrosecond(900000));
            $this->postJson("/api/v1/exam-sessions/$id/pause")->assertOk();
            $this->travelTo(now()->addMilliseconds(200));
            $this->postJson("/api/v1/exam-sessions/$id/resume")->assertOk();
        }
        $this->assertTrue($end->equalTo(ExamSession::find($id)->ends_at));
    }

    public function test_soal_yang_berubah_saat_simulasi_dimulai_tidak_ikut_terpakai(): void
    {
        // Editor menarik satu soal tepat sebelum soal-soal terpilih dikunci.
        $done = false;
        DB::connection()->beforeExecuting(function (string $query) use (&$done) {
            if (! $done && str_contains($query, 'for key share')) {
                $done = true;
                DB::table('questions')->update(['status' => 'draft']);
            }
        });

        $this->start()->assertStatus(409)->assertJsonPath('code', 'questions_changed');
        $this->assertTrue($done);
        $this->assertSame(0, ExamSession::count());
    }

    public function test_paket_dan_latihan_memakai_soal_sesuai_tahun_pola(): void
    {
        $subcategory = $this->package->sections()->first()->rules()->first()->subcategory_id;
        $year = fn (array $data) => Question::whereIn('id', ExamAnswer::where('exam_session_id', $data['id'])->pluck('question_id'))->where('subcategory_id', $subcategory)->pluck('pattern_year')->unique()->sort()->values()->all();
        Question::where('subcategory_id', $subcategory)->update(['pattern_year' => 2026]);
        $old = collect(range(1, 5))->map(fn () => $this->makeQuestion($subcategory, attributes: ['pattern_year' => 2021]));
        $row = collect($this->getJson('/api/v1/taxonomy')->json('data'))->flatMap->subcategories->firstWhere('id', $subcategory);
        $this->assertEquals([9, [2026 => 4, 2021 => 5]], [$row['question_count'], $row['questions_by_year']]);

        foreach (range(1, 3) as $_) { // Simulasi ketiga mengulang soal 2026, bukan meminjam soal 2021.
            $data = $this->start()->assertCreated()->json('data');
            $this->assertSame([2026], $year($data));
            $this->postJson("/api/v1/exam-sessions/{$data['id']}/submit");
        }
        $this->package->update(['pattern_year' => 2021]);
        $data = $this->start()->assertCreated()->json('data');
        $this->assertSame([2021], $year($data));
        $this->postJson("/api/v1/exam-sessions/{$data['id']}/submit");

        $practice = fn (array $more) => $this->postJson('/api/v1/practice-sessions', ['subcategory_ids' => [$subcategory], 'count' => 9, ...$more])->assertCreated()->json('data');
        $this->assertSame([2021], $year($practice(['pattern_year' => 2021])));
        $this->assertSame([2021, 2026], $year($practice([])));
        $this->postJson('/api/v1/practice-sessions', ['subcategory_ids' => [$subcategory], 'count' => 5, 'pattern_year' => 99999])->assertJsonValidationErrors('pattern_year');

        // Soal tanpa tahun boleh dipakai paket tahun mana pun.
        $old->each->update(['pattern_year' => null]);
        $this->start()->assertCreated();
    }

    public function test_ambang_batas_dari_jenis_ujian_lain_diganti_bawaan(): void
    {
        $foreign = PassingGrade::create(['exam_type_id' => ExamType::where('code', 'SKB')->value('id'), 'name' => 'SKB', 'is_default' => false]);
        $this->user->update(['default_passing_grade_id' => $foreign->id]);

        $id = $this->start()->assertCreated()->json('data.id');
        $this->assertSame(PassingGrade::where('is_default', true)->value('name'), ExamSession::find($id)->config['passing_grade']['name']);
    }

    public function test_sesi_yang_dijeda_tidak_masuk_peringkat(): void
    {
        $id = $this->start()->json('data.id');
        $this->postJson("/api/v1/exam-sessions/$id/pause");
        $this->travel(5)->minutes();
        $this->postJson("/api/v1/exam-sessions/$id/resume");
        $this->postJson("/api/v1/exam-sessions/$id/submit")->assertOk();
        $this->assertSame([], $this->getJson("/api/v1/leaderboard?package={$this->package->slug}")->assertOk()->json('data'));

        $id = $this->start()->json('data.id');
        $this->postJson("/api/v1/exam-sessions/$id/submit")->assertOk();
        $this->assertCount(1, $this->getJson("/api/v1/leaderboard?package={$this->package->slug}")->json('data'));
    }

    public function test_angka_di_luar_rentang_menjadi_404(): void
    {
        $id = $this->start()->json('data.id');
        $this->answer($id, 99999999999999999, null)->assertNotFound();
        $this->getJson('/api/v1/ai-generations/99999999999999999999')->assertNotFound();
        $this->patchJson('/api/v1/study-plan/items/99999999999999999999', ['done' => true])->assertNotFound();
    }

    public function test_mode_tekanan_tidak_bisa_dijeda_dan_mencatat_pindah_tab(): void
    {
        $id = $this->start('pressure')->json('data.id');

        $this->postJson("/api/v1/exam-sessions/$id/pause")->assertStatus(409)->assertJsonPath('code', 'invalid_transition');
        $this->postJson("/api/v1/exam-sessions/$id/focus-loss")->assertNoContent();
        $this->postJson("/api/v1/exam-sessions/$id/focus-loss")->assertNoContent();
        $this->assertSame(2, $this->postJson("/api/v1/exam-sessions/$id/submit")->json('data.focus_losses'));
    }

    public function test_hanya_satu_simulasi_aktif_dan_kumpul_aman_diulang(): void
    {
        $id = $this->start()->assertCreated()->json('data.id');
        $this->assertSame($id, $this->start('pressure')->assertOk()->json('data.id'));

        $first = $this->postJson("/api/v1/exam-sessions/$id/submit")->json('data');
        $this->travel(1)->hours();
        $this->assertSame($first, $this->postJson("/api/v1/exam-sessions/$id/submit")->assertOk()->json('data'));
        $this->assertSame(1, ExamResult::count());
        $this->assertNotSame($id, $this->start()->assertCreated()->json('data.id'));
    }

    public function test_simulasi_kedua_memakai_soal_yang_belum_dikerjakan(): void
    {
        $first = $this->start()->json('data');
        $this->postJson("/api/v1/exam-sessions/{$first['id']}/submit");
        $second = $this->start()->json('data');

        $this->assertEmpty(array_intersect(array_column($first['questions'], 'content'), array_column($second['questions'], 'content')));
    }

    public function test_sesi_orang_lain_tertutup_di_semua_rute(): void
    {
        $id = $this->start()->json('data.id');
        $this->actingAs($this->userAs());

        foreach (['', '/result', '/review'] as $path) {
            $this->getJson("/api/v1/exam-sessions/$id$path")->assertForbidden();
        }
        foreach (['pause', 'resume', 'submit', 'focus-loss'] as $path) {
            $this->postJson("/api/v1/exam-sessions/$id/$path")->assertForbidden();
        }
        $this->answer($id, 1, null)->assertForbidden();
        $this->getJson('/api/v1/exam-sessions/bukan-uuid')->assertNotFound();
    }

    public function test_kunci_lama_dan_latihan_terkunci_selama_simulasi(): void
    {
        $old = $this->start()->json('data.id');
        $this->postJson("/api/v1/exam-sessions/$old/submit");
        $subcategory = Category::firstWhere('code', 'TWK')->subcategories()->first()->id;
        $practice = $this->postJson('/api/v1/practice-sessions', ['subcategory_ids' => [$subcategory], 'count' => 5])->assertCreated()->json('data');
        $this->getJson("/api/v1/exam-sessions/$old/review")->assertOk();

        $exam = $this->start()->json('data.id');

        $this->getJson("/api/v1/exam-sessions/$old/review")->assertStatus(423)->assertJsonPath('code', 'exam_in_progress');
        $this->getJson("/api/v1/exam-sessions/{$practice['id']}")->assertStatus(423);
        $this->answer($practice['id'], 1, $practice['questions'][0]['options'][0]['id'])->assertStatus(423);
        $this->postJson('/api/v1/practice-sessions', ['subcategory_ids' => [$subcategory], 'count' => 5])->assertStatus(423);

        // Simulasi yang dijeda tetap dianggap berjalan.
        $this->postJson("/api/v1/exam-sessions/$exam/pause");
        $this->getJson("/api/v1/exam-sessions/$old/review")->assertStatus(423);
        $this->postJson("/api/v1/exam-sessions/$exam/submit");
        $this->getJson("/api/v1/exam-sessions/$old/review")->assertOk();
    }

    public function test_latihan_memberi_umpan_balik_lalu_mengunci_jawaban(): void
    {
        $subcategory = Category::firstWhere('code', 'TKP')->subcategories()->first()->id;
        $data = $this->postJson('/api/v1/practice-sessions', ['subcategory_ids' => [$subcategory], 'count' => 5])->json('data');
        $this->assertNull($data['ends_at']);
        $this->assertStringNotContainsString('RAHASIA', json_encode($data));
        $best = $this->optionWithWeight($data['id'], 1, 5);

        $feedback = $this->answer($data['id'], 1, $best)->assertOk()->json('data.feedback');
        $this->assertSame(5, $feedback['weights'][$best]);
        $this->assertStringStartsWith('RAHASIA', $feedback['explanation']);
        $this->answer($data['id'], 1, $this->optionWithWeight($data['id'], 1, 1), 2)->assertStatus(409)->assertJsonPath('code', 'answer_locked');
        $this->answer($data['id'], 1, $best, 2, ['is_flagged' => true])->assertOk()->assertJsonPath('data.is_flagged', true);

        $reloaded = $this->getJson("/api/v1/exam-sessions/{$data['id']}")->json('data.questions');
        $this->assertNotNull($reloaded[0]['feedback']);
        $this->assertNull($reloaded[1]['feedback']);

        $result = $this->postJson("/api/v1/exam-sessions/{$data['id']}/submit")->json('data');
        $this->assertSame([5, 20, null], [$result['total_score'], $result['max_score'], $result['passed']]);
    }

    public function test_akomodasi_waktu_dan_stok_soal_kurang(): void
    {
        $this->user->update(['extended_time' => true]);
        $this->assertSame(7800, $this->start()->json('data.remaining_seconds'));

        $this->actingAs($this->userAs());
        $this->package->sections()->first()->rules()->update(['question_count' => 50]);
        $this->start()->assertStatus(409)->assertJsonPath('code', 'not_enough_questions');
        $this->assertSame(1, ExamSession::count());
    }

    public function test_papan_peringkat_nilai_terbaik_dan_anonim(): void
    {
        $scores = [[$this->user, 5], [$this->userAs(attributes: ['name' => 'Budi Santoso', 'show_on_leaderboard' => true]), 1], [$this->userAs(attributes: ['name' => 'Cici Amelia']), 3]];
        foreach ($scores as [$user, $weight]) {
            $this->actingAs($user);
            $id = $this->start()->json('data.id');
            $this->answer($id, 5, $this->optionWithWeight($id, 5, $weight));
            $this->postJson("/api/v1/exam-sessions/$id/submit");
        }
        $this->actingAs($this->user);
        $this->postJson('/api/v1/exam-sessions/'.$this->start()->json('data.id').'/submit'); // Nilai 0 tidak menurunkan peringkat.

        $rows = $this->getJson("/api/v1/leaderboard?package={$this->package->slug}")->assertOk()->json('data');
        $this->assertSame([5, 3, 1], array_column($rows, 'total_score'));
        $this->assertSame([1, 2, 3], array_column($rows, 'rank'));
        $this->assertTrue($rows[0]['is_me']);
        $this->assertSame(['Peserta anonim', 'Budi S.'], [$rows[1]['name'], $rows[2]['name']]);
        $this->assertSame(5, $rows[0]['sections']['TKP']);

        $this->getJson('/api/v1/exam-packages')->assertOk()->assertJsonPath('data.0.my_best_score', 5)->assertJsonPath('data.0.my_attempts', 2);
    }
}
