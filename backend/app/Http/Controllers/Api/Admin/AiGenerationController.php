<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\Difficulty;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\GenerationResource;
use App\Jobs\GenerateQuestions;
use App\Models\AiGeneration;
use App\Models\Subcategory;
use App\Services\Ai\AiClient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AiGenerationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['per_page' => ['integer', 'between:1,100']]);

        return GenerationResource::collection(AiGeneration::with('subcategory')->where('audience', AiGeneration::BANK)
            ->latest('id')->paginate($data['per_page'] ?? 20));
    }

    public function store(Request $request, AiClient $ai): JsonResponse
    {
        if (! $ai->isEnabled()) {
            throw new ApiException('ai_unavailable', 503, 'Layanan AI belum diaktifkan.');
        }
        $data = $request->validate([
            'subcategory_id' => ['required', 'integer', 'exists:subcategories,id'],
            'difficulty' => ['required', Rule::enum(Difficulty::class)],
            'count' => ['required', 'integer', 'between:1,10'],
            'instructions' => ['nullable', 'string', 'max:1000'],
        ]);
        if (Subcategory::findOrFail($data['subcategory_id'])->requires_image) {
            throw ValidationException::withMessages(['subcategory_id' => 'Submateri bergambar tidak bisa dibuat dengan AI.']);
        }

        $generation = AiGeneration::create([...$data, 'user_id' => $request->user()->id, 'audience' => AiGeneration::BANK]);
        GenerateQuestions::dispatch($generation);

        return (new GenerationResource($generation->refresh()->load('subcategory')))->response()->setStatusCode(202);
    }
}
