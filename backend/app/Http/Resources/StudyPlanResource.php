<?php

namespace App\Http\Resources;

use App\Models\StudyPlan;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin StudyPlan */
class StudyPlanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->only(['id', 'daily_minutes', 'study_days', 'summary', 'source']),
            'exam_date' => $this->exam_date->toDateString(),
            'items' => $this->items->map(fn ($item) => [
                ...$item->only(['id', 'kind', 'subcategory_id', 'minutes', 'focus', 'done_at']),
                'date' => $item->date->toDateString(),
                'subcategory_name' => $item->subcategory?->name,
                'category_code' => $item->subcategory?->category->code,
            ]),
        ];
    }
}
