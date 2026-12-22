<?php

namespace App\Http\Controllers\Api\Admin;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\ExamPackageRule;
use App\Models\Question;
use App\Models\StudyPlanItem;
use App\Models\Subcategory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class SubcategoryController extends Controller
{
    use DeletesUnused;

    public function index(): AnonymousResourceCollection
    {
        return JsonResource::collection(Subcategory::orderBy('category_id')->orderBy('position')->orderBy('id')->get());
    }

    public function store(Request $request): JsonResource
    {
        return $this->save($request, new Subcategory(['requires_image' => false, 'is_current' => true, 'position' => 1]));
    }

    public function update(Request $request, Subcategory $subcategory): JsonResource
    {
        return $this->save($request, $subcategory);
    }

    public function destroy(Subcategory $subcategory): Response
    {
        $message = 'Submateri masih dipakai soal, paket, atau rencana belajar.';

        // Jadwal belajar ikut terhapus (CASCADE) bila submaterinya hilang, jadi diperiksa sendiri.
        if (StudyPlanItem::where('subcategory_id', $subcategory->id)->exists()) {
            throw new ApiException('in_use', 409, $message);
        }
        $this->deleteUnused($subcategory, $message);

        return response()->noContent();
    }

    private function save(Request $request, Subcategory $subcategory): JsonResource
    {
        $fields = ['category_id', 'code', 'name', 'group_name', 'description', 'requires_image', 'is_current', 'position'];
        $input = [...$subcategory->only($fields), ...$request->only($fields)];

        $subcategory->fill(Validator::make($input, [
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'code' => ['required', 'string', 'alpha_dash', 'max:40',
                Rule::unique('subcategories')->where('category_id', (int) $input['category_id'])->ignore($subcategory)],
            'name' => ['required', 'string', 'max:255'],
            'group_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'requires_image' => ['required', 'boolean'],
            'is_current' => ['required', 'boolean'],
            'position' => ['required', 'integer', 'between:1,1000'],
        ])->validate());

        if ($subcategory->exists && $subcategory->isDirty('category_id')) {
            $this->guardMove($subcategory);
        }
        $subcategory->save();

        return new JsonResource($subcategory->withoutRelations());
    }

    private function guardMove(Subcategory $subcategory): void
    {
        $questions = Question::withTrashed()->where('subcategory_id', $subcategory->id);
        $methods = Category::findMany([$subcategory->getOriginal('category_id'), $subcategory->category_id])->pluck('scoring_method')->unique();

        if ($questions->clone()->has('answers')->exists()
            || ExamPackageRule::where('subcategory_id', $subcategory->id)->exists()
            // Bobot opsi tidak sah di bawah cara penilaian lain.
            || ($methods->count() > 1 && $questions->whereNull('deleted_at')->exists())) {
            throw new ApiException('in_use', 409, 'Submateri ini sudah dipakai, jadi tidak bisa dipindah ke subtes lain.');
        }
    }
}
