<?php

namespace Database\Seeders;

use App\Enums\QuestionStatus;
use App\Enums\ScoringMethod;
use App\Models\Question;
use App\Models\Subcategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Bank soal bawaan. Disusun dengan bantuan AI, jadi di produksi masuk antrean tinjau, bukan langsung terbit.
 * Aman dijalankan ulang: soal yang sudah ada dilewati.
 */
class QuestionSeeder extends Seeder
{
    public function run(): void
    {
        $status = app()->isProduction() ? QuestionStatus::InReview : QuestionStatus::Published;

        $folders = [2026 => 'data'] + array_map(fn ($year) => "data/$year", array_combine($years = array_keys(PastYearPackageSeeder::DECREES), $years));

        foreach (Subcategory::with('category')->get() as $subcategory) {
            foreach ($folders as $year => $folder) {
                $file = database_path("seeders/$folder/".strtolower($subcategory->category->code)."/$subcategory->code.php");
                if (! is_file($file)) {
                    continue;
                }

                foreach (require $file as $row) {
                    DB::transaction(fn () => $this->store($subcategory, $year, $status, ...$row));
                }
            }
        }
    }

    private function store(Subcategory $subcategory, int $year, QuestionStatus $status, string $difficulty, string $content, array $options, string $explanation, ?string $figure = null): void
    {
        $weighted = $subcategory->category->scoring_method === ScoringMethod::Weighted;
        $rows = [];
        foreach ($options as $i => $option) {
            $rows[] = [
                'content' => $figure ? null : $option,
                'image_path' => $figure ? $this->saveFigure($option) : null,
                'weight' => $weighted ? count($options) - $i : ($i === 0 ? 1 : 0),
            ];
        }
        $image = $figure ? $this->saveFigure($figure) : null;
        $hash = Question::hashOf($content, $image, $rows);

        if (Question::where('content_hash', $hash)->exists()) {
            return;
        }

        $question = Question::create([
            'subcategory_id' => $subcategory->id, 'pattern_year' => $year, 'difficulty' => $difficulty, 'content' => $content, 'image_path' => $image,
            'explanation' => $explanation, 'status' => $status, 'origin' => 'ai', 'content_hash' => $hash,
            'source' => 'Tim Kisi, disusun dengan bantuan AI', 'license' => 'Milik platform',
            'published_at' => $status === QuestionStatus::Published ? now() : null,
        ]);

        // Berkas data menulis kunci di urutan pertama. Diacak dengan urutan tetap agar seeding bisa diulang.
        usort($rows, fn ($a, $b) => md5($hash.$a['content'].$a['image_path']) <=> md5($hash.$b['content'].$b['image_path']));
        $question->options()->createMany(array_map(fn ($row, $i) => $row + ['position' => $i + 1], $rows, array_keys($rows)));
    }

    private function saveFigure(string $svg): string
    {
        $path = 'questions/bawaan/'.sha1($svg).'.svg';
        Storage::disk('public')->put($path, $svg);

        return $path;
    }
}
