<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PackageResource;
use App\Http\Resources\PassingGradeResource;
use App\Models\Category;
use App\Models\ExamPackage;
use App\Models\PassingGrade;
use App\Models\Question;
use App\Services\Analytics\Leaderboard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CatalogController extends Controller
{
    public function packages(Request $request): AnonymousResourceCollection
    {
        return PackageResource::collection($this->published($request)->orderByRaw('pattern_year desc nulls first, id')->get());
    }

    public function package(Request $request, string $slug): PackageResource
    {
        return new PackageResource($this->published($request)->where('slug', $slug)->firstOrFail());
    }

    public function taxonomy(): JsonResponse
    {
        $categories = Category::whereRelation('examType', 'is_active', true)->orderBy('position')
            ->with('subcategories')->get();
        $stock = Question::inBank()->groupBy('subcategory_id', 'pattern_year')->selectRaw('subcategory_id, pattern_year, count(*) as total')->get()->groupBy('subcategory_id');

        return response()->json(['data' => $categories->map(fn ($category) => [
            ...$category->only(['id', 'code', 'name', 'scoring_method', 'mastery_target']),
            'subcategories' => $category->subcategories->map(fn ($subcategory) => [
                ...$subcategory->only(['id', 'code', 'name', 'group_name', 'description', 'requires_image', 'is_current']),
                'question_count' => (int) $stock->get($subcategory->id)?->sum('total'),
                'questions_by_year' => (object) $stock->get($subcategory->id)?->whereNotNull('pattern_year')->pluck('total', 'pattern_year')->all(),
            ]),
        ])]);
    }

    public function passingGrades(): AnonymousResourceCollection
    {
        return PassingGradeResource::collection(PassingGrade::with('items.category')->orderBy('id')->get());
    }

    public function leaderboard(Request $request, Leaderboard $leaderboard): JsonResponse
    {
        $data = $request->validate(['package' => ['required', 'string']]);
        $package = ExamPackage::where('is_published', true)->where('slug', $data['package'])->firstOrFail();

        return response()->json(['data' => $leaderboard->for($package, $request->user())]);
    }

    private function published(Request $request): Builder
    {
        $mine = fn (Builder $query) => $query->where('user_id', $request->user()->id)->exams();

        return ExamPackage::withStructure()->where('is_published', true)
            ->withMax(['results as my_best_score' => $mine], 'total_score')
            ->withCount(['results as my_attempts' => $mine]);
    }
}
