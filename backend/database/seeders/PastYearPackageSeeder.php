<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ExamPackage;
use App\Models\ExamType;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Paket latihan menurut kisi-kisi tahun sebelumnya. Diktum KEDUA sampai KESEPULUH ketiga keputusan ini
 * menetapkan 110 soal, 100 menit, dan bobot yang sama dengan 2026. Materi TWK dan TKP juga sama; materi TIU berbeda.
 * Tahun 2022 dan 2025 tidak ada: pemerintah tidak membuka SKD CPNS umum.
 */
class PastYearPackageSeeder extends Seeder
{
    public const DECREES = [2024 => '321/2024', 2023 => '651/2023', 2021 => '1023/2021'];

    /** Jumlah per submateri adalah pilihan kami; keputusan menteri hanya menetapkan 35 soal TIU. */
    private const TIU = [
        'analogi-kata' => 4, 'silogisme' => 4, 'analitis' => 4, 'berhitung' => 4, 'deret-angka' => 4, 'perbandingan-kuantitatif' => 3,
        'soal-cerita' => 4, 'analogi-gambar' => 3, 'ketidaksamaan-gambar' => 3, 'serial-gambar' => 2,
    ];

    /** Diujikan sampai 2024, lalu diganti Penalaran Induktif dan Penalaran Matriks. */
    private const RETIRED = [
        ['analogi-kata', 'Analogi Kata', 'Verbal', 'Menemukan hubungan dua kata, lalu menerapkannya pada pasangan kata lain.', 11],
        ['ketidaksamaan-gambar', 'Ketidaksamaan Gambar', 'Figural', 'Menemukan satu gambar yang tidak mengikuti aturan gambar lainnya.', 12],
    ];

    public function run(): void
    {
        $skd = ExamType::firstWhere('code', 'SKD');
        // Paket yang pernah dihapus admin tidak dihidupkan lagi.
        $missing = array_filter(self::DECREES, fn ($year) => ! ExamPackage::withTrashed()->where('slug', "simulasi-skd-$year")->exists(), ARRAY_FILTER_USE_KEY);
        if (! $skd || ! $missing) {
            return;
        }

        DB::transaction(function () use ($skd, $missing) {
            $categories = Category::where('exam_type_id', $skd->id)->get()->keyBy('code');
            foreach ($categories->has('TIU') ? self::RETIRED : [] as [$code, $name, $group, $description, $position]) {
                $categories['TIU']->subcategories()->firstOrCreate(['code' => $code], [
                    'name' => $name, 'group_name' => $group, 'description' => $description, 'position' => $position,
                    'requires_image' => $group === 'Figural', 'is_current' => false,
                ]);
            }

            foreach ($missing as $year => $decree) {
                $package = ExamPackage::create([
                    'exam_type_id' => $skd->id, 'pattern_year' => $year,
                    'name' => "Simulasi SKD Pola $year", 'slug' => "simulasi-skd-$year",
                    'description' => "110 soal baru yang mengikuti kisi-kisi KepmenPANRB $decree. Bukan soal asli ujian tahun itu.",
                    'duration_minutes' => 100, 'extended_duration_minutes' => 130,
                    'is_published' => ! app()->isProduction(),
                ]);

                $position = 0;
                foreach (CatalogSeeder::CATEGORIES as $code => $data) {
                    $counts = $code === 'TIU' ? self::TIU : array_column($data['subcategories'], 4, 0);
                    $rules = $categories->get($code)?->subcategories()->whereIn('code', array_keys($counts))->get()
                        ->map(fn ($row) => ['subcategory_id' => $row->id, 'question_count' => $counts[$row->code]]);
                    if ($rules?->isNotEmpty()) {
                        $package->sections()->create(['category_id' => $categories[$code]->id, 'position' => ++$position])->rules()->createMany($rules);
                    }
                }
            }
        });
    }
}
