<?php

namespace App\Services\Exam;

use App\Enums\ExamMode;
use App\Enums\SessionStatus;
use App\Exceptions\ApiException;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveAnswer
{
    public function __construct(private FinishSession $finish, private ExamGate $gate) {}

    /** @param  array{option_id: ?int, is_flagged: bool, revision: int, seconds_spent: int}  $data */
    public function handle(ExamSession $session, int $position, array $data): ExamAnswer
    {
        $practice = $session->mode === ExamMode::Practice;
        if ($practice) {
            $this->gate->assertNoActiveExam($session->user); // Latihan langsung menampilkan kunci.
        }
        $this->finish->ifExpired($session);

        return DB::transaction(function () use ($session, $position, $data, $practice) {
            $session = ExamSession::lockForUpdate()->findOrFail($session->id);

            if ($session->status === SessionStatus::Finished || $session->isExpired(config('cpns.grace_seconds'))) {
                throw new ApiException('session_finished', 409, 'Sesi sudah selesai. Jawaban tidak lagi diterima.');
            }
            if ($session->status === SessionStatus::Paused) {
                throw new ApiException('session_paused', 409, 'Sesi sedang dijeda.');
            }

            $answer = $session->answers()->where('position', $position)->firstOrFail();

            // Kiriman lama yang terlambat, atau pengulangan kiriman yang sudah tersimpan.
            if ($data['revision'] <= $answer->revision) {
                return $answer;
            }
            if ($practice && $answer->question_option_id !== null && $data['option_id'] !== $answer->question_option_id) {
                throw new ApiException('answer_locked', 409, 'Jawaban terkunci karena pembahasannya sudah ditampilkan.');
            }
            if ($data['option_id'] !== null && ! in_array($data['option_id'], $answer->option_order, true)) {
                throw ValidationException::withMessages(['option_id' => 'Opsi bukan milik soal ini.']);
            }

            $answer->update([
                'question_option_id' => $data['option_id'],
                'is_flagged' => $data['is_flagged'],
                'revision' => $data['revision'],
                'seconds_spent' => $answer->seconds_spent + $data['seconds_spent'],
                'answered_at' => $data['option_id'] === null ? null : now(),
            ]);

            return $answer;
        });
    }
}
