<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ExamMode;
use App\Http\Controllers\Controller;
use App\Models\ExamResult;
use App\Services\Analytics\ItemReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function __invoke(ItemReport $items): JsonResponse
    {
        // Hasil tanpa ambang batas (`passed` kosong) tidak ikut menghitung tingkat kelulusan.
        $totals = ExamResult::exams()->toBase()->selectRaw('avg(passed::int) as pass_rate, avg(total_score) as avg_total')->first();
        $sections = DB::table('exam_result_sections as s')
            ->join('exam_results as r', 'r.id', '=', 's.exam_result_id')
            ->join('categories as c', 'c.id', '=', 's.category_id')
            ->where('r.mode', '<>', ExamMode::Practice)
            ->groupBy('c.id')->orderBy('c.position')->orderBy('c.id')
            ->selectRaw('c.code, avg(s.score) as avg, max(s.max_score) as max')->get();

        return response()->json(['data' => [
            'pass_rate' => $totals->pass_rate === null ? null : round((float) $totals->pass_rate, 4),
            'avg_total' => $totals->avg_total === null ? null : round((float) $totals->avg_total, 1),
            'sections' => $sections->map(fn ($row) => ['category_code' => $row->code, 'avg' => round((float) $row->avg, 1), 'max' => $row->max]),
            'items' => $items->rows(),
        ]]);
    }
}
