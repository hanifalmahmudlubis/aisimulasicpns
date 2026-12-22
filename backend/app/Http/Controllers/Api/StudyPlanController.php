<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StudyPlanResource;
use App\Models\StudyPlanItem;
use App\Services\Ai\StudyPlanner;
use App\Services\Exam\ExamGate;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StudyPlanController extends Controller
{
    private const RELATIONS = 'items.subcategory.category';

    public function show(Request $request): JsonResponse
    {
        $plan = $request->user()->studyPlans()->where('is_active', true)->with(self::RELATIONS)->first();

        return response()->json(['data' => $plan ? new StudyPlanResource($plan) : null]);
    }

    public function store(Request $request, StudyPlanner $planner, ExamGate $gate): JsonResponse
    {
        $data = $request->validate([
            'exam_date' => ['required', 'date_format:Y-m-d', 'after:today', 'before:'.today()->addYear()->toDateString()],
            'daily_minutes' => ['required', 'integer', 'between:15,300'],
            'study_days' => ['required', 'array', 'min:1', 'max:7'],
            'study_days.*' => ['integer', 'between:1,7', 'distinct'],
        ], ['exam_date.after' => 'Tanggal ujian harus setelah hari ini.', 'exam_date.before' => 'Tanggal ujian paling jauh satu tahun dari sekarang.']);
        $gate->assertNoActiveExam($request->user());

        $plan = $planner->create($request->user(), CarbonImmutable::parse($data['exam_date']), $data['daily_minutes'], array_map('intval', $data['study_days']));

        return (new StudyPlanResource($plan->load(self::RELATIONS)))->response()->setStatusCode(201);
    }

    public function item(Request $request, StudyPlanItem $item): JsonResponse
    {
        abort_unless($item->plan->user_id === $request->user()->id, 403, 'Anda tidak berhak mengubah jadwal ini.');
        $data = $request->validate(['done' => ['required', 'boolean']]);
        $item->update(['done_at' => $data['done'] ? now() : null]);

        return response()->json(['data' => $item->only(['id', 'done_at'])]);
    }
}
