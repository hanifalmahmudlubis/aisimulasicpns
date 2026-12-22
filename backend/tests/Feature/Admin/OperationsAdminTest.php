<?php

namespace Tests\Feature\Admin;

use App\Enums\FinishReason;
use App\Jobs\GenerateQuestions;
use App\Models\AiGeneration;
use App\Models\AuditLog;
use App\Models\ExamResult;
use App\Models\Setting;
use App\Services\Exam\FinishSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;

class OperationsAdminTest extends AdminTestCase
{
    public function test_monitoring_lists_running_exams_and_can_force_finish(): void
    {
        $this->actingRole('admin');
        $package = $this->smallPackage();
        $participant = $this->userAs('peserta', ['name' => 'Dimas']);
        $session = $this->startExam($participant, $package);
        $answer = $session->answers()->first();
        $answer->update(['question_option_id' => $answer->option_order[0]]);
        $this->answer($this->userAs(), $this->makeQuestion($this->subcategory('berhitung')->id), 1);

        $this->getJson('/api/v1/admin/exam-sessions')->assertOk()->assertJsonPath('meta.total', 1)->assertJson(['data' => [[
            'id' => $session->id, 'user' => ['id' => $participant->id, 'name' => 'Dimas'], 'title' => 'Paket Kecil', 'mode' => 'tryout',
            'status' => 'in_progress', 'answered' => 1, 'total' => 2, 'focus_losses' => 0,
        ]]])
            ->assertJsonStructure(['data' => [['started_at', 'ends_at']]]);

        $this->postJson("/api/v1/admin/exam-sessions/$session->id/finish")->assertOk()->assertJsonPath('data.finish_reason', 'admin')->assertJsonPath('data.session_id', $session->id);
        $this->postJson("/api/v1/admin/exam-sessions/$session->id/finish")->assertOk();
        $this->assertSame(1, ExamResult::count());
        $this->assertSame($session->id, AuditLog::where('action', 'exam_session.finished')->sole()->subject_id);
        $this->getJson('/api/v1/admin/exam-sessions')->assertJsonPath('data', []);
    }

    public function test_results_filters_and_export_neutralises_formulas(): void
    {
        $this->actingRole('admin');
        $package = $this->smallPackage();
        $evil = $this->userAs('peserta', ['name' => '=HYPERLINK("http://jahat.test")', 'email' => 'jahat@contoh.test']);
        foreach ([$evil, $this->userAs('peserta', ['name' => 'Sari, S.Pd.'])] as $user) {
            app(FinishSession::class)->handle($this->startExam($user, $package), FinishReason::Submitted);
        }
        ExamResult::where('user_id', $evil->id)->update(['passed' => true, 'finished_at' => '2026-01-10 23:30:00+00']); // 11 Januari pukul 06.30 WIB.

        $this->getJson('/api/v1/admin/results')->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.sections', ['TWK' => 0, 'TKP' => 0])
            ->assertJsonStructure(['data' => [['id', 'session_id', 'user' => ['id', 'name', 'email'], 'title', 'mode', 'total_score', 'max_score', 'passed', 'finished_at']]]);
        $total = fn (string $query) => $this->getJson("/api/v1/admin/results?$query")->assertOk()->json('meta.total');
        $this->assertSame(1, $total('passed=true'));
        $this->assertSame(1, $total('passed=0'));
        $this->assertSame(1, $total('search=jahat@'));
        $this->assertSame(1, $total('from=2026-01-11&to=2026-01-11'));
        $this->assertSame(0, $total('from=2026-01-09&to=2026-01-10'));
        $this->assertSame(2, $total("package_id=$package->id"));
        $this->getJson('/api/v1/admin/results?from=kemarin')->assertUnprocessable();

        $csv = $this->get('/api/v1/admin/results/export')->assertOk()->streamedContent();
        $this->assertStringStartsWith("\u{FEFF}Nama,Email,Paket,Mode,TWK,TKP,Total", $csv);
        $rows = array_map(fn ($line) => str_getcsv($line, escape: ''), explode("\n", trim($csv)));
        $this->assertCount(3, $rows);
        $this->assertSame('Sari, S.Pd.', $rows[1][0]);
        $this->assertSame('\'=HYPERLINK("http://jahat.test")', $rows[2][0]);
        $this->assertSame(['Paket Kecil', 'Simulasi', '0', '0', '0', '10', 'Memenuhi'], array_slice($rows[2], 2, 7));
        $this->assertStringNotContainsString('HYPERLINK', $this->get('/api/v1/admin/results/export?passed=false')->streamedContent());
    }

    public function test_export_neutralises_every_formula_prefix(): void
    {
        $this->actingRole('admin');
        $package = $this->smallPackage();
        foreach (['+1', '-1', '@SUM(A1)', "\t=1"] as $name) {
            app(FinishSession::class)->handle($this->startExam($this->userAs('peserta', ['name' => $name]), $package), FinishReason::Submitted);
        }

        $csv = $this->get('/api/v1/admin/results/export')->streamedContent();
        foreach (["'+1,", "'-1,", "'@SUM(A1),", "\"'\t=1\","] as $cell) {
            $this->assertStringContainsString("\n$cell", $csv);
        }
    }

