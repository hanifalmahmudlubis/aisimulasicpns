<?php

namespace Tests\Unit;

use App\Services\Analytics\Readiness;
use PHPUnit\Framework\TestCase;

class ReadinessTest extends TestCase
{
    private const WEIGHTS = ['accuracy' => 30, 'mastery' => 30, 'trend' => 15, 'consistency' => 15, 'speed' => 10];

    private function exam(int $total, bool $passed = true, int $answered = 110): array
    {
        return ['total' => $total, 'max' => 550, 'min_total' => null, 'passed' => $passed, 'answered' => $answered, 'questions' => 110, 'sections' => [['score' => $total, 'min' => 311]]];
    }

    private function score(array $exams, float $mastered = 1): array
    {
        return (new Readiness)->score($exams, $mastered, self::WEIGHTS, 60);
    }

    public function test_butuh_dua_simulasi(): void
    {
        $this->assertSame([null, 2], [$this->score([])['score'], $this->score([])['exams_needed']]);
        $this->assertSame([null, 1], [$this->score([$this->exam(400)])['score'], $this->score([$this->exam(400)])['exams_needed']]);
    }

    public function test_peserta_stabil_dan_kuat_mendapat_nilai_tinggi(): void
    {
        $result = $this->score([$this->exam(400), $this->exam(400), $this->exam(400)]);

        // Akurasi, penguasaan, konsistensi, kecepatan 100; tren datar 50: 100 - 7,5 = 92,5.
        $this->assertSame(93, $result['score']);
        $this->assertSame([100, 100, 50, 100, 100], array_column($result['components'], 'score'));
    }

    public function test_dibatasi_bila_simulasi_terakhir_belum_memenuhi_ambang(): void
    {
        $result = $this->score([$this->exam(400, passed: false), $this->exam(400)]);
        $this->assertSame([60, true], [$result['score'], $result['is_capped']]);

        $this->assertFalse($this->score([$this->exam(400), $this->exam(400, passed: false)])['is_capped']);
    }

    public function test_tren_naik_dan_turun(): void
    {
        $trend = fn (array $exams) => $this->score($exams)['components'][2]['score'];

        // Naik 27,5 dari 550 (5%) tiap simulasi berarti nilai penuh.
        $this->assertSame(100, $trend([$this->exam(355), $this->exam(328), $this->exam(300)]));
        $this->assertSame(0, $trend([$this->exam(245), $this->exam(273), $this->exam(300)]));
    }

    public function test_nilai_nol_tidak_membuat_kesalahan(): void
    {
        $result = $this->score([$this->exam(0, false, 0), $this->exam(0, false, 0)], 0);

        $this->assertSame(8, $result['score']); // Hanya tren datar: 50 x 15%.
    }
}
