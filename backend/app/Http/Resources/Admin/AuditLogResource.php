<?php

namespace App\Http\Resources\Admin;

use App\Models\AuditLog;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AuditLog */
class AuditLogResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->only(['id', 'action', 'subject_type', 'subject_id', 'changes', 'ip', 'created_at']),
            'user' => $this->user?->only(['id', 'name']),
        ];
    }
}
