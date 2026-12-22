<?php

namespace Tests\Feature;

use App\Models\ExamPackage;
use App\Models\Question;
use App\Models\Subcategory;
use App\Models\User;
use App\Services\Analytics\Mastery;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Bank soal bawaan harus lengkap dan sah sebelum bisa dipakai siapa pun. */
class SeedDataTest extends TestCase
{
    public function test_bank_soal_bawaan(): void
    {
        Storage::fake('public');
        $this->seed(DatabaseSeeder::class);

        $questions = Question::with(['options', 'subcategory.category'])->get();
        $this->assertSame([2021 => 110, 2023 => 110, 2024 => 110, 2026 => 220], $questions->countBy('pattern_year')->sortKeys()->all());

        foreach ($questions as $question) {
            $label = "{$question->subcategory->code}: ".mb_substr($question->content, 0, 60);
            $weights = $question->options->pluck('weight')->sort()->values()->all();
            $this->assertSame($question->subcategory->category->code === 'TKP' ? [1, 2, 3, 4, 5] : [0, 0, 0, 0, 1], $weights, $label);
            $this->assertCount(5, $question->options->unique(fn ($option) => $option->content.$option->image_path), $label);
            $this->assertGreaterThanOrEqual(80, mb_strlen($question->explanation), $label);

            $text = $question->content.' '.$question->explanation.' '.$question->options->pluck('content')->implode(' ');
            $this->assertDoesNotMatchRegularExpression('/\b(opsi|jawaban|pilihan) [A-E]\b/', $text, $label);
            $this->assertStringNotContainsString('\n', $text, $label);
            $this->assertDoesNotMatchRegularExpression('/<[a-z\/]/i', $text, $label);

            if ($question->subcategory->requires_image) {
                foreach ([$question->image_path, ...$question->options->pluck('image_path')] as $path) {
                    Storage::disk('public')->assertExists($path);
                }
            }
        }

        // Kunci tidak boleh selalu di posisi yang sama setelah diacak.
        $positions = $questions->where('subcategory.category.code', '<>', 'TKP')->map(fn ($question) => $question->options->firstWhere('weight', 1)->position)->countBy();
        $this->assertCount(5, $positions);
        $this->assertLessThan(0.3, $positions->max() / $positions->sum());

        // Pola 2026 cukup untuk dua simulasi penuh tanpa soal berulang, pola tahun lain untuk satu.
        $packages = ExamPackage::with(['sections.rules', 'sections.category'])->get();
        $this->assertSame([2021, 2023, 2024, 2026], $packages->pluck('pattern_year')->sort()->values()->all());
        foreach ($packages as $package) {
            $stock = $questions->where('pattern_year', $package->pattern_year)->countBy('subcategory_id');
            foreach ($package->sections->flatMap->rules as $rule) {
                $needed = $rule->question_count * ($package->pattern_year === 2026 ? 2 : 1);
                $this->assertGreaterThanOrEqual($needed, $stock[$rule->subcategory_id] ?? 0, "$package->name: ".Subcategory::find($rule->subcategory_id)->name);
            }
            $this->assertSame([30, 35, 45], $package->sections->map(fn ($s) => $s->questionCount())->all(), $package->name);
            $this->assertSame(550, $package->sections->sum(fn ($s) => $s->maxScore()), $package->name);
        }

        // Submateri yang tidak lagi diujikan tidak ikut dihitung di penguasaan.
        $this->assertCount(21, app(Mastery::class)->of(User::factory()->create()));

        $this->seed(DatabaseSeeder::class); // Aman diulang.
        $this->assertSame([550, 4], [Question::count(), ExamPackage::count()]);
    }
}
