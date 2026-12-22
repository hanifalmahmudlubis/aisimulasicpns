<?php

namespace App\Http\Resources;

use App\Models\ExamAnswer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Soal beserta kunci. Hanya untuk sesi yang sudah selesai.
 *
 * @mixin ExamAnswer
 */
class ReviewResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $question = $this->question;
        $weights = $question->options->pluck('weight', 'id');
        $base = AttemptResource::question($this->resource);

        return [
            ...$base,
            'answer_id' => $this->id,
            'options' => array_map(fn ($option) => [...$option, 'weight' => $weights[$option['id']]], $base['options']),
            'explanation' => $question->explanation,
            'source' => $question->source,
            'difficulty' => $question->difficulty,
            'is_flagged' => $this->is_flagged,
            'score' => $this->score,
            'outcome' => $this->outcome($question->subcategory->category->scoring_method),
            'seconds_spent' => $this->seconds_spent,
            'can_generate_similar' => ! $question->subcategory->requires_image,
        ];
    }
}
