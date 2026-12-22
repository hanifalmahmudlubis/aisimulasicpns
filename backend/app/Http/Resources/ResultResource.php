<?php

namespace App\Http\Resources;

use App\Enums\ScoringMethod;
use App\Models\ExamResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ExamResult */
class ResultResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $session = $this->session;
        $config = $session->config;
        $rules = array_column($config['sections'], null, 'category_id');
        $answers = $session->answers()->with(['selectedOption:id,weight', 'question:id,subcategory_id', 'question.subcategory:id,category_id,name'])->get();
        $category = fn ($answer) => $rules[$answer->question->subcategory->category_id];

        return [
            'session_id' => $session->id,
            'mode' => $this->mode,
            'title' => $config['title'],
            ...$this->only(['total_score', 'max_score', 'passed', 'correct_count', 'wrong_count', 'blank_count', 'duration_seconds', 'finished_at', 'insight', 'insight_at']),
            'min_total' => $config['passing_grade']['min_total'] ?? null,
            'passing_grade_name' => $config['passing_grade']['name'] ?? null,
            'finish_reason' => $session->finish_reason,
            'focus_losses' => $session->focus_losses,
            'sections' => $this->sections->map(fn ($section) => [
                'category_code' => $rules[$section->category_id]['code'],
                'category_name' => $rules[$section->category_id]['name'],
                'scoring_method' => $rules[$section->category_id]['scoring_method'],
                ...$section->only(['score', 'max_score', 'min_score', 'passed', 'correct_count', 'wrong_count', 'blank_count']),
            ]),
            'map' => $answers->map(fn ($answer) => [
                'position' => $answer->position,
                'category_code' => $category($answer)['code'],
                'outcome' => $answer->outcome(ScoringMethod::from($category($answer)['scoring_method'])),
            ]),
            'subcategories' => $answers->groupBy('question.subcategory_id')->map(fn ($group) => [
                'subcategory_id' => $group[0]->question->subcategory_id,
                'name' => $group[0]->question->subcategory->name,
                'category_code' => $category($group[0])['code'],
                'score' => $group->sum('score'),
                'max_score' => $group->count() * ($category($group[0])['scoring_method'] === ScoringMethod::Weighted->value ? config('cpns.max_option_weight') : $category($group[0])['correct_score']),
                'question_count' => $group->count(),
            ])->values(),
        ];
    }
}
