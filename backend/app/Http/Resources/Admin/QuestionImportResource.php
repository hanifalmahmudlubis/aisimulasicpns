<?php

namespace App\Http\Resources\Admin;

use App\Models\QuestionImport;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin QuestionImport */
class QuestionImportResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->only(['id', 'filename', 'status', 'total_rows', 'imported_rows', 'errors', 'created_at']),
            'user' => $this->user->only(['id', 'name']),
        ];
    }
}
