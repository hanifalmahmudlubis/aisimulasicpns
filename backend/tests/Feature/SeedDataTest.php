<?php

namespace Tests\Feature;

use App\Models\ExamPackage;
use App\Models\Question;
use App\Models\Subcategory;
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
        $this->assertCount(220, $questions);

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
        $this->assertLessThan(45, $positions->max());

        // Dua simulasi penuh tanpa soal berulang.
        $sections = ExamPackage::first()->sections()->with(['rules', 'category'])->get();
        foreach ($sections->flatMap->rules as $rule) {
            $this->assertGreaterThanOrEqual(2 * $rule->question_count, $questions->where('subcategory_id', $rule->subcategory_id)->count(), Subcategory::find($rule->subcategory_id)->name);
        }
        $this->assertSame([110, 550], [$sections->sum(fn ($s) => $s->questionCount()), $sections->sum(fn ($s) => $s->maxScore())]);

        $this->seed(DatabaseSeeder::class); // Aman diulang.
        $this->assertSame(220, Question::count());
    }
}
