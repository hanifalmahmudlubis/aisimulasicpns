<?php

namespace App\Http\Resources\Admin;

use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * `AdminQuestion`: soal lengkap dengan kunci. Hanya untuk pengelola.
 *
 * @mixin Question
 */
class QuestionResource extends JsonResource
{
    public const RELATIONS = ['subcategory.category', 'options', 'creator:id,name', 'reviewer:id,name'];

    public function toArray(Request $request): array
    {
        return [
            ...$this->only([
                'id', 'difficulty', 'pattern_year', 'content', 'image_path', 'image_url', 'explanation', 'status', 'origin', 'source', 'license',
                'review_note', 'replaces_id', 'reviewed_at', 'published_at', 'created_at',
            ]),
            'subcategory' => $this->subcategory->only(['id', 'name']),
            'category' => $this->subcategory->category->only(['id', 'code', 'scoring_method']),
            'is_private' => $this->owner_id !== null,
            'options' => $this->options->map->only(['id', 'position', 'content', 'image_path', 'image_url', 'weight']),
            'created_by' => $this->creator?->name,
            'reviewed_by' => $this->reviewer?->name,
            'usage_count' => $this->answers_count,
            'version' => $this->version(),
        ];
    }
}
