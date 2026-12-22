<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ScoringMethod;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ExamPackageSection;
use App\Models\PassingGradeItem;
use App\Models\Question;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class CategoryController extends Controller
{
    use DeletesUnused;

    public function index(): AnonymousResourceCollection
    {
        return JsonResource::collection(Category::orderBy('exam_type_id')->orderBy('position')->orderBy('id')->get());
    }

    public function store(Request $request): JsonResource
    {
        return $this->save($request, new Category(['mastery_target' => 0.65, 'position' => 1]));
    }

    public function update(Request $request, Category $category): JsonResource
    {
        return $this->save($request, $category);
    }

    public function destroy(Category $category): Response
    {
        $this->deleteUnused($category, 'Subtes masih dipakai submateri, paket, atau ambang batas.');

        return response()->noContent();
    }

    private function save(Request $request, Category $category): JsonResource
    {
        $fields = ['exam_type_id', 'code', 'name', 'scoring_method', 'mastery_target', 'position'];
        $input = [...$category->only($fields), ...$request->only($fields)];

        $category->fill(Validator::make($input, [
            'exam_type_id' => ['required', 'integer', 'exists:exam_types,id'],
            'code' => ['required', 'string', 'alpha_dash', 'max:20',
                Rule::unique('categories')->where('exam_type_id', (int) $input['exam_type_id'])->ignore($category)],
            'name' => ['required', 'string', 'max:255'],
            'scoring_method' => ['required', Rule::enum(ScoringMethod::class)],
            'mastery_target' => ['required', 'numeric', 'between:0,1'],
            'position' => ['required', 'integer', 'between:1,1000'],
        ])->validate());

        if ($category->exists) {
            $this->guard($category);
        }
        $category->save();

        return new JsonResource($category);
    }

    private function guard(Category $category): void
    {
        // Soal yang belum dikerjakan pun ikut mengunci: bobot opsinya tidak sah di bawah cara penilaian lain.
        if ($category->isDirty('scoring_method') && Question::withTrashed()->whereRelation('subcategory', 'category_id', $category->id)
            ->where(fn ($query) => $query->whereNull('deleted_at')->orWhereHas('answers'))->exists()) {
            throw new ApiException('in_use', 409, 'Subtes ini sudah punya soal, jadi cara penilaiannya tidak bisa diubah.');
        }

        if ($category->isDirty('exam_type_id') && (ExamPackageSection::where('category_id', $category->id)->exists() || PassingGradeItem::where('category_id', $category->id)->exists())) {
            throw new ApiException('in_use', 409, 'Subtes ini dipakai paket atau ambang batas, jadi jenis ujiannya tidak bisa diubah.');
        }
    }
}
