<?php

namespace App\Services\Questions;

use App\Enums\QuestionStatus;
use App\Exceptions\ApiException;
use App\Models\Question;
use App\Models\User;
use App\Notifications\Notice;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Perpindahan status soal: draft → in_review → published, dengan cabang rejected dan archived. */
class QuestionWorkflow
{
    public function submit(Question $question): Question
    {
        try {
            return $this->move($question, [QuestionStatus::Draft, QuestionStatus::Rejected], ['status' => QuestionStatus::InReview]);
        } catch (UniqueConstraintViolationException) {
            // Soal ditolak tidak ikut indeks unik, jadi kembarannya bisa sudah masuk lebih dulu.
            throw ValidationException::withMessages(['content' => 'Soal yang sama persis sudah ada di bank soal.']);
        }
    }

    /** @param  string  $version  Question::version() dari isi yang dibaca peninjau */
    public function review(Question $question, User $reviewer, bool $approve, ?string $note, string $version): Question
    {
        $question = $this->move($question, [QuestionStatus::InReview], [
            'status' => $approve ? QuestionStatus::Published : QuestionStatus::Rejected,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_note' => $note,
            // Soal privat yang disetujui menjadi milik bank bersama.
            ...$approve ? ['published_at' => now(), 'owner_id' => null] : [],
        ], $version);

        $excerpt = '"'.Str::limit($question->content, 80).'"';
        $url = $question->creator?->isStaff() ? "/admin/soal/$question->id" : null;
        $question->creator?->notify($approve
            ? new Notice('Soal disetujui', "Soal $excerpt sudah terbit di bank soal.", $url)
            : new Notice('Soal ditolak', "Soal $excerpt belum bisa diterbitkan. Catatan peninjau: $note", $url));

        return $question;
    }

    public function archive(Question $question): Question
    {
        return $this->move($question, [QuestionStatus::Published], ['status' => QuestionStatus::Archived]);
    }

    /** Status diperiksa setelah baris dikunci, agar dua peninjau tidak sama-sama memutuskan. */
    private function move(Question $question, array $from, array $changes, ?string $version = null): Question
    {
        return DB::transaction(function () use ($question, $from, $changes, $version) {
            $question = Question::lockForUpdate()->findOrFail($question->id);

            if (! in_array($question->status, $from, true)) {
                throw new ApiException('invalid_transition', 409, 'Status soal sudah berubah. Muat ulang halaman.');
            }
            if ($version !== null && $version !== $question->version()) {
                throw new ApiException('content_changed', 409, 'Isi soal berubah setelah Anda buka. Periksa isi terbarunya sebelum memutuskan.');
            }
            $question->update($changes);

            return $question;
        });
    }
}
