<?php

namespace App\Services\Exam;

use App\Enums\ExamMode;
use App\Enums\SessionStatus;
use App\Exceptions\ApiException;
use App\Models\ExamSession;
use Illuminate\Support\Facades\DB;

class PauseSession
{
    public function __construct(private FinishSession $finish) {}

    public function pause(ExamSession $session): ExamSession
    {
        return $this->change($session, SessionStatus::InProgress, fn (ExamSession $locked) => [
            'status' => SessionStatus::Paused,
            // Kolomnya tanpa pecahan detik. Dibulatkan ke atas agar jeda singkat berulang tidak menambah waktu.
            'paused_at' => now()->ceilSecond(),
        ]);
    }

    /** Batas waktu digeser selama jeda. */
    public function resume(ExamSession $session): ExamSession
    {
        return $this->change($session, SessionStatus::Paused, fn (ExamSession $locked) => [
            'status' => SessionStatus::InProgress,
            'ends_at' => $locked->ends_at->addSeconds((int) $locked->paused_at->diffInSeconds(now())),
            'paused_at' => null,
        ]);
    }

    private function change(ExamSession $session, SessionStatus $from, callable $attributes): ExamSession
    {
        if ($session->mode !== ExamMode::Tryout) {
            throw new ApiException('invalid_transition', 409, 'Mode ini tidak bisa dijeda.');
        }
        $this->finish->ifExpired($session);

        return DB::transaction(function () use ($session, $from, $attributes) {
            $locked = ExamSession::lockForUpdate()->findOrFail($session->id);

            if ($locked->status === SessionStatus::Finished) {
                throw new ApiException('session_finished', 409, 'Sesi sudah selesai.');
            }
            // Menekan tombol yang sama dua kali tidak mengubah apa pun.
            if ($locked->status === $from) {
                $locked->update($attributes($locked));
            }

            return $locked;
        });
    }
}
