<?php

namespace Tests\Feature;

use App\Enums\JobStatus;
use App\Jobs\GenerateQuestions;
use App\Models\AiGeneration;
use App\Models\AiMessage;
use App\Models\Category;
use App\Models\ExamPackage;
use App\Models\PassingGrade;
use App\Models\Question;
use App\Models\Setting;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\Ai\AiQuota;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Sleep;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Hanya jaringan ke penyedia AI yang dipalsukan. */
class AiTest extends TestCase
{
    private User $user;

    private Subcategory $subcategory;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Sleep::fake();
        $this->seedCatalog();
        $this->subcategory = Category::firstWhere('code', 'TWK')->subcategories()->first();
        foreach (range(1, 12) as $i) {
            $this->makeQuestion($this->subcategory->id);
        }
        ExamPackage::first()->sections->each(fn ($section, $index) => $index === 0
            ? $section->rules()->where('subcategory_id', '<>', $this->subcategory->id)->delete()
            : $section->delete());
        $this->user = $this->userAs();
        $this->actingAs($this->user);
    }

    private function fakeAi(string|array ...$replies): void
    {
        config(['cpns.ai.api_key' => 'uji']);
        $sequence = Http::sequence();
        foreach ($replies as $reply) {
            match ($reply) {
                'GAGAL' => $sequence->push(['error' => ['message' => 'x', 'type' => 'invalid_request_error']], 400),
                'SIBUK' => $sequence->push(['error' => ['message' => 'x', 'type' => 'tokens']], 429, ['retry-after' => '2']),
                'HABIS' => $sequence->push(['error' => ['message' => 'x', 'type' => 'tokens']], 429, ['retry-after' => '600']),
                default => $sequence->push([
                    'choices' => [['index' => 0, 'message' => ['role' => 'assistant', 'content' => is_array($reply) ? json_encode($reply) : ltrim($reply, '!')],
                        'finish_reason' => is_string($reply) && str_starts_with($reply, '!') ? 'length' : 'stop']],
                    'usage' => ['prompt_tokens' => 123, 'completion_tokens' => 50, 'total_tokens' => 173],
                ]),
            };
        }
        Http::fake(['api.groq.com/*' => $sequence]);
    }

    /** @return list<array> isi permintaan yang terkirim ke penyedia AI */
    private function sent(): array
    {
        return Http::recorded()->map(fn ($pair) => $pair[0]->data())->all();
    }

    private function practice(): array
    {
        return $this->postJson('/api/v1/practice-sessions', ['subcategory_ids' => [$this->subcategory->id], 'count' => 5])->assertCreated()->json('data');
    }

    private function finishedPractice(): string
    {
        $id = $this->practice()['id'];
        $this->postJson("/api/v1/exam-sessions/$id/submit")->assertOk();

        return $id;
    }

    private function startExam(): string
    {
        return $this->postJson('/api/v1/exam-sessions', ['mode' => 'tryout', 'package' => ExamPackage::first()->slug])->assertCreated()->json('data.id');
    }

    private function ask(string $id, int $position = 1, string $message = 'Mengapa jawabannya itu?'): TestResponse
    {
        return $this->postJson("/api/v1/exam-sessions/$id/answers/$position/discussion", ['message' => $message]);
    }

    /** @return list<TestResponse> semua pintu AI untuk satu sesi */
    private function everyDoor(string $id): array
    {
        return [
            $this->getJson("/api/v1/exam-sessions/$id/answers/1/discussion"),
            $this->ask($id),
            $this->postJson("/api/v1/exam-sessions/$id/answers/1/similar", ['count' => 1]),
            $this->postJson("/api/v1/exam-sessions/$id/insight"),
        ];
    }

    public function test_semua_pintu_ai_tertutup_sebelum_tes_selesai(): void
    {
        $this->fakeAi();
        foreach ([$this->practice()['id'], $this->startExam()] as $id) {
            foreach ($this->everyDoor($id) as $response) {
                $response->assertForbidden()->assertJsonPath('code', 'session_not_finished');
            }
        }
        $this->assertCount(0, $this->sent());
    }

    public function test_sesi_lama_terkunci_saat_simulasi_lain_berjalan_atau_dijeda(): void
    {
        $this->fakeAi();
        $old = $this->finishedPractice();
        $exam = $this->startExam();

        foreach ($this->everyDoor($old) as $response) {
            $response->assertStatus(423)->assertJsonPath('code', 'exam_in_progress');
        }
        $this->postJson("/api/v1/exam-sessions/$exam/pause")->assertOk();
        $this->ask($old)->assertStatus(423);
        $this->assertCount(0, $this->sent());
    }

    public function test_soal_yang_sama_di_latihan_aktif_belum_boleh_dibahas(): void
    {
        $this->fakeAi('Jawaban');
        Question::query()->limit(100)->get()->skip(5)->each->delete(); // Tersisa 5 soal, jadi latihan berikutnya pasti sama.
        $old = $this->finishedPractice();
        $active = $this->practice();

        $this->ask($old)->assertStatus(423);
        $this->postJson("/api/v1/exam-sessions/{$active['id']}/submit")->assertOk();
        $this->ask($old)->assertCreated();
    }

    public function test_sesi_orang_lain_ditolak(): void
    {
        $this->fakeAi();
        $id = $this->finishedPractice();
        $this->actingAs($this->userAs());

        foreach ($this->everyDoor($id) as $response) {
            $response->assertForbidden();
        }
    }

    public function test_diskusi_mengirim_konteks_soal_tanpa_data_pribadi(): void
    {
        $this->fakeAi("Karena\u{202F}**alasan\u{200B} pertama**.", 'Jawaban kedua.');
        $id = $this->finishedPractice();

        $this->ask($id)->assertCreated()->assertJsonPath('data.role', 'assistant')->assertJsonPath('data.content', 'Karena **alasan pertama**.');
        $this->ask($id, 1, 'Lalu opsi lain?')->assertCreated();

        [$first, $second] = $this->sent();
        $this->assertSame(['openai/gpt-oss-120b', 'low', false], [$first['model'], $first['reasoning_effort'], $first['include_reasoning']]);
        $this->assertSame('Bearer uji', Http::recorded()[0][0]->header('Authorization')[0]);
        $this->assertStringContainsString('RAHASIA-PEMBAHASAN', $first['messages'][1]['content']);
        $this->assertStringContainsString('(kunci)', $first['messages'][1]['content']);
        $this->assertSame(['system', 'user', 'assistant', 'user'], array_column($second['messages'], 'role'));
        $this->assertSame(array_slice($first['messages'], 0, 2), array_slice($second['messages'], 0, 2)); // Awalan sama agar cache penyedia terpakai.
        foreach ($this->sent() as $body) {
            $this->assertStringNotContainsString($this->user->name, json_encode($body));
            $this->assertStringNotContainsString($this->user->email, json_encode($body));
        }

        $this->assertDatabaseHas('ai_messages', ['role' => 'assistant', 'input_tokens' => 123, 'output_tokens' => 50]);
        $this->getJson("/api/v1/exam-sessions/$id/answers/1/discussion")->assertOk()->assertJsonCount(4, 'data.messages')->assertJsonPath('data.remaining_today', 28);
    }

    public function test_setiap_panggilan_memotong_jatah_harian_termasuk_yang_gagal(): void
    {
        $this->fakeAi('GAGAL', '!menolak', 'Berhasil');
        Setting::create(['key' => 'ai_daily_messages', 'value' => 3]);
        $id = $this->finishedPractice();

        $this->ask($id)->assertStatus(503)->assertJsonPath('code', 'ai_unavailable');
        $this->ask($id)->assertStatus(503);
        $this->assertSame(0, AiMessage::count());
        $this->ask($id)->assertCreated();
        $this->ask($id)->assertStatus(429)->assertJsonPath('code', 'ai_quota');
        $this->assertCount(3, $this->sent());

        $this->travel(1)->days();
        $this->getJson("/api/v1/exam-sessions/$id/answers/1/discussion")->assertJsonPath('data.remaining_today', 3);
    }

    public function test_batas_per_menit_penyedia_dicoba_sekali_lagi_bila_pulihnya_cepat(): void
    {
        $this->fakeAi('SIBUK', 'Berhasil', 'HABIS');
        $id = $this->finishedPractice();

        $this->ask($id)->assertCreated();
        Sleep::assertSlept(fn ($duration) => (int) $duration->totalSeconds === 2);
        $this->ask($id)->assertStatus(503);
        $this->assertCount(3, $this->sent());
    }

    public function test_analisis_hasil_dan_generator_admin_ikut_dibatasi(): void
    {
        $this->fakeAi('Analisis.');
        Setting::create(['key' => 'ai_daily_generations', 'value' => 1]);
        [$first, $second] = [$this->finishedPractice(), $this->finishedPractice()];
        $this->postJson("/api/v1/exam-sessions/$first/insight")->assertOk();
        $this->postJson("/api/v1/exam-sessions/$second/insight")->assertStatus(429)->assertJsonPath('code', 'ai_quota');

        $editor = $this->userAs('editor');
        foreach (range(1, 50) as $_) {
            app(AiQuota::class)->take($editor, 'bank');
        }
        $this->actingAs($editor)->postJson('/api/v1/admin/ai-generations', ['subcategory_id' => $this->subcategory->id, 'difficulty' => 'easy', 'count' => 1])
            ->assertStatus(429)->assertJsonPath('code', 'ai_quota');
        $this->assertSame(0, AiGeneration::count());
    }

    public function test_satu_peserta_hanya_menahan_satu_panggilan(): void
    {
        $this->fakeAi('Jawaban');
        $id = $this->finishedPractice();

        // Permintaan kedua datang selagi yang pertama masih ditunggu.
        app(AiQuota::class)->wait($this->user, 'discussion', fn () => $this->ask($id)->assertStatus(429)->assertJsonPath('code', 'ai_busy'));
        $this->ask($id)->assertCreated();
    }

    public function test_tanpa_kunci_api_pesannya_jelas(): void
    {
        config(['cpns.ai.api_key' => null]);
        $id = $this->finishedPractice();

        $this->ask($id)->assertStatus(503)->assertJsonPath('code', 'ai_unavailable');
        $this->postJson("/api/v1/exam-sessions/$id/answers/1/similar", ['count' => 1])->assertStatus(503);
        $this->assertSame(0, AiGeneration::count());
    }

    public function test_analisis_dibuat_sekali_lalu_disimpan(): void
    {
        $this->fakeAi('Analisis Anda.');
        $id = $this->finishedPractice();

        $this->postJson("/api/v1/exam-sessions/$id/insight")->assertOk()->assertJsonPath('data.insight', 'Analisis Anda.');
        $this->postJson("/api/v1/exam-sessions/$id/insight")->assertOk();
        $this->assertCount(1, $this->sent());
        $this->getJson("/api/v1/exam-sessions/$id/result")->assertJsonPath('data.insight', 'Analisis Anda.');
    }

    public function test_analisis_tidak_menyebut_jalur_khusus(): void
    {
        $this->fakeAi('Analisis.');
        $grade = PassingGrade::where('name', 'like', '%isabilitas%')->firstOrFail();
        $id = $this->postJson('/api/v1/exam-sessions', ['mode' => 'tryout', 'package' => ExamPackage::first()->slug, 'passing_grade_id' => $grade->id])->assertCreated()->json('data.id');
        $this->postJson("/api/v1/exam-sessions/$id/submit")->assertOk();
        $this->postJson("/api/v1/exam-sessions/$id/insight")->assertOk();

        $body = json_encode($this->sent()[0]);
        $this->assertStringContainsString('Total minimal 286', $body);
        $this->assertStringNotContainsStringIgnoringCase('disabilitas', $body);
    }

    private function generated(string $content, array $weights, ?array $texts = null): array
    {
        return ['content' => $content, 'explanation' => 'Pembahasan yang cukup panjang untuk lolos.', 'options' => array_map(
            fn ($weight, $i) => ['content' => $texts[$i] ?? "Pilihan $i untuk $content", 'weight' => $weight], $weights, array_keys($weights),
        )];
    }

    public function test_soal_serupa_privat_dan_yang_cacat_dibuang(): void
    {
        $this->fakeAi(['questions' => [
            $this->generated('Kasus baru di kelurahan pesisir', [0, 1, 0, 0, 0]),
            $this->generated('Dua kunci', [1, 1, 0, 0, 0]),
            $this->generated('Kurang opsi', [1, 0, 0]),
            $this->generated('Opsi kembar', [1, 0, 0, 0, 0], ['sama', 'sama', 'c', 'd', 'e']),
        ]]);
        $id = $this->finishedPractice();

        // Antrean berjalan langsung di tes.
        $generation = $this->postJson("/api/v1/exam-sessions/$id/answers/1/similar", ['count' => 5])->assertStatus(202)->json('data');
        $this->getJson("/api/v1/ai-generations/{$generation['id']}")->assertOk()->assertJsonPath('data.status', 'done')->assertJsonPath('data.created_count', 1);

        $question = Question::firstWhere('content', 'Kasus baru di kelurahan pesisir');
        $this->assertSame([$this->user->id, 'in_review', null], [$question->owner_id, $question->status->value, $question->published_at]);
        $this->assertSame(12, Question::inBank()->count());

        $attempt = $this->postJson('/api/v1/practice-sessions', ['ai_generation_id' => $generation['id']])->assertCreated()->json('data');
        $this->assertTrue($attempt['questions'][0]['is_ai']);
        $this->assertCount(1, $attempt['questions']);

        // Tidak terlihat oleh peserta lain.
        $this->actingAs($this->userAs());
        $this->getJson("/api/v1/ai-generations/{$generation['id']}")->assertNotFound();
        $this->postJson('/api/v1/practice-sessions', ['ai_generation_id' => $generation['id']])->assertNotFound();
    }

    public function test_generator_untuk_bank_masuk_antrean_tinjau_dan_salinan_ditolak(): void
    {
        $this->makeQuestion($this->subcategory->id, false, ['content' => 'Seorang lurah menerima laporan warga tentang sampah yang menumpuk di sungai.']);
        $this->fakeAi(['questions' => [
            $this->generated('Seorang lurah menerima laporan warga tentang sampah yang menumpuk di sungai!', [1, 0, 0, 0, 0]),
            $this->generated('Petugas arsip menemukan dokumen tanpa nomor registrasi.', [1, 0, 0, 0, 0]),
        ]]);
        $generation = AiGeneration::create(['user_id' => $this->user->id, 'subcategory_id' => $this->subcategory->id, 'difficulty' => 'hard', 'count' => 2, 'audience' => 'bank', 'instructions' => 'Tema arsip']);
        GenerateQuestions::dispatchSync($generation);

        $this->assertSame([1, JobStatus::Done], [$generation->refresh()->created_count, $generation->status]);
        $question = $generation->questions()->sole();
        $this->assertSame([null, 'in_review', 'hard', 'ai'], [$question->owner_id, $question->status->value, $question->difficulty->value, $question->origin->value]);
        $body = $this->sent()[0];
        $this->assertSame(['json_schema', true], [$body['response_format']['type'], $body['response_format']['json_schema']['strict']]);
        $this->assertStringContainsString('Tema arsip', $body['messages'][1]['content']);
    }

    public function test_kegagalan_generator_tercatat_dan_kuota_dihitung(): void
    {
        $this->fakeAi('GAGAL');
        Setting::create(['key' => 'ai_daily_generations', 'value' => 1]);
        $id = $this->finishedPractice();
        $generation = $this->postJson("/api/v1/exam-sessions/$id/answers/1/similar", ['count' => 1])->assertStatus(202)->json('data');

        $this->getJson("/api/v1/ai-generations/{$generation['id']}")->assertJsonPath('data.status', 'failed')->assertJsonPath('data.error', 'Layanan AI sedang tidak tersedia. Coba lagi beberapa saat lagi.');
        $this->postJson('/api/v1/practice-sessions', ['ai_generation_id' => $generation['id']])->assertStatus(409);
        $this->postJson("/api/v1/exam-sessions/$id/answers/1/similar", ['count' => 1])->assertStatus(429);
    }

    public function test_soal_bergambar_tidak_dibuatkan_ai(): void
    {
        $this->fakeAi();
        Queue::fake();
        $this->subcategory->update(['requires_image' => true]);

        $this->postJson("/api/v1/exam-sessions/{$this->finishedPractice()}/answers/1/similar", ['count' => 1])->assertStatus(422);
        Queue::assertNothingPushed();
    }

    public function test_rencana_belajar_tanpa_ai_dan_dengan_ai(): void
    {
        $input = ['exam_date' => today()->addDays(20)->toDateString(), 'daily_minutes' => 60, 'study_days' => [1, 2, 3, 4, 5, 6, 7]];
        $plan = $this->postJson('/api/v1/study-plan', $input)->assertCreated()->assertJsonPath('data.source', 'rule')->json('data');
        $this->assertNotEmpty($plan['items'][0]['focus']);

        $target = $plan['items'][0]['subcategory_id'];
        $this->fakeAi(['summary' => 'Ringkasan AI', 'topics' => [['subcategory_id' => $target, 'focuses' => ['Fokus satu', 'Fokus dua']], ['subcategory_id' => 999999, 'focuses' => ['Asing']]]], 'GAGAL');
        $plan = $this->postJson('/api/v1/study-plan', $input)->assertCreated()->assertJsonPath('data.source', 'ai')->assertJsonPath('data.summary', 'Ringkasan AI')->json('data');
        $focuses = collect($plan['items'])->where('subcategory_id', $target)->pluck('focus');
        $this->assertSame('Fokus satu', $focuses[0]);
        $this->assertNotContains('Asing', collect($plan['items'])->pluck('focus'));

        $this->postJson('/api/v1/study-plan', $input)->assertCreated()->assertJsonPath('data.source', 'rule'); // AI gagal, rencana tetap jadi.
        $this->assertSame(1, $this->user->studyPlans()->where('is_active', true)->count());

        $item = $this->getJson('/api/v1/study-plan')->json('data.items.0.id');
        $this->patchJson("/api/v1/study-plan/items/$item", ['done' => true])->assertOk();
        $this->assertNotNull($this->getJson('/api/v1/study-plan')->json('data.items.0.done_at'));
        $this->actingAs($this->userAs())->patchJson("/api/v1/study-plan/items/$item", ['done' => false])->assertForbidden();
    }

    public function test_masukan_rencana_belajar_divalidasi(): void
    {
        $this->postJson('/api/v1/study-plan', ['exam_date' => today()->toDateString(), 'daily_minutes' => 5, 'study_days' => [8]])
            ->assertStatus(422)->assertJsonValidationErrors(['exam_date', 'daily_minutes', 'study_days.0']);
        $other = today()->dayOfWeekIso % 7 + 1;
        $this->postJson('/api/v1/study-plan', ['exam_date' => today()->addDay()->toDateString(), 'daily_minutes' => 60, 'study_days' => [$other]])->assertJsonValidationErrors('study_days');
    }

    public function test_analitik_menemukan_kelemahan(): void
    {
        $empty = $this->getJson('/api/v1/analytics')->assertOk()->json('data');
        $this->assertSame([null, 2, [], 0], [$empty['readiness']['score'], $empty['readiness']['exams_needed'], $empty['weaknesses'], $empty['totals']['exams']]);
        $this->assertCount(21, $empty['mastery']);

        // Semua jawaban salah: (0 + 2) / (5 + 4) = 0,222.
        $attempt = $this->practice();
        foreach ($attempt['questions'] as $question) {
            $wrong = Question::firstWhere('content', $question['content'])->options->firstWhere('weight', 0)->id;
            $this->putJson("/api/v1/exam-sessions/{$attempt['id']}/answers/{$question['position']}", ['option_id' => $wrong, 'is_flagged' => false, 'revision' => 1, 'seconds_spent' => 10])->assertOk();
        }
        $this->assertSame([], $this->getJson('/api/v1/analytics')->json('data.weaknesses')); // Sesi belum selesai belum dihitung.
        $this->postJson("/api/v1/exam-sessions/{$attempt['id']}/submit");

        $data = $this->getJson('/api/v1/analytics')->json('data');
        $this->assertSame([$this->subcategory->id, 0.222, 5], [$data['weaknesses'][0]['subcategory_id'], $data['weaknesses'][0]['mastery'], $data['weaknesses'][0]['answered']]);
        $this->assertSame(['exams' => 0, 'practices' => 1, 'questions_answered' => 5], $data['totals']);
    }
}
