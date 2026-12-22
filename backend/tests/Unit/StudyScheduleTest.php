<?php

namespace Tests\Unit;

use App\Services\Ai\StudySchedule;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class StudyScheduleTest extends TestCase
{
    private const TOPICS = [
        ['subcategory_id' => 1, 'mastery' => 0.30, 'target' => 0.65],
        ['subcategory_id' => 2, 'mastery' => 0.80, 'target' => 0.65],
        ['subcategory_id' => 3, 'mastery' => null, 'target' => 0.65],
        ['subcategory_id' => 4, 'mastery' => 0.60, 'target' => 0.80],
    ];

    private function build(string $exam, int $minutes = 60, array $days = [1, 2, 3, 4, 5, 6, 7]): array
    {
        return (new StudySchedule)->build(self::TOPICS, CarbonImmutable::parse('2026-12-21'), CarbonImmutable::parse($exam), $minutes, $days, 100);
    }

    public function test_tidak_keluar_rentang_hari_dan_waktu_luang(): void
    {
        foreach ([15, 45, 60, 100, 240, 300] as $minutes) {
            $items = $this->build('2027-02-15', $minutes, [1, 3, 6]);
            foreach (collect($items)->groupBy('date') as $date => $day) {
                $this->assertContains(CarbonImmutable::parse($date)->dayOfWeekIso, [1, 3, 6]);
                $this->assertTrue($date >= '2026-12-21' && $date <= '2027-01-17', $date);
                $this->assertLessThanOrEqual($minutes, $day->sum('minutes'));
                $this->assertSame($day->pluck('subcategory_id')->all(), $day->pluck('subcategory_id')->unique()->values()->all());
            }
        }
    }

    public function test_submateri_terlemah_paling_sering_dijadwalkan(): void
    {
        $counts = collect($this->build('2027-02-15', 60))->where('kind', 'practice')->countBy('subcategory_id');

        $this->assertSame([1, 3, 4, 2], $counts->sortDesc()->keys()->all());
        $this->assertSame(1, $this->build('2027-02-15')[0]['subcategory_id']);
    }

    public function test_simulasi_mingguan_hanya_bila_waktunya_cukup(): void
    {
        $this->assertCount(0, collect($this->build('2027-02-15', 90))->where('kind', 'tryout'));
        $this->assertCount(4, collect($this->build('2027-02-15', 100))->where('kind', 'tryout'));
    }

    public function test_dua_hari_terakhir_hanya_tinjauan_ringan(): void
    {
        $items = $this->build('2026-12-25', 180);

        $this->assertSame(['2026-12-23' => 'review', '2026-12-24' => 'review'], collect($items)->where('kind', 'review')->pluck('kind', 'date')->all());
        $this->assertSame(60, collect($items)->firstWhere('kind', 'review')['minutes']);
    }

    public function test_ujian_besok_dan_hari_belajar_tak_tersedia(): void
    {
        $this->assertSame([['date' => '2026-12-21', 'kind' => 'review', 'subcategory_id' => null, 'minutes' => 60]], $this->build('2026-12-22'));
        $this->assertSame([], $this->build('2026-12-22', 60, [5]));
    }
}
