<?php

namespace App\Http\Resources;

use App\Models\PassingGrade;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PassingGrade */
class PassingGradeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->only(['id', 'exam_type_id', 'name', 'description', 'min_total', 'is_default']),
            'items' => $this->items->map(fn ($item) => [
                'category_id' => $item->category_id, 'category_code' => $item->category->code, 'min_score' => $item->min_score,
            ]),
        ];
    }
}
