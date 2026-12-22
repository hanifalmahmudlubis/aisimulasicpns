<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\ExamType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ExamTypeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return JsonResource::collection(ExamType::orderBy('id')->get());
    }

    public function store(Request $request): JsonResource
    {
        return $this->save($request, new ExamType(['is_active' => true]));
    }

    public function update(Request $request, ExamType $examType): JsonResource
    {
        return $this->save($request, $examType);
    }

    private function save(Request $request, ExamType $type): JsonResource
    {
        $fields = ['code', 'name', 'is_active'];

        $type->fill(Validator::make([...$type->only($fields), ...$request->only($fields)], [
            'code' => ['required', 'string', 'alpha_dash', 'max:20', Rule::unique('exam_types')->ignore($type)],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ])->validate())->save();

        return new JsonResource($type);
    }
}
