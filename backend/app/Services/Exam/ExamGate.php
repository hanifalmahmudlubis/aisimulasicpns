<?php

namespace App\Services\Exam;

use App\Enums\SessionStatus;
use App\Exceptions\ApiException;
use App\Models\ExamSession;
use App\Models\User;

/**
 * Menutup semua jalan melihat kunci selama ujian berlangsung: pembahasan lama, umpan balik latihan, dan AI.
 * Bank soal dipakai bersama, jadi kunci dari sesi lama bisa menjawab soal di sesi yang sedang berjalan.
 */
class ExamGate
{
    public function __construct(private FinishSession $finish) {}

    public function assertNoActiveExam(User $user): void
    {
        if ($this->finish->activeExamOf($user)) {
            throw new ApiException('exam_in_progress', 423, 'Selesaikan simulasi yang sedang berjalan terlebih dahulu.');
        }
    }

    public function assertFinished(ExamSession $session): void
    {
        if ($this->finish->ifExpired($session)->status !== SessionStatus::Finished) {
            throw new ApiException('session_not_finished', 403, 'Tersedia setelah tes selesai.');
        }
    }

    /** Soal yang belum dijawab di latihan lain tidak boleh dibahas dulu. */
    public function assertNotInActivePractice(User $user, int $questionId): void
    {
        $active = $user->examSessions()->active()
            ->whereHas('answers', fn ($query) => $query->where('question_id', $questionId)->whereNull('question_option_id'))
            ->exists();

        if ($active) {
            throw new ApiException('exam_in_progress', 423, 'Soal ini sedang Anda kerjakan di latihan lain. Selesaikan latihannya dulu.');
        }
    }
}
