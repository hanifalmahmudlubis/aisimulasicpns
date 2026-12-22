<?php

namespace App\Services\Ai;

use App\Models\ExamResult;
use App\Services\Analytics\Mastery;

/** Penjelasan singkat atas hasil. Angkanya dihitung sistem; AI hanya menjelaskan artinya. */
class ResultInsight
{
    private const SYSTEM = <<<'TXT'
        Anda pembimbing belajar SKD CPNS. Dari data hasil peserta, tulis analisis dalam bahasa Indonesia, 120 sampai 180 kata.

        Susunan: satu paragraf tentang posisi peserta terhadap ambang batas, lalu daftar berisi dua atau tiga prioritas belajar beserta alasannya dari data, lalu satu langkah yang bisa dikerjakan hari ini.
        Langkah hari ini berupa latihan soal atau membaca pembahasan di aplikasi ini.
        Pakai hanya angka yang diberikan. Target penguasaan bukan ambang batas nilai, jadi jangan disamakan. Jangan menyebut nomor undang-undang, pasal, buku, atau situs. Jangan menjanjikan kelulusan atau meramalkan hasil seleksi. Jangan menyalahkan peserta.
        Markdown sederhana tanpa judul, tabel, atau HTML.
        TXT;

    public function __construct(private AiClient $ai, private AiQuota $quota, private Mastery $mastery) {}

    public function for(ExamResult $result): ExamResult
    {
        if ($result->insight === null) {
            $this->ai->assertEnabled();
            $facts = [['role' => 'user', 'content' => $this->facts($result)]];
            $reply = $this->quota->wait($result->user, 'insight', fn () => $this->ai->reply(self::SYSTEM, $facts));
            $result->update(['insight' => $reply->text, 'insight_at' => now()]);
        }

        return $result;
    }

    private function facts(ExamResult $result): string
    {
        $config = $result->session->config;
        $names = array_column($config['sections'], 'name', 'category_id');
        $lines = [
            "Mode: {$result->mode->value}. Nilai total $result->total_score dari $result->max_score.",
            // Nama jalur tidak dikirim: "Penyandang disabilitas" atau "Papua" adalah data pribadi sensitif.
            isset($config['passing_grade']['min_total']) ? "Total minimal {$config['passing_grade']['min_total']}." : 'Tanpa total minimal.',
            'Memenuhi ambang batas: '.match ($result->passed) {
                true => 'ya', false => 'belum', null => 'tidak berlaku'
            }.'.',
            'Durasi '.round($result->duration_seconds / 60)." menit. Kosong: $result->blank_count soal.",
        ];
        foreach ($result->sections as $section) {
            $lines[] = "- {$names[$section->category_id]}: $section->score dari $section->max_score".($section->min_score ? ", ambang $section->min_score" : '').", kosong $section->blank_count";
        }
        $lines[] = 'Penguasaan materi (gabungan semua tes, 0-1, dibanding target):';
        foreach ($this->mastery->of($result->user)->whereNotNull('mastery') as $row) {
            $lines[] = "- {$row['category_code']} {$row['name']}: {$row['mastery']} dari target {$row['target']} ({$row['answered']} soal)".($row['is_weak'] ? ' LEMAH' : '');
        }

        return implode("\n", $lines);
    }
}
