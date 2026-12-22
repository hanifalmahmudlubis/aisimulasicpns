<?php

namespace App\Services\Ai;

use Carbon\CarbonImmutable;

/** Menyusun tanggal, menit, dan submateri tanpa AI, sehingga jadwal tidak mungkin keluar dari rentang atau melebihi waktu luang. */
class StudySchedule
{
    /** Kelemahan berubah setelah berlatih, jadi rencana dibuat untuk 4 minggu lalu disusun ulang. */
    private const HORIZON_DAYS = 28;

    private const BLOCK_MINUTES = 30;

    private const MAX_BLOCKS = 4;

    private const REVIEW_DAYS = 2;

    private const REVIEW_MAX_MINUTES = 60;

    /**
     * @param  list<array{subcategory_id: int, mastery: ?float, target: float}>  $topics
     * @param  list<int>  $studyDays  hari ISO, 1 = Senin
     * @return list<array{date: string, kind: string, subcategory_id: ?int, minutes: int}>
     */
    public function build(array $topics, CarbonImmutable $today, CarbonImmutable $examDate, int $dailyMinutes, array $studyDays, int $tryoutMinutes): array
    {
        $dates = [];
        for ($i = 0; $i < self::HORIZON_DAYS; $i++) {
            $date = $today->startOfDay()->addDays($i);
            if ($date->lt($examDate->startOfDay()) && in_array($date->dayOfWeekIso, $studyDays, true)) {
                $dates[] = $date;
            }
        }

        // Yang belum pernah dikerjakan dianggap setengah dikuasai, ditambah sedikit agar segera terukur.
        $priority = [];
        foreach ($topics as $topic) {
            $priority[$topic['subcategory_id']] = max(0.05, $topic['target'] - ($topic['mastery'] ?? 0.4));
        }

        $items = [];
        $times = array_fill_keys(array_keys($priority), 0);
        $lastTryout = null;

        foreach ($dates as $date) {
            $day = $date->toDateString();

            if ($date->diffInDays($examDate->startOfDay()) <= self::REVIEW_DAYS) {
                $items[] = ['date' => $day, 'kind' => 'review', 'subcategory_id' => null, 'minutes' => min($dailyMinutes, self::REVIEW_MAX_MINUTES)];

                continue;
            }

            // Simulasi penuh seminggu sekali, hanya bila muat dalam waktu luang sehari.
            if ($dailyMinutes >= $tryoutMinutes && ($lastTryout === null ? $items !== [] : $lastTryout->diffInDays($date) >= 7)) {
                $items[] = ['date' => $day, 'kind' => 'tryout', 'subcategory_id' => null, 'minutes' => $tryoutMinutes];
                $lastTryout = $date;

                continue;
            }

            $blocks = max(1, min(self::MAX_BLOCKS, intdiv($dailyMinutes, self::BLOCK_MINUTES), count($priority)));
            $today = [];
            for ($i = 0; $i < $blocks; $i++) {
                $pick = $this->next($priority, $times, $today);
                $today[] = $pick;
                $times[$pick]++;
                $items[] = ['date' => $day, 'kind' => 'practice', 'subcategory_id' => $pick, 'minutes' => intdiv($dailyMinutes, $blocks)];
            }
        }

        return $items;
    }

    /** Submateri dengan kebutuhan terbesar dibagi berapa kali sudah dijadwalkan. */
    private function next(array $priority, array $times, array $exclude): int
    {
        $best = null;
        foreach ($priority as $id => $need) {
            if (! in_array($id, $exclude, true) && ($best === null || $need / ($times[$id] + 1) > $priority[$best] / ($times[$best] + 1))) {
                $best = $id;
            }
        }

        return $best;
    }
}
