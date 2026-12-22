<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExamResult;
use App\Models\Setting;
use App\Services\Analytics\Mastery;
use App\Services\Analytics\Readiness;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AnalyticsController extends Controller
{
    private const TREND_LIMIT = 20;

    public function __invoke(Request $request, Mastery $mastery, Readiness $readiness): JsonResponse
    {
        $user = $request->user();
        $rows = $mastery->of($user);
        $exams = $user->results()->exams()->with(['sections.category:id,code', 'session:id,config'])->latest('finished_at')->limit(self::TREND_LIMIT)->get();
        $settings = Setting::values();

        return response()->json(['data' => [
            'readiness' => $readiness->score(
                $exams->map(fn (ExamResult $exam) => [
                    'total' => $exam->total_score,
                    'max' => $exam->max_score,
                    'min_total' => $exam->session->config['passing_grade']['min_total'] ?? null,
                    'passed' => $exam->passed,
                    'answered' => $exam->correct_count + $exam->wrong_count,
                    'questions' => $exam->correct_count + $exam->wrong_count + $exam->blank_count,
                    'sections' => $exam->sections->map(fn ($section) => ['score' => $section->score, 'min' => $section->min_score])->all(),
                ])->all(),
                $rows->where('mastery', '!==', null)->filter(fn ($row) => $row['mastery'] >= $row['target'])->count() / max(1, $rows->count()),
                $settings['readiness_weights'],
                $settings['readiness_cap_below_threshold'],
            ),
            'mastery' => $rows,
            'weaknesses' => Mastery::weaknesses($rows),
            'trend' => $exams->reverse()->values()->map(fn (ExamResult $exam) => [
                'session_id' => $exam->exam_session_id,
                'title' => $exam->session->config['title'],
                'finished_at' => $exam->finished_at,
                'total_score' => $exam->total_score,
                'max_score' => $exam->max_score,
                'passed' => $exam->passed,
                'sections' => $exam->sections->pluck('score', 'category.code'),
            ]),
            'totals' => [
                'exams' => $user->results()->exams()->count(),
                'practices' => $user->results()->where('mode', 'practice')->count(),
                'questions_answered' => DB::table('exam_answers')->join('exam_sessions', 'exam_sessions.id', '=', 'exam_session_id')
                    ->where('user_id', $user->id)->where('status', 'finished')->whereNotNull('question_option_id')->count(),
            ],
        ]]);
    }
}
