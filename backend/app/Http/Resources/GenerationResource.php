<?php

namespace App\Http\Resources;

use App\Models\AiGeneration;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AiGeneration */
class GenerationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            ...$this->only(['id', 'status', 'difficulty', 'count', 'created_count', 'audience', 'error', 'created_at']),
            'subcategory' => $this->subcategory->only(['id', 'name']),
        ];
    }
}
