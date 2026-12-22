<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\ExamPackage;
use App\Models\ExamType;
use App\Models\PassingGrade;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Konfigurasi awal menurut KepmenPANRB 674/2026, Lampiran I huruf F dan Lampiran II.
 * Hanya mengisi database kosong; perubahan admin tidak pernah ditimpa.
 */
class CatalogSeeder extends Seeder
{
    /** Tiap submateri: kode, nama, kelompok, cakupan, jumlah soal. */
    public const CATEGORIES = [
        'TWK' => ['name' => 'Tes Wawasan Kebangsaan', 'method' => 'binary', 'target' => 0.65, 'subcategories' => [
            ['nasionalisme', 'Nasionalisme', null, 'Cinta tanah air, kesadaran berbangsa, penghargaan terhadap keberagaman, dan komitmen menjaga persatuan.', 6],
            ['integritas', 'Integritas', null, 'Keselarasan pikiran, perkataan, dan tindakan berdasarkan kejujuran, tanggung jawab, dan keteguhan moral.', 6],
            ['bela-negara', 'Bela Negara', null, 'Kesetiaan pada Pancasila, kerelaan berkorban, dan kemampuan awal bela negara sesuai peran.', 6],
            ['empat-konsensus', 'Empat Konsensus Kebangsaan', null, 'Pancasila, UUD NRI 1945, NKRI, dan Bhinneka Tunggal Ika.', 6],
            ['bahasa-indonesia', 'Bahasa Indonesia', null, 'Pengetahuan kebahasaan dan kemampuan berbahasa untuk memahami dan mengevaluasi informasi.', 6],
        ]],
        'TIU' => ['name' => 'Tes Intelegensia Umum', 'method' => 'binary', 'target' => 0.65, 'subcategories' => [
            ['silogisme', 'Silogisme', 'Verbal', 'Bernalar deduktif dari premis untuk menarik satu kesimpulan yang pasti benar.', 4],
            ['penalaran-induktif', 'Penalaran Induktif', 'Verbal', 'Menemukan pola dari informasi terpisah untuk merumuskan perkiraan yang paling berpeluang benar.', 4],
            ['analitis', 'Analitis', 'Verbal', 'Mengurai informasi kompleks dan menyusun kombinasi yang sah menurut syarat dan batasan.', 4],
            ['berhitung', 'Berhitung', 'Numerik', 'Hitungan sederhana.', 4],
            ['deret-angka', 'Deret Angka', 'Numerik', 'Melihat pola hubungan angka.', 4],
            ['perbandingan-kuantitatif', 'Perbandingan Kuantitatif', 'Numerik', 'Menarik kesimpulan dari dua atau tiga data kuantitatif.', 3],
            ['soal-cerita', 'Soal Cerita', 'Numerik', 'Analisis kuantitatif dari informasi yang diberikan.', 4],
            ['serial-gambar', 'Serial Gambar', 'Figural', 'Melihat pola hubungan dalam bentuk gambar.', 3],
            ['analogi-gambar', 'Analogi Gambar', 'Figural', 'Menerapkan hubungan dua gambar pada situasi lain.', 2],
            ['penalaran-matriks', 'Penalaran Matriks', 'Figural', 'Memahami pola dari berbagai perspektif untuk mengisi sel yang kosong.', 3],
        ]],
        'TKP' => ['name' => 'Tes Karakteristik Pribadi', 'method' => 'weighted', 'target' => 0.80, 'subcategories' => [
            ['pelayanan-publik', 'Pelayanan Publik', null, 'Ramah, cekatan, tanpa pamrih, dan terus memperbaiki kualitas pelayanan.', 8],
            ['jejaring-kerja', 'Jejaring Kerja', null, 'Membangun kolaborasi internal dan eksternal untuk mencapai tujuan organisasi.', 8],
            ['sosial-budaya', 'Sosial Budaya', null, 'Membangun hubungan positif dengan menghargai keragaman latar belakang.', 7],
            ['adaptasi-tik', 'Adaptasi TIK', null, 'Menyesuaikan diri dengan perkembangan teknologi dan memanfaatkannya secara bijak dan etis.', 7],
            ['profesionalisme', 'Profesionalisme', null, 'Keahlian, akuntabilitas, integritas, dan komitmen dalam bekerja.', 8],
            ['anti-radikalisme', 'Anti Radikalisme', null, 'Menolak kekerasan dan pemaksaan kehendak, serta menerima perbedaan.', 7],
        ]],
    ];

    private const PASSING_GRADES = [
        ['Kebutuhan umum', 'Ambang minimal pada setiap subtes.', null, ['TWK' => 65, 'TIU' => 80, 'TKP' => 166], true],
        ['Cumlaude dan diaspora', 'Nilai kumulatif dan nilai TIU minimal.', 311, ['TIU' => 85], false],
        ['Disabilitas dan putra/putri Papua', 'Nilai kumulatif dan nilai TIU minimal.', 286, ['TIU' => 60], false],
    ];

    public function run(): void
    {
        if (ExamType::exists()) {
            return;
        }

        DB::transaction(function () {
            $skd = ExamType::create(['code' => 'SKD', 'name' => 'Seleksi Kompetensi Dasar']);
            ExamType::create(['code' => 'SKB', 'name' => 'Seleksi Kompetensi Bidang', 'is_active' => false]);

            $package = ExamPackage::create([
                'exam_type_id' => $skd->id,
                'name' => 'Simulasi SKD CPNS 2026',
                'slug' => 'simulasi-skd-2026',
                'pattern_year' => 2026,
                'description' => 'Format lengkap 110 soal dalam 100 menit sesuai KepmenPANRB 674/2026. Soal dipilih acak dari bank soal setiap kali dimulai.',
                'duration_minutes' => 100,
                'extended_duration_minutes' => 130,
                // Bank soal bawaan harus ditinjau dulu di produksi, lihat QuestionSeeder.
                'is_published' => ! app()->isProduction(),
            ]);

            $ids = [];
            $position = 0;
            foreach (self::CATEGORIES as $code => $data) {
                $category = Category::create([
                    'exam_type_id' => $skd->id, 'code' => $code, 'name' => $data['name'],
                    'scoring_method' => $data['method'], 'mastery_target' => $data['target'], 'position' => ++$position,
                ]);
                $ids[$code] = $category->id;
                $section = $package->sections()->create(['category_id' => $category->id, 'position' => $position]);

                foreach ($data['subcategories'] as $i => [$subCode, $name, $group, $description, $count]) {
                    $subcategory = $category->subcategories()->create([
                        'code' => $subCode, 'name' => $name, 'group_name' => $group, 'description' => $description,
                        'requires_image' => $group === 'Figural', 'position' => $i + 1,
                    ]);
                    $section->rules()->create(['subcategory_id' => $subcategory->id, 'question_count' => $count]);
                }
            }

            foreach (self::PASSING_GRADES as [$name, $description, $total, $minimums, $default]) {
                $grade = PassingGrade::create(['exam_type_id' => $skd->id, 'name' => $name, 'description' => $description, 'min_total' => $total, 'is_default' => $default]);
                foreach ($minimums as $code => $score) {
                    $grade->items()->create(['category_id' => $ids[$code], 'min_score' => $score]);
                }
            }
        });
    }
}
