<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\ExamPackage;
use App\Models\ExamType;
use App\Models\PassingGrade;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use PHPUnit\Framework\Attributes\DataProvider;

class PermissionMatrixTest extends AdminTestCase
{
    private const STAFF = ['editor', 'peninjau', 'admin'];

    private const EDITORS = ['editor', 'admin'];

    private const REVIEWERS = ['peninjau', 'admin'];

    private const ADMIN = ['admin'];

    /** Tabel PRD bagian 4, ditulis ulang di sini agar perubahan izin yang tidak disengaja ketahuan. */
    private const ROUTES = [
        'GET dashboard' => self::STAFF,
        'GET users' => self::ADMIN,
        'PATCH users/{user}' => self::ADMIN,
        'GET exam-types' => self::ADMIN,
        'POST exam-types' => self::ADMIN,
        'PATCH exam-types/{examType}' => self::ADMIN,
        'GET categories' => self::ADMIN,
        'POST categories' => self::ADMIN,
        'PATCH categories/{category}' => self::ADMIN,
        'DELETE categories/{category}' => self::ADMIN,
        'GET subcategories' => self::ADMIN,
        'POST subcategories' => self::ADMIN,
        'PATCH subcategories/{subcategory}' => self::ADMIN,
        'DELETE subcategories/{subcategory}' => self::ADMIN,
        'GET exam-packages' => self::ADMIN,
        'POST exam-packages' => self::ADMIN,
        'PUT exam-packages/{package}' => self::ADMIN,
        'DELETE exam-packages/{package}' => self::ADMIN,
        'GET passing-grades' => self::ADMIN,
        'POST passing-grades' => self::ADMIN,
        'PUT passing-grades/{grade}' => self::ADMIN,
        'DELETE passing-grades/{grade}' => self::ADMIN,
        'GET questions' => self::STAFF,
        'GET questions/{question}' => self::STAFF,
        'POST questions/similar' => self::STAFF,
        'POST questions' => self::EDITORS,
        'PUT questions/{question}' => self::EDITORS,
        'DELETE questions/{question}' => self::EDITORS,
        'POST questions/{question}/submit' => self::EDITORS,
        'POST questions/{question}/review' => self::REVIEWERS,
        'POST questions/{question}/archive' => self::REVIEWERS,
        'POST question-images' => self::EDITORS,
        'GET question-imports' => self::EDITORS,
        'POST question-imports' => self::EDITORS,
        'GET question-imports/template' => self::EDITORS,
        'GET ai-generations' => self::EDITORS,
        'POST ai-generations' => self::EDITORS,
        'GET exam-sessions' => self::ADMIN,
        'POST exam-sessions/{session}/finish' => self::ADMIN,
        'GET results' => self::ADMIN,
        'GET results/export' => self::ADMIN,
        'GET reports' => self::ADMIN,
        'GET settings' => self::ADMIN,
        'PUT settings' => self::ADMIN,
        'GET audit-logs' => self::ADMIN,
    ];

    public static function routes(): iterable
    {
        foreach (self::ROUTES as $route => $roles) {
            yield $route => [$route, $roles];
        }
    }

    #[DataProvider('routes')]
    public function test_only_permitted_roles_get_through(string $route, array $allowed): void
    {
        [$method, $path] = explode(' ', $route);
        $participant = $this->userAs();
        $ids = [
            '{user}' => $participant->id,
            '{examType}' => ExamType::value('id'),
            '{category}' => Category::value('id'),
            '{subcategory}' => $this->subcategory('nasionalisme')->id,
            '{package}' => ExamPackage::value('id'),
            '{grade}' => PassingGrade::where('is_default', true)->value('id'),
            '{question}' => $this->makeQuestion($this->subcategory('nasionalisme')->id)->id,
            '{session}' => str_contains($path, '{session}') ? $this->startExam($participant, $this->smallPackage())->id : '',
        ];
        $url = '/api/v1/admin/'.strtr($path, $ids);

        $this->json($method, $url)->assertUnauthorized();

        foreach (['peserta', 'editor', 'peninjau', 'admin'] as $role) {
            $this->actingRole($role);
            // Dibatalkan lagi, supaya penghapusan oleh satu peran tidak memengaruhi peran berikutnya.
            DB::beginTransaction();
            $status = $this->json($method, $url)->getStatusCode();
            DB::rollBack();

            if (in_array($role, $allowed, true)) {
                // Isi permintaan sengaja kosong, jadi 409, 422, dan 503 berarti sudah melewati pemeriksaan izin.
                $this->assertContains($status, [200, 202, 204, 409, 422, 503], "$role seharusnya boleh $route");
            } else {
                $this->assertSame(403, $status, "$role seharusnya tidak boleh $route");
            }
        }
    }

    public function test_the_matrix_covers_every_admin_route(): void
    {
        $registered = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'api/v1/admin/'))
            ->map(fn ($route) => $route->methods()[0].' '.substr($route->uri(), strlen('api/v1/admin/')));

        $this->assertEqualsCanonicalizing(array_keys(self::ROUTES), $registered->values()->all());
    }

    public function test_unknown_or_malformed_ids_are_not_found(): void
    {
        $this->actingRole('admin');

        foreach (['questions/abc', 'questions/999999', 'questions/99999999999999999999'] as $path) {
            $this->getJson("/api/v1/admin/$path")->assertNotFound();
        }
        $this->postJson('/api/v1/admin/exam-sessions/bukan-uuid/finish')->assertNotFound();
    }
}