    public function test_reports_flag_suspicious_items(): void
    {
        $this->actingRole('admin');
        $berhitung = $this->subcategory('berhitung')->id;
        $tkp = $this->subcategory('pelayanan-publik')->id;

        $suspect = $this->makeQuestion($berhitung);
        $this->answerInFinishedSessions($suspect, [1 => 6, 2 => 11, 3 => 3]);
        $weighted = $this->makeQuestion($tkp, true);
        $this->answerInFinishedSessions($weighted, [1 => 5, 2 => 15]);
        $easy = $this->makeQuestion($berhitung);
        $this->answerInFinishedSessions($easy, [1 => 20]);
        $spread = $this->makeQuestion($berhitung); // Tepat 95%, belum "terlalu mudah".
        $this->answerInFinishedSessions($spread, [1 => 19, 2 => 1]);
        $few = $this->makeQuestion($berhitung);
        $this->answerInFinishedSessions($few, [2 => 19]);
        $this->answer($this->userAs(), $few, 2); // Sesi belum selesai, tidak dihitung.

        $data = $this->getJson('/api/v1/admin/reports')->assertOk()->assertJsonPath('data.pass_rate', null)->json('data');
        $items = collect($data['items'])->keyBy('question_id');

        $this->assertEqualsCanonicalizing([$suspect->id, $weighted->id, $easy->id, $spread->id], $items->keys()->all());
        $this->assertSame(['suspect_key', 20, 0.3, 0.55], [$items[$suspect->id]['flag'], $items[$suspect->id]['answered'], $items[$suspect->id]['correct_rate'], $items[$suspect->id]['top_wrong_rate']]);
        $this->assertSame(['suspect_key', 'TKP'], [$items[$weighted->id]['flag'], $items[$weighted->id]['category_code']]);
        $this->assertSame('too_easy', $items[$easy->id]['flag']);
        $this->assertNull($items[$spread->id]['flag']);
        $this->assertSame('suspect_key', $data['items'][0]['flag']);
    }

    public function test_hard_item_is_not_a_suspect_key_unless_one_wrong_option_dominates(): void
    {
        $this->actingRole('admin');
        $hard = $this->makeQuestion($this->subcategory('berhitung')->id);
        $this->answerInFinishedSessions($hard, [1 => 4, 2 => 7, 3 => 7, 4 => 7, 5 => 7]);
        $close = $this->makeQuestion($this->subcategory('berhitung')->id);
        $this->answerInFinishedSessions($close, [1 => 9, 2 => 10, 3 => 1]);

        $flags = collect($this->getJson('/api/v1/admin/reports')->json('data.items'))->pluck('flag', 'question_id');
        $this->assertSame(['too_hard', null], [$flags[$hard->id], $flags[$close->id]]);
    }

    public function test_reports_summarise_exams_only(): void
    {
        $this->actingRole('admin');
        $package = $this->smallPackage();
        foreach ([true, false, false, null] as $passed) {
            $result = app(FinishSession::class)->handle($this->startExam($this->userAs(), $package), FinishReason::Submitted);
            $result->update(['passed' => $passed, 'total_score' => 5]);
        }
        $result->update(['mode' => 'practice', 'total_score' => 10]);

        $this->getJson('/api/v1/admin/reports')->assertJsonPath('data.pass_rate', 0.3333)->assertJsonPath('data.avg_total', 5)
            ->assertJsonPath('data.sections.0', ['category_code' => 'TWK', 'avg' => 0, 'max' => 5])->assertJsonPath('data.items', []);
    }

    public function test_settings_are_validated_saved_and_audited(): void
    {
        $this->actingRole('admin');
        $url = '/api/v1/admin/settings';
        $weights = ['accuracy' => 40, 'mastery' => 30, 'trend' => 10, 'consistency' => 10, 'speed' => 10];

        $this->getJson($url)->assertOk()->assertExactJson(['data' => config('cpns.settings')]);
        $this->putJson($url, ['ai_daily_messages' => 0, 'readiness_weights' => $weights])->assertOk()->assertJsonPath('data.ai_daily_messages', 0)
            ->assertJson(['data' => ['readiness_weights' => $weights]])->assertJsonPath('data.ai_daily_generations', 5);
        $this->assertSame(0, Setting::get('ai_daily_messages'));
        $this->putJson($url, ['ai_daily_messages' => 12])->assertOk();
        $this->assertEquals(['from' => '0', 'to' => '12'], AuditLog::where('action', 'setting.updated')->sole()->changes['value']);

        foreach ([
            'ai_daily_messages' => ['ai_daily_messages' => 501],
            'ai_daily_generations' => ['ai_daily_generations' => 'banyak'],
            'readiness_cap_below_threshold' => ['readiness_cap_below_threshold' => -1],
            'readiness_weights' => ['readiness_weights' => [...$weights, 'speed' => 11]],
            'readiness_weights.speed' => ['readiness_weights' => [...$weights, 'accuracy' => 60, 'speed' => -10]],
            'app_debug' => ['app_debug' => true],
        ] as $field => $payload) {
            $this->putJson($url, $payload)->assertJsonValidationErrors($field);
        }
        $this->putJson($url, ['readiness_weights' => ['accuracy' => 100]])->assertJsonValidationErrors('readiness_weights');
        $this->assertEquals($weights, Setting::get('readiness_weights'));
    }

