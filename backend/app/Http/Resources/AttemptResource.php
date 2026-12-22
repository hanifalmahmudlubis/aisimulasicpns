<?php

namespace App\Http\Resources;

use App\Enums\ExamMode;
use App\Enums\SessionStatus;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Sesi yang sedang dikerjakan. Bobot dan pembahasan sengaja tidak diambil dari database.
 *
 * @mixin ExamSession
 */
class AttemptResource extends JsonResource
{
    private const QUESTION = 'question:id,subcategory_id,content,image_path,owner_id';

    private const OPTIONS = 'question.options:id,question_id,position,content,image_path';

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mode' => $this->mode,
            'status' => $this->status,
            'title' => $this->config['title'],
            'started_at' => $this->started_at,
            'ends_at' => $this->ends_at,
            'server_time' => now(),
            'remaining_seconds' => $this->ends_at ? max(0, (int) round(($this->paused_at ?? now())->diffInSeconds($this->ends_at))) : null,
            // Jeda tidak boleh dipakai untuk membaca soal.
            'questions' => $this->status === SessionStatus::InProgress ? $this->questions() : [],
        ];
    }

    private function questions(): array
    {
        $answers = $this->answers()->with([self::QUESTION, 'question.subcategory.category', self::OPTIONS])->get();
        $feedback = $this->mode === ExamMode::Practice
            ? self::feedback($answers->whereNotNull('question_option_id')->pluck('question_id')->all())
            : [];

        return $answers->map(fn (ExamAnswer $answer) => [
            ...self::question($answer),
            'is_flagged' => $answer->is_flagged,
            'revision' => $answer->revision,
            'feedback' => $feedback[$answer->question_id] ?? null,
        ])->all();
    }

    public static function question(ExamAnswer $answer): array
    {
        $question = $answer->question;
        $subcategory = $question->subcategory;
        $order = array_flip($answer->option_order);

        return [
            'position' => $answer->position,
            'category' => ['code' => $subcategory->category->code, 'name' => $subcategory->category->name],
            'subcategory' => ['id' => $subcategory->id, 'name' => $subcategory->name],
            'content' => $question->content,
            'image_url' => $question->image_url,
            'is_ai' => $question->owner_id !== null,
            'options' => $question->options->sortBy(fn ($option) => $order[$option->id])->values()
                ->map(fn ($option) => ['id' => $option->id, 'content' => $option->content, 'image_url' => $option->image_url])->all(),
            'selected_option_id' => $answer->question_option_id,
        ];
    }

    /** Umpan balik latihan, hanya untuk soal yang sudah dijawab. */
    public static function feedback(array $questionIds): array
    {
        return Question::withTrashed()->whereIn('id', $questionIds)->with('options')->get()->mapWithKeys(fn ($question) => [
            $question->id => ['weights' => $question->options->pluck('weight', 'id'), 'explanation' => $question->explanation],
        ])->all();
    }
}
