<?php

namespace App\Services\Analytics;

/** Heuristik kesiapan 0-100. Belum divalidasi terhadap kelulusan nyata, jadi selalu ditampilkan sebagai estimasi. */
class Readiness
{
    public const MIN_EXAMS = 2;

    private const LABELS = ['accuracy' => 'Akurasi terhadap ambang batas', 'mastery' => 'Penguasaan materi', 'trend' => 'Tren nilai', 'consistency' => 'Konsistensi', 'speed' => 'Penyelesaian soal'];

    /** Dianggap aman bila nilai 15% di atas ambang batas. */
    private const SAFETY_MARGIN = 1.15;

    /**
     * @param  list<array{total: int, max: int, min_total: ?int, passed: ?bool, answered: int, questions: int, sections: list<array{score: int, min: ?int}>}>  $exams  terbaru lebih dulu
     * @param  float  $masteredShare  bagian submateri yang sudah mencapai target, 0-1
     * @param  array<string, int>  $weights
     */
    public function score(array $exams, float $masteredShare, array $weights, int $cap): array
    {
        $needed = max(0, self::MIN_EXAMS - count($exams));
        if ($needed) {
            return ['score' => null, 'is_capped' => false, 'exams_needed' => $needed, 'components' => []];
        }

        $latest = array_slice($exams, 0, 3);
        $ratios = array_map(fn ($exam) => $exam['total'] / max(1, $exam['max']), array_reverse(array_slice($exams, 0, 5)));
        $scores = [
            'accuracy' => 100 * $this->average(array_map($this->accuracy(...), $latest)),
            'mastery' => 100 * $masteredShare,
            'trend' => 50 + 1000 * $this->slope($ratios),
            'consistency' => 100 - 400 * $this->variation($ratios),
            'speed' => 100 * $this->average(array_map(fn ($exam) => $exam['answered'] / max(1, $exam['questions']), $latest)),
        ];

        $components = [];
        $total = 0;
        foreach (self::LABELS as $key => $label) {
            $value = (int) round(max(0, min(100, $scores[$key])));
            $components[] = ['key' => $key, 'label' => $label, 'score' => $value, 'weight' => $weights[$key]];
            $total += $value * $weights[$key];
        }
        $score = (int) round($total / max(1, array_sum($weights)));
        $capped = $exams[0]['passed'] === false && $score > $cap;

        return ['score' => $capped ? $cap : $score, 'is_capped' => $capped, 'exams_needed' => 0, 'components' => $components];
    }

    private function accuracy(array $exam): float
    {
        $ratios = [];
        foreach ([...$exam['sections'], ['score' => $exam['total'], 'min' => $exam['min_total']]] as $part) {
            if ($part['min']) {
                $ratios[] = min(1, $part['score'] / ($part['min'] * self::SAFETY_MARGIN));
            }
        }

        return $ratios ? $this->average($ratios) : $exam['total'] / max(1, $exam['max']);
    }

    private function average(array $values): float
    {
        return array_sum($values) / max(1, count($values));
    }

    /** Kemiringan garis tren per simulasi. */
    private function slope(array $values): float
    {
        $middle = (count($values) - 1) / 2;
        $mean = $this->average($values);
        $top = $bottom = 0;
        foreach ($values as $x => $y) {
            $top += ($x - $middle) * ($y - $mean);
            $bottom += ($x - $middle) ** 2;
        }

        return $bottom ? $top / $bottom : 0;
    }

    private function variation(array $values): float
    {
        $mean = $this->average($values);
        if ($mean <= 0) {
            return 1;
        }

        return sqrt($this->average(array_map(fn ($value) => ($value - $mean) ** 2, $values))) / $mean;
    }
}
