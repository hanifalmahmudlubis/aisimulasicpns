<?php

namespace App\Http\Resources;

use App\Models\ExamSession;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Baris riwayat.
 *
 * @mixin ExamSession
 */
class SessionRowResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'mode' => $this->mode,
            'status' => $this->status,
            'title' => $this->config['title'],
            'started_at' => $this->started_at,
            'ends_at' => $this->ends_at,
            'finished_at' => $this->finished_at,
            'total_score' => $this->result?->total_score,
            'max_score' => $this->result?->max_score,
            'passed' => $this->result?->passed,
        ];
    }
}
