<?php

namespace App\Services\Analytics;

use App\Enums\QuestionStatus;
use App\Enums\ScoringMethod;
use App\Enums\SessionStatus;
use Illuminate\Support\Facades\DB;

/** Statistik butir soal di bank bersama, untuk menemukan kunci yang dicurigai salah. */
class ItemReport
{
    private const MIN_ANSWERS = 20;

    // shortcut: 200 butir paling mencurigakan, tambah halaman bila bank soal aktif melampauinya.
    private const LIMIT = 200;

    public function rows(): array
    {
        // Pilihan terbaik: kunci pada subtes biner, bobot tertinggi pada subtes berbobot.
        $picks = DB::table('exam_answers as a')
            ->join('exam_sessions as s', 's.id', '=', 'a.exam_session_id')
            ->join('question_options as o', 'o.id', '=', 'a.question_option_id')
            ->join('questions as q', 'q.id', '=', 'a.question_id')
            ->join('subcategories as sub', 'sub.id', '=', 'q.subcategory_id')
            ->join('categories as c', 'c.id', '=', 'sub.category_id')
            ->where('s.status', SessionStatus::Finished)
            ->where('q.status', QuestionStatus::Published)->whereNull('q.owner_id')->whereNull('q.deleted_at')
            ->groupBy('a.question_id', 'o.id', 'c.scoring_method')
            ->selectRaw('a.question_id, count(*) as picked, o.weight >= case when c.scoring_method = ? then ? else 1 end as is_best', [
                ScoringMethod::Weighted->value, config('cpns.max_option_weight'),
            ]);

        $stats = DB::query()->fromSub($picks, 'picks')->groupBy('question_id')->havingRaw('sum(picked) >= ?', [self::MIN_ANSWERS])
            ->selectRaw('question_id, sum(picked)::int as answered, coalesce(sum(picked) filter (where is_best), 0)::int as correct, coalesce(max(picked) filter (where not is_best), 0)::int as top_wrong');

        // Kunci dicurigai bila satu opsi salah unggul jelas. Bila jawaban hanya tersebar, soalnya yang terlalu sulit.
        $flagged = DB::query()->fromSub($stats, 'stats')->selectRaw("*, case
            when top_wrong > correct + answered * 0.1 then 'suspect_key'
            when correct > answered * 0.95 then 'too_easy'
            when correct < answered * 0.15 then 'too_hard' end as flag");

        return DB::query()->fromSub($flagged, 'i')
            ->join('questions as q', 'q.id', '=', 'i.question_id')
            ->join('subcategories as sub', 'sub.id', '=', 'q.subcategory_id')
            ->join('categories as c', 'c.id', '=', 'sub.category_id')
            ->orderByRaw("array_position(array['suspect_key', 'too_hard', 'too_easy'], i.flag) nulls last, i.correct::float / i.answered, i.question_id")
            ->limit(self::LIMIT)
            ->get(['i.*', 'q.content', 'c.code as category_code', 'sub.name as subcategory'])
            ->map(fn ($row) => [
                'question_id' => $row->question_id,
                'content' => $row->content,
                'category_code' => $row->category_code,
                'subcategory' => $row->subcategory,
                'answered' => $row->answered,
                'correct_rate' => round($row->correct / $row->answered, 4),
                'top_wrong_rate' => round($row->top_wrong / $row->answered, 4),
                'flag' => $row->flag,
            ])->all();
    }
}
