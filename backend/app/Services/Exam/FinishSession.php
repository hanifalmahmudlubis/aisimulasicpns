<?php

namespace App\Services\Exam;

use App\Enums\FinishReason;
use App\Enums\ScoringMethod;
use App\Enums\SessionStatus;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Menutup sesi dan membekukan nilainya. Aman dipanggil berkali-kali dan bersamaan. */
class FinishSession
{
    public function handle(ExamSession $session, FinishReason $reason): ExamResult
    {
        return DB::transaction(function () use ($session, $reason) {
            $session = ExamSession::lockForUpdate()->findOrFail($session->id);

            if ($session->status === SessionStatus::Finished) {
                return $session->result()->firstOrFail();
            }

            // Kumpul manual yang tiba setelah batas waktu tetap dihitung sebagai waktu habis.
            if ($session->isExpired(config('cpns.grace_seconds'))) {
                $reason = FinishReason::Timeout;
            }
            $finishedAt = $reason === FinishReason::Timeout ? $session->ends_at : now();

            $session->update(['status' => SessionStatus::Finished, 'finish_reason' => $reason, 'finished_at' => $finishedAt]);

            return $this->grade($session);
        });
    }

    /** Dipanggil saat sesi dibuka, agar hasil tidak bergantung pada scheduler. */
    public function ifExpired(ExamSession $session): ExamSession
    {
        if ($session->isExpired(config('cpns.grace_seconds'))) {
            $this->handle($session, FinishReason::Timeout);
            $session->refresh();
        }

        return $session;
    }

    public function activeExamOf(User $user): ?ExamSession
    {
        $session = $user->examSessions()->active()->exams()->first();

        return $session && $this->ifExpired($session)->status !== SessionStatus::Finished ? $session : null;
    }

    private function grade(ExamSession $session): ExamResult
    {
        $answers = $session->answers()
            ->with(['selectedOption:id,weight', 'question:id,subcategory_id', 'question.subcategory:id,category_id'])->get();
        $grade = $session->config['passing_grade'];
        $scores = [];
        $sections = [];

        foreach ($session->config['sections'] as $section) {
            $method = ScoringMethod::from($section['scoring_method']);
            $rows = $answers->filter(fn ($answer) => $answer->question->subcategory->category_id === $section['category_id']);
            $total = 0;

            foreach ($rows as $answer) {
                $weight = $answer->selectedOption?->weight;
                $score = match (true) {
                    $weight === null => $section['blank_score'],
                    $method === ScoringMethod::Weighted => $weight,
                    $weight > 0 => $section['correct_score'],
                    default => $section['wrong_score'],
                };
                $total += $score;
                $scores[$score][] = $answer->id;
            }

            $outcomes = $rows->countBy(fn ($answer) => $answer->outcome($method));
            $minimum = $grade['items'][$section['category_id']] ?? null;
            $sections[] = [
                'category_id' => $section['category_id'],
                'score' => $total,
                'max_score' => $rows->count() * ($method === ScoringMethod::Weighted ? config('cpns.max_option_weight') : $section['correct_score']),
                'min_score' => $minimum,
                'passed' => $minimum === null ? null : $total >= $minimum,
                'correct_count' => $outcomes['correct'] ?? 0,
                'wrong_count' => ($outcomes['wrong'] ?? 0) + ($outcomes['partial'] ?? 0),
                'blank_count' => $outcomes['blank'] ?? 0,
            ];
        }

        foreach ($scores as $score => $ids) {
            $session->answers()->whereIn('id', $ids)->reorder()->update(['score' => $score]);
        }

        $sections = collect($sections);
        $totalScore = $sections->sum('score');

        $result = $session->result()->create([
            'user_id' => $session->user_id,
            'exam_package_id' => $session->exam_package_id,
            'mode' => $session->mode,
            'total_score' => $totalScore,
            'max_score' => $sections->sum('max_score'),
            'passed' => $grade ? $totalScore >= ($grade['min_total'] ?? 0) && ! $sections->contains('passed', false) : null,
            'correct_count' => $sections->sum('correct_count'),
            'wrong_count' => $sections->sum('wrong_count'),
            'blank_count' => $sections->sum('blank_count'),
            'duration_seconds' => $this->durationOf($session, $answers),
            'finished_at' => $session->finished_at,
        ]);
        $result->sections()->createMany($sections->all());

        return $result;
    }

    /** Waktu pengerjaan bersih, tanpa jeda. */
    private function durationOf(ExamSession $session, Collection $answers): int
    {
        if ($session->ends_at === null) {
            return $answers->sum('seconds_spent');
        }

        $stoppedAt = $session->paused_at ?? $session->finished_at;

        return $session->config['duration_seconds'] - max(0, (int) $stoppedAt->diffInSeconds($session->ends_at));
    }
}
