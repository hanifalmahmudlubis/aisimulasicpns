<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ExamPackage;
use App\Models\ExamType;
use App\Models\PassingGrade;

class CatalogAdminTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingRole('admin');
    }

    public function test_taxonomy_crud(): void
    {
        $type = $this->postJson('/api/v1/admin/exam-types', ['code' => 'PPPK', 'name' => 'Seleksi PPPK'])->assertCreated()->assertJsonPath('data.is_active', true)->json('data.id');
        $this->postJson('/api/v1/admin/exam-types', ['code' => 'PPPK', 'name' => 'Ganda'])->assertJsonValidationErrors('code');
        $this->patchJson("/api/v1/admin/exam-types/$type", ['is_active' => false])->assertOk()->assertJsonPath('data.name', 'Seleksi PPPK')->assertJsonPath('data.is_active', false);

        $category = $this->postJson('/api/v1/admin/categories', ['exam_type_id' => $type, 'code' => 'TEK', 'name' => 'Teknis', 'scoring_method' => 'binary', 'mastery_target' => 0.7, 'position' => 2])
            ->assertCreated()->assertJsonPath('data.scoring_method', 'binary')->json('data.id');
        $this->patchJson("/api/v1/admin/categories/$category", ['scoring_method' => 'weighted'])->assertOk()->assertJsonPath('data.scoring_method', 'weighted');
        $this->patchJson("/api/v1/admin/categories/$category", ['mastery_target' => 1.5])->assertJsonValidationErrors('mastery_target');

        $subcategory = $this->postJson('/api/v1/admin/subcategories', ['category_id' => $category, 'code' => 'umum', 'name' => 'Umum', 'description' => 'Dasar'])
            ->assertCreated()->assertJsonPath('data.requires_image', false)->json('data.id');
        $this->patchJson("/api/v1/admin/subcategories/$subcategory", ['description' => null])->assertOk()->assertJsonPath('data.description', null)->assertJsonPath('data.code', 'umum');

        $this->deleteJson("/api/v1/admin/categories/$category")->assertConflict()->assertJsonPath('code', 'in_use');
        $this->deleteJson("/api/v1/admin/subcategories/$subcategory")->assertNoContent();
        $this->deleteJson("/api/v1/admin/categories/$category")->assertNoContent();
        $this->assertSame('category.deleted', AuditLog::latest('id')->value('action'));
    }

    public function test_code_stays_unique_when_moved_to_another_parent(): void
    {
        $skb = ExamType::where('code', 'SKB')->value('id');
        $this->postJson('/api/v1/admin/categories', ['exam_type_id' => $skb, 'code' => 'TWK', 'name' => 'Salinan', 'scoring_method' => 'binary'])->assertCreated();
        $twk = Category::where('code', 'TWK')->orderBy('id')->value('id');

        $this->patchJson("/api/v1/admin/categories/$twk", ['exam_type_id' => $skb])->assertJsonValidationErrors('code');
        $this->patchJson("/api/v1/admin/categories/$twk", ['exam_type_id' => 'abc'])->assertJsonValidationErrors('exam_type_id');
    }

    public function test_used_taxonomy_is_protected(): void
    {
        $subcategory = $this->subcategory('nasionalisme');
        $twk = $subcategory->category_id;
        $tiu = Category::where('code', 'TIU')->value('id');
        ExamPackage::query()->forceDelete();
        $question = $this->makeQuestion($subcategory->id);

        $this->deleteJson("/api/v1/admin/subcategories/$subcategory->id")->assertConflict()->assertJsonPath('code', 'in_use');
        $this->patchJson("/api/v1/admin/categories/$twk", ['scoring_method' => 'weighted'])->assertConflict()->assertJsonPath('code', 'in_use');
        $this->patchJson("/api/v1/admin/subcategories/$subcategory->id", ['category_id' => $tiu])->assertOk();
        $this->patchJson("/api/v1/admin/subcategories/$subcategory->id", ['category_id' => $twk])->assertOk();

        $this->answer($this->userAs(), $question, 1);
        $question->delete();
        $this->patchJson("/api/v1/admin/subcategories/$subcategory->id", ['category_id' => $tiu])->assertConflict()->assertJsonPath('code', 'in_use');
        $this->patchJson("/api/v1/admin/categories/$twk", ['scoring_method' => 'weighted'])->assertConflict();
        $this->patchJson("/api/v1/admin/subcategories/$subcategory->id", ['category_id' => $twk, 'name' => 'Nama Baru'])->assertOk()->assertJsonPath('data.name', 'Nama Baru');
    }

    public function test_subcategory_in_a_study_plan_is_not_deleted_with_the_schedule(): void
    {
        ExamPackage::query()->forceDelete();
        $plan = $this->userAs()->studyPlans()->create(['exam_date' => now()->addMonth(), 'daily_minutes' => 30, 'study_days' => [1], 'source' => 'rule']);
        $plan->items()->create(['date' => now(), 'kind' => 'practice', 'subcategory_id' => $this->subcategory('silogisme')->id, 'minutes' => 30, 'focus' => 'Latihan']);

        $this->deleteJson('/api/v1/admin/subcategories/'.$this->subcategory('silogisme')->id)->assertConflict();
        $this->assertSame(1, $plan->items()->count());
    }

    private function packagePayload(array $changes = []): array
    {
        $subcategory = $this->subcategory('silogisme');

        return ['name' => 'Paket Uji Coba', 'duration_minutes' => 60, 'sections' => [
            ['category_id' => $subcategory->category_id, 'correct_score' => 5, 'wrong_score' => 0, 'blank_score' => 0, 'rules' => [
                ['subcategory_id' => $subcategory->id, 'question_count' => 2],
            ]],
        ], ...$changes];
    }

    public function test_package_is_created_with_a_unique_slug_and_replaced_by_put(): void
    {
        $id = $this->postJson('/api/v1/admin/exam-packages', $this->packagePayload())->assertCreated()
            ->assertJsonPath('data.slug', 'paket-uji-coba')->assertJsonPath('data.is_published', false)->assertJsonPath('data.question_count', 2)->json('data.id');
        $this->deleteJson("/api/v1/admin/exam-packages/$id")->assertNoContent();
        $this->assertSoftDeleted('exam_packages', ['id' => $id]);

        $second = $this->postJson('/api/v1/admin/exam-packages', $this->packagePayload())->assertCreated()->assertJsonPath('data.slug', 'paket-uji-coba-2')->json('data.id');
        $twk = $this->subcategory('integritas');
        $this->putJson("/api/v1/admin/exam-packages/$second", $this->packagePayload(['name' => 'Ganti Nama', 'sections' => [
            ['category_id' => $twk->category_id, 'rules' => [['subcategory_id' => $twk->id, 'question_count' => 7]]],
        ]]))->assertOk()->assertJsonPath('data.slug', 'paket-uji-coba-2')->assertJsonCount(1, 'data.sections')->assertJsonPath('data.max_score', 35);

        $log = AuditLog::where('action', 'exam_package.sections')->sole();
        $this->assertSame(7, $log->changes['sections']['to'][0]['rules'][$twk->id]);
        $this->getJson('/api/v1/admin/exam-packages')->assertOk()->assertJsonPath('meta.total', 2);
    }

    public function test_package_structure_must_be_consistent(): void
    {
        $silogisme = $this->subcategory('silogisme');
        $twk = $this->subcategory('nasionalisme');
        $url = '/api/v1/admin/exam-packages';

        $this->postJson($url, $this->packagePayload(['sections' => [
            ['category_id' => $twk->category_id, 'rules' => [['subcategory_id' => $silogisme->id, 'question_count' => 1]]],
        ]]))->assertJsonValidationErrors('sections.0.rules.0.subcategory_id');

        $this->postJson($url, $this->packagePayload(['exam_type_id' => ExamType::where('code', 'SKB')->value('id')]))->assertJsonValidationErrors('sections.0.category_id');

        $rule = ['subcategory_id' => $silogisme->id, 'question_count' => 1];
        $this->postJson($url, $this->packagePayload(['sections' => [['category_id' => $silogisme->category_id, 'rules' => [$rule, $rule]]]]))
            ->assertJsonValidationErrors('sections.0.rules.0.subcategory_id');
        $section = ['category_id' => $silogisme->category_id, 'rules' => [$rule]];
        $this->postJson($url, $this->packagePayload(['sections' => [$section, $section]]))->assertJsonValidationErrors('sections.0.category_id');
        $this->postJson($url, $this->packagePayload(['sections' => []]))->assertJsonValidationErrors('sections');
        $this->assertSame(1, ExamPackage::count());
    }

    public function test_package_without_enough_questions_cannot_be_published(): void
    {
        $silogisme = $this->subcategory('silogisme');
        $this->makeQuestion($silogisme->id);
        $this->makeQuestion($silogisme->id, attributes: ['status' => 'draft']);
        $this->makeQuestion($silogisme->id, attributes: ['owner_id' => $this->userAs()->id]);

        $response = $this->postJson('/api/v1/admin/exam-packages', $this->packagePayload(['is_published' => true]))->assertJsonValidationErrors('is_published');
        $this->assertStringContainsString('Silogisme baru 1 dari 2', $response->json('errors.is_published.0'));

        $this->makeQuestion($silogisme->id);
        $id = $this->postJson('/api/v1/admin/exam-packages', $this->packagePayload(['is_published' => true]))->assertCreated()->json('data.id');

        // Paket yang sudah terbit tetap diperiksa walau `is_published` tidak dikirim ulang.
        $payload = $this->packagePayload();
        $payload['sections'][0]['rules'][0]['question_count'] = 3;
        $this->putJson("/api/v1/admin/exam-packages/$id", $payload)->assertJsonValidationErrors('is_published');
        $this->putJson("/api/v1/admin/exam-packages/$id", [...$payload, 'is_published' => false])->assertOk();
    }

    public function test_changing_a_package_leaves_the_running_session_untouched(): void
    {
        $package = $this->smallPackage();
        $session = $this->startExam($this->userAs(), $package);
        $before = $session->fresh()->only(['ends_at', 'config']);

        $this->putJson("/api/v1/admin/exam-packages/$package->id", $this->packagePayload(['duration_minutes' => 5, 'is_published' => false]))->assertOk();

        $this->assertEquals($before, $session->fresh()->only(['ends_at', 'config']));
    }

    public function test_exactly_one_default_passing_grade_per_exam_type(): void
    {
        $default = PassingGrade::where('is_default', true)->sole();
        $twk = Category::where('code', 'TWK')->value('id');
        $payload = ['name' => 'Jalur Baru', 'is_default' => true, 'items' => [['category_id' => $twk, 'min_score' => 70]]];

        $new = $this->postJson('/api/v1/admin/passing-grades', $payload)->assertCreated()->assertJsonPath('data.is_default', true)->json('data.id');
        $this->assertSame([$new], PassingGrade::where('is_default', true)->pluck('id')->all());

        $this->deleteJson("/api/v1/admin/passing-grades/$new")->assertConflict()->assertJsonPath('code', 'in_use');
        $this->putJson("/api/v1/admin/passing-grades/$new", [...$payload, 'is_default' => false])->assertJsonValidationErrors('is_default');
        $this->putJson("/api/v1/admin/passing-grades/$default->id", ['name' => 'Umum', 'min_total' => 300, 'is_default' => true, 'items' => []])->assertOk()->assertJsonPath('data.items', []);
        $this->assertSame([$default->id], PassingGrade::where('is_default', true)->pluck('id')->all());
        $this->deleteJson("/api/v1/admin/passing-grades/$new")->assertNoContent();

        $this->assertArrayHasKey('items', AuditLog::where('action', 'passing_grade.items')->sole()->changes);
    }

    public function test_first_passing_grade_of_an_exam_type_becomes_the_default(): void
    {
        $skb = ExamType::where('code', 'SKB')->value('id');

        $this->postJson('/api/v1/admin/passing-grades', ['exam_type_id' => $skb, 'name' => 'SKB', 'min_total' => 100, 'is_default' => false, 'items' => []])
            ->assertCreated()->assertJsonPath('data.is_default', true);
        $this->assertSame(2, PassingGrade::where('is_default', true)->count());
    }

    public function test_passing_grade_input_is_validated(): void
    {
        $twk = Category::where('code', 'TWK')->value('id');
        $item = ['category_id' => $twk, 'min_score' => 10];

        $this->postJson('/api/v1/admin/passing-grades', ['name' => 'Kosong', 'items' => []])->assertJsonValidationErrors('min_total');
        $this->postJson('/api/v1/admin/passing-grades', ['name' => 'Ganda', 'items' => [$item, $item]])->assertJsonValidationErrors('items.0.category_id');
        $this->postJson('/api/v1/admin/passing-grades', ['name' => 'Beda jenis', 'exam_type_id' => ExamType::where('code', 'SKB')->value('id'), 'items' => [$item]])
            ->assertJsonValidationErrors('items.0.category_id');
    }
}
