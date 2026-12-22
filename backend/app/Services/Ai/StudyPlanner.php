<?php

namespace App\Services\Ai;

use App\Exceptions\ApiException;
use App\Models\ExamPackage;
use App\Models\Setting;
use App\Models\StudyPlan;
use App\Models\User;
use App\Services\Analytics\Mastery;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Jadwal disusun algoritme; AI mengisi ringkasan dan fokus belajar. Tanpa AI, rencana tetap jadi. */
class StudyPlanner
{
    private const SYSTEM = <<<'TXT'
        Anda pembimbing belajar SKD CPNS. Jadwal peserta sudah disusun sistem. Tugas Anda mengisi dua hal dalam bahasa Indonesia:
        1. `summary`: 2 sampai 3 kalimat yang menjelaskan strategi rencana ini berdasarkan data penguasaan. Pakai hanya angka yang diberikan, jangan menjanjikan kelulusan.
        2. `topics`: untuk setiap submateri yang diberikan, 2 atau 3 fokus belajar yang makin menantang. Tiap fokus satu kalimat perintah, paling banyak 18 kata, konkret dan bisa dikerjakan dalam satu sesi.
        Jangan menyebut tanggal, buku, situs, atau nomor undang-undang.
        TXT;

    private const SCHEMA = [
        'type' => 'object', 'additionalProperties' => false, 'required' => ['summary', 'topics'],
        'properties' => [
            'summary' => ['type' => 'string'],
            'topics' => ['type' => 'array', 'items' => [
                'type' => 'object', 'additionalProperties' => false, 'required' => ['subcategory_id', 'focuses'],
                'properties' => ['subcategory_id' => ['type' => 'integer'], 'focuses' => ['type' => 'array', 'items' => ['type' => 'string']]],
            ]],
        ],
    ];

    public function __construct(private AiClient $ai, private Mastery $mastery, private StudySchedule $schedule) {}

    /** @param  list<int>  $studyDays */
    public function create(User $user, CarbonImmutable $examDate, int $dailyMinutes, array $studyDays): StudyPlan
    {
        $mastery = $this->mastery->of($user)->keyBy('subcategory_id');
        $tryoutMinutes = ExamPackage::where('is_published', true)->min('duration_minutes') ?? PHP_INT_MAX;
        $items = $this->schedule->build($mastery->values()->all(), CarbonImmutable::today(), $examDate, $dailyMinutes, $studyDays, $tryoutMinutes);

        if ($items === []) {
            throw ValidationException::withMessages(['study_days' => 'Tidak ada hari belajar sebelum tanggal ujian. Tambahkan hari belajar.']);
        }

        $text = $this->write($user, $mastery, $items, $dailyMinutes, $tryoutMinutes);

        return DB::transaction(function () use ($user, $examDate, $dailyMinutes, $studyDays, $items, $mastery, $text) {
            User::lockForUpdate()->findOrFail($user->id); // Dua permintaan bersamaan tetap menyisakan satu rencana aktif.
            $user->studyPlans()->where('is_active', true)->update(['is_active' => false]);
            $plan = $user->studyPlans()->create([
                'exam_date' => $examDate, 'daily_minutes' => $dailyMinutes, 'study_days' => $studyDays,
                'summary' => $text['summary'], 'source' => $text['source'], 'is_active' => true,
            ]);

            $seen = [];
            $plan->items()->createMany(array_map(function ($item) use ($mastery, $text, &$seen) {
                $id = $item['subcategory_id'];
                $turn = $seen[$id] = ($seen[$id] ?? -1) + 1;
                $focuses = $text['focuses'][$id] ?? [];

                return $item + ['focus' => $focuses ? $focuses[$turn % count($focuses)] : $this->defaultFocus($item['kind'], $mastery[$id] ?? null)];
            }, $items));

            return $plan;
        });
    }

    /** @return array{summary: string, source: string, focuses: array<int, list<string>>} */
    private function write(User $user, Collection $mastery, array $items, int $dailyMinutes, int $tryoutMinutes): array
    {
        $fallback = ['summary' => $this->defaultSummary($mastery, $dailyMinutes, $tryoutMinutes), 'source' => 'rule', 'focuses' => []];
        $aiPlansToday = $user->studyPlans()->where('source', 'ai')->where('created_at', '>=', today())->count();

        if (! $this->ai->isEnabled() || $aiPlansToday >= Setting::get('ai_daily_generations')) {
            return $fallback;
        }

        $ids = collect($items)->pluck('subcategory_id')->filter()->countBy();
        $lines = $ids->map(fn ($count, $id) => "- id $id: {$mastery[$id]['category_code']} {$mastery[$id]['name']}, penguasaan ".($mastery[$id]['mastery'] ?? 'belum ada data').", target {$mastery[$id]['target']}, $count sesi");

        try {
            $data = $this->ai->json(self::SYSTEM, "Waktu belajar $dailyMinutes menit per hari.\nSubmateri dalam jadwal:\n".$lines->implode("\n"), self::SCHEMA);
        } catch (ApiException) {
            return $fallback;
        }

        return [
            'summary' => trim($data['summary']) ?: $fallback['summary'],
            'source' => 'ai',
            'focuses' => collect($data['topics'])->whereIn('subcategory_id', $ids->keys())
                ->mapWithKeys(fn ($topic) => [$topic['subcategory_id'] => array_values(array_filter(array_map('trim', $topic['focuses'])))])->all(),
        ];
    }

    private function defaultSummary(Collection $mastery, int $dailyMinutes, int $tryoutMinutes): string
    {
        $weak = Mastery::weaknesses($mastery)->take(3)->pluck('name');

        return ($weak->isEmpty()
            ? 'Data kelemahan belum cukup, jadi rencana ini membagi waktu merata agar setiap submateri segera terukur.'
            : 'Rencana ini mendahulukan submateri terlemah Anda: '.$weak->join(', ', ', dan ').'.')
            .($dailyMinutes < $tryoutMinutes ? " Waktu harian Anda belum cukup untuk simulasi penuh; luangkan $tryoutMinutes menit di satu hari setiap minggu." : ' Satu simulasi penuh dijadwalkan setiap minggu.')
            .' Susun ulang rencana setelah beberapa latihan agar mengikuti perkembangan Anda.';
    }

    private function defaultFocus(string $kind, ?array $topic): string
    {
        return match (true) {
            $kind === 'tryout' => 'Kerjakan satu simulasi penuh tanpa jeda, lalu catat submateri yang paling banyak salah.',
            $kind === 'review' => 'Baca ulang pembahasan soal yang pernah salah. Hindari materi baru dan istirahat cukup.',
            ($topic['mastery'] ?? null) === null => "Kerjakan 10 soal {$topic['name']} untuk mengukur kemampuan awal, lalu pelajari pembahasannya.",
            $topic['is_weak'] => "Latih {$topic['name']} mulai dari soal mudah. Tulis alasan setiap jawaban yang salah.",
            default => "Jaga kemampuan {$topic['name']} dengan soal sedang dan sulit, batasi satu menit per soal.",
        };
    }
}
