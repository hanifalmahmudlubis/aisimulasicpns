<?php

namespace App\Http\Resources\Admin;

use App\Models\ExamResult;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ExamResult */
class ResultRowResource extends JsonResource
{
    public const RELATIONS = ['user:id,name,email', 'session:id,config,finish_reason,focus_losses', 'sections.category:id,code'];

    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'session_id' => $this->exam_session_id,
            'user' => $this->user->only(['id', 'name', 'email']),
            'title' => $this->session->config['title'],
            'mode' => $this->mode,
            'total_score' => $this->total_score,
            'max_score' => $this->max_score,
            'passed' => $this->passed,
            'sections' => $this->sections->pluck('score', 'category.code'),
            'duration_seconds' => $this->duration_seconds,
            'finish_reason' => $this->session->finish_reason,
            'focus_losses' => $this->session->focus_losses,
            'finished_at' => $this->finished_at,
        ];
    }
}
