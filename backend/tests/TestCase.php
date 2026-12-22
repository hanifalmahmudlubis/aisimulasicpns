<?php

namespace Tests;

use App\Models\Question;
use App\Models\User;
use Database\Seeders\CatalogSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use LazilyRefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // SPA dikenali Sanctum lewat asal permintaan, sama seperti di peramban.
        $this->withHeader('Referer', config('cpns.frontend_url'));
    }

    /** Peran dan katalog SKD 2026 tanpa bank soal bawaan. */
    protected function seedCatalog(): void
    {
        $this->seed([RoleSeeder::class, CatalogSeeder::class]);
    }

    protected function userAs(string $role = 'peserta', array $attributes = []): User
    {
        return User::factory()->create($attributes)->assignRole($role)->fresh();
    }

    /** Soal terbit sederhana. Opsi pertama adalah kunci, atau bobot 5 untuk TKP. */
    protected function makeQuestion(int $subcategoryId, bool $weighted = false, array $attributes = []): Question
    {
        static $number = 0;
        $number++;

        $question = Question::create([
            'subcategory_id' => $subcategoryId, 'difficulty' => 'medium', 'content' => "Soal nomor $number", 'explanation' => "RAHASIA-PEMBAHASAN-$number",
            'status' => 'published', 'origin' => 'manual', 'source' => 'Uji', 'license' => 'Uji', 'content_hash' => hash('sha256', "$number"), ...$attributes,
        ]);
        foreach (range(1, 5) as $position) {
            $question->options()->create(['position' => $position, 'content' => "Opsi $position soal $number", 'weight' => $weighted ? 6 - $position : ($position === 1 ? 1 : 0)]);
        }

        return $question;
    }
}
