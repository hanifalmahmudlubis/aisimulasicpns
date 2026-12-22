<?php

namespace App\Http\Resources;

use App\Models\ExamPackage;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ExamPackage */
class PackageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->only(['id', 'exam_type_id', 'name', 'slug', 'pattern_year', 'description', 'duration_minutes', 'extended_duration_minutes', 'shuffle_questions', 'shuffle_options', 'is_published']),
            'question_count' => $this->sections->sum(fn ($section) => $section->questionCount()),
            'max_score' => $this->sections->sum(fn ($section) => $section->maxScore()),
            'sections' => $this->sections->map(fn ($section) => [
                'category_id' => $section->category_id,
                'category_code' => $section->category->code,
                'category_name' => $section->category->name,
                'scoring_method' => $section->category->scoring_method,
                'question_count' => $section->questionCount(),
                'max_score' => $section->maxScore(),
                ...$section->only(['correct_score', 'wrong_score', 'blank_score']),
                'rules' => $section->rules->map(fn ($rule) => [
                    'subcategory_id' => $rule->subcategory_id,
                    'subcategory_name' => $rule->subcategory->name,
                    'question_count' => $rule->question_count,
                ]),
            ]),
            'my_best_score' => $this->whenHas('my_best_score'),
            'my_attempts' => $this->whenHas('my_attempts'),
        ];
    }
}