    public function test_audit_log_lists_and_filters(): void
    {
        $admin = $this->actingRole('admin');
        $question = $this->makeQuestion($this->subcategory('berhitung')->id);
        $question->delete();
        DB::table('audit_logs')->insert(['action' => 'user.role', 'user_id' => null]);

        $this->getJson('/api/v1/admin/audit-logs')->assertOk()->assertJsonPath('data.0.user', null)->assertJsonPath('data.1.user', ['id' => $admin->id, 'name' => $admin->name])
            ->assertJsonPath('data.1.action', 'question.deleted')->assertJsonPath('data.1.subject_id', (string) $question->id)
            ->assertJsonStructure(['data' => [['id', 'user', 'action', 'subject_type', 'subject_id', 'changes', 'ip', 'created_at']]]);
        $this->getJson('/api/v1/admin/audit-logs?action=question')->assertJsonPath('meta.total', 2);
        $this->getJson('/api/v1/admin/audit-logs?action=question.deleted')->assertJsonPath('meta.total', 1);
        $this->getJson("/api/v1/admin/audit-logs?user_id=$admin->id")->assertJsonPath('meta.total', 2);
    }

    public function test_ai_generation_is_queued_for_the_bank(): void
    {
        Queue::fake();
        $editor = $this->actingRole('editor');
        $url = '/api/v1/admin/ai-generations';
        $payload = ['subcategory_id' => $this->subcategory('silogisme')->id, 'difficulty' => 'medium', 'count' => 3, 'instructions' => 'Tema pelayanan.'];

        config(['cpns.ai.api_key' => null]);
        $this->postJson($url, $payload)->assertStatus(503)->assertJsonPath('code', 'ai_unavailable');
        Queue::assertNothingPushed();

        config(['cpns.ai.api_key' => 'uji']);
        $this->postJson($url, [...$payload, 'subcategory_id' => $this->subcategory('serial-gambar')->id])->assertJsonValidationErrors('subcategory_id');
        $this->postJson($url, [...$payload, 'count' => 11])->assertJsonValidationErrors('count');
        $id = $this->postJson($url, $payload)->assertStatus(202)->assertJsonPath('data.audience', 'bank')->assertJsonPath('data.status', 'pending')->json('data.id');
        Queue::assertPushed(GenerateQuestions::class, fn ($job) => $job->generation->id === $id);

        AiGeneration::create(['user_id' => $editor->id, 'subcategory_id' => $payload['subcategory_id'], 'difficulty' => 'easy', 'count' => 1, 'audience' => 'practice']);
        $this->getJson($url)->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $id);
    }

    public function test_dashboard_numbers(): void
    {
        $package = $this->smallPackage();
        $this->makeQuestion($this->subcategory('berhitung')->id, attributes: ['status' => 'in_review']);
        foreach ([now(), now()->subDays(13), now()->subDays(14)] as $finishedAt) {
            app(FinishSession::class)->handle($this->startExam($this->userAs(), $package), FinishReason::Submitted)->update(['finished_at' => $finishedAt]);
        }
        $this->startExam($this->userAs(), $package);
        // Stok pola lama tidak boleh menutupi kekurangan pola terbaru.
        $this->makeQuestion($this->subcategory('nasionalisme')->id, attributes: ['pattern_year' => 2021]);
        $this->actingRole('peninjau');

        $data = $this->getJson('/api/v1/admin/dashboard')->assertOk()->json('data');

        $this->assertSame([5, 1, 1, 3, 1], [$data['users'], $data['active_sessions'], $data['exams_today'], $data['questions_published'], $data['questions_in_review']]);
        $this->assertCount(14, $data['daily']);
        $this->assertSame(['date' => now()->toDateString(), 'exams' => 1, 'practices' => 0], $data['daily'][13]);
        $this->assertSame([1, 0], [$data['daily'][0]['exams'], $data['daily'][1]['exams']]);
        // Paket bawaan butuh 6 soal nasionalisme, paket kecil hanya 1.
        $this->assertSame(['subcategory' => 'Nasionalisme', 'category_code' => 'TWK', 'published' => 1, 'needed' => 12], $data['bank'][0]);
        $this->assertCount(21, $data['bank']);
    }
}
