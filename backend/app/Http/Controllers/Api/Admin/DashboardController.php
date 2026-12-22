<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\QuestionStatus;
use App\Http\Controllers\Controller;
use App\Models\ExamPackage;
use App\Models\ExamPackageRule;
use App\Models\ExamResult;
use App\Models\ExamSession;
use App\Models\Question;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class DashboardController extends Controller
{
    private const DAYS = 14;

    /** Bank ideal: cukup untuk dua simulasi tanpa soal berulang. */
    private const EXAMS_WITHOUT_REPEAT = 2;

    public function __invoke(Request $request): JsonResponse
    {
        abort_unless($request->user()->isStaff(), 403);
        $daily = $this->daily();

        return response()->json(['data' => [
            'users' => User::count(),
            'active_sessions' => ExamSession::active()->exams()->count(),
            'exams_today' => $daily->last()['exams'],
            'questions_published' => Question::inBank()->count(),
            'questions_in_review' => Question::where('status', QuestionStatus::InReview)->count(),
            'daily' => $daily,
            'bank' => $this->bank(),
        ]]);
    }

    private function daily(): Collection
    {
        $timezone = config('app.timezone');
        $first = now($timezone)->startOfDay()->subDays(self::DAYS - 1);
        $rows = ExamResult::where('finished_at', '>=', $first)->toBase()
            ->selectRaw("(finished_at at time zone ?)::date as day, count(*) filter (where mode <> 'practice') as exams, count(*) filter (where mode = 'practice') as practices", [$timezone])
            ->groupBy('day')->get()->keyBy('day');

        return Collection::times(self::DAYS, function (int $number) use ($first, $rows) {
            $date = $first->copy()->addDays($number - 1)->toDateString();

            return ['date' => $date, 'exams' => $rows->get($date)->exams ?? 0, 'practices' => $rows->get($date)->practices ?? 0];
        });
    }

    /** Hanya pola terbaru: stok pola lama tidak bisa dipakai paket terbaru. */
    private function bank(): Collection
    {
        $year = ExamPackage::where('is_published', true)->max('pattern_year');
        $needed = ExamPackageRule::join('exam_package_sections as s', 's.id', '=', 'exam_package_rules.exam_package_section_id')
            ->join('exam_packages as p', 'p.id', '=', 's.exam_package_id')
            ->where('p.is_published', true)->whereNull('p.deleted_at')
            ->where(fn ($query) => $query->where('p.pattern_year', $year)->orWhereNull('p.pattern_year'))
            ->groupBy('subcategory_id')->selectRaw('subcategory_id, max(question_count) as needed')->pluck('needed', 'subcategory_id');

        return Subcategory::with('category')->where('is_current', true)->whereRelation('category.examType', 'is_active', true)
            ->withCount(['questions as published' => fn ($query) => $query->inBank()->ofPattern($year)])->get()
            ->sortBy([['category.position', 'asc'], ['position', 'asc']])->values()
            ->map(fn ($subcategory) => [
                'subcategory' => $subcategory->name,
                'category_code' => $subcategory->category->code,
                'published' => $subcategory->published,
                'needed' => $needed->get($subcategory->id, 0) * self::EXAMS_WITHOUT_REPEAT,
            ]);
    }
}
