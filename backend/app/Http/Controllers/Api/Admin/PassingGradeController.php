<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\PassingGradeResource;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\ExamType;
use App\Models\PassingGrade;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PassingGradeController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PassingGradeResource::collection(PassingGrade::with('items.category')->orderBy('exam_type_id')->orderBy('id')->get());
    }

    public function store(Request $request): PassingGradeResource
    {
        return $this->save($request, new PassingGrade);
    }

    public function update(Request $request, PassingGrade $grade): PassingGradeResource
    {
        return $this->save($request, $grade);
    }

    public function destroy(PassingGrade $grade): Response
    {
        DB::transaction(function () use ($grade) {
            // Penghapusan dan penggantian ambang bawaan antre di baris jenis ujian yang sama.
            ExamType::lockForUpdate()->find($grade->exam_type_id);
            if ($grade->refresh()->is_default) {
                throw new ApiException('in_use', 409, 'Ambang batas bawaan tidak bisa dihapus. Pilih bawaan lain terlebih dahulu.');
            }
            $grade->delete();
        });

        return response()->noContent();
    }

    private function save(Request $request, PassingGrade $grade): PassingGradeResource
    {
        $data = $request->validate([
            // Tidak bisa dipindah: jenis ujian lama akan kehilangan ambang bawaannya.
            'exam_type_id' => ['sometimes', 'required', 'integer', $grade->exists ? Rule::in([$grade->exam_type_id]) : 'exists:exam_types,id'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'min_total' => ['nullable', 'integer', 'between:0,30000', Rule::requiredIf(blank($request->input('items')))],
            'is_default' => ['boolean'],
            'items' => ['present', 'array', 'max:20'],
            'items.*.category_id' => ['required', 'integer', 'distinct'],
            'items.*.min_score' => ['required', 'integer', 'between:0,30000'],
        ]);
        $items = array_values($data['items']);
        $typeId = $grade->exam_type_id ?? $data['exam_type_id'] ?? Category::whereKey($items[0]['category_id'] ?? 0)->value('exam_type_id')
            ?? throw ValidationException::withMessages(['exam_type_id' => 'Jenis ujian wajib dipilih.']);

        $known = Category::where('exam_type_id', $typeId)->pluck('id');
        foreach ($items as $i => $item) {
            if (! $known->contains($item['category_id'])) {
                throw ValidationException::withMessages(["items.$i.category_id" => 'Subtes ini bukan bagian dari jenis ujian yang sama.']);
            }
        }

        DB::transaction(function () use ($grade, $data, $items, $typeId) {
            // Satu kunci per jenis ujian, agar tidak pernah ada dua ambang bawaan.
            ExamType::lockForUpdate()->findOrFail($typeId);
            $current = PassingGrade::where('exam_type_id', $typeId)->where('is_default', true)->get();
            $isDefault = $data['is_default'] ?? $current->contains($grade);

            if (! $isDefault && $current->contains($grade)) {
                throw ValidationException::withMessages(['is_default' => 'Harus ada satu ambang bawaan. Jadikan ambang lain sebagai bawaan.']);
            }
            if ($isDefault) {
                $current->reject(fn ($other) => $other->is($grade))->each->update(['is_default' => false]);
            }

            $before = $grade->items()->orderBy('category_id')->pluck('min_score', 'category_id')->all();
            $exists = $grade->exists;
            $grade->fill([...Arr::except($data, 'items'), 'exam_type_id' => $typeId, 'is_default' => $isDefault || $current->isEmpty()])->save();
            $grade->items()->delete();
            $grade->items()->createMany($items);

            $after = $grade->items()->orderBy('category_id')->pluck('min_score', 'category_id')->all();
            if ($exists && $before !== $after) {
                AuditLog::record('passing_grade.items', $grade, ['items' => ['from' => $before, 'to' => $after]]);
            }
        });

        return new PassingGradeResource($grade->refresh()->load('items.category'));
    }
}
