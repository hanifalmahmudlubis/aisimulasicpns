<?php

namespace App\Http\Resources\Admin;

use App\Models\ExamSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin ExamSession */
class ActiveSessionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->only(['id', 'mode', 'status', 'answered', 'total', 'focus_losses', 'started_at', 'ends_at']),
            'user' => $this->user->only(['id', 'name']),
            'title' => $this->config['title'],
        ];
    }
}
