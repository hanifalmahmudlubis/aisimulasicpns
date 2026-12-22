<?php

namespace App\Services\Analytics;

use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Penguasaan per submateri dari 40 jawaban terakhir, ditarik ke 0,5 setara 4 soal semu.
 * Tanpa tarikan itu, satu jawaban salah akan tampil sebagai "0%, sangat lemah".
 */
class Mastery
{
    private const WINDOW = 40;

    private const PRIOR = 4;

    private const MIN_ANSWERS = 5;

    /** @return Collection<int, array{subcategory_id: int, name: string, group_name: ?string, category_code: string, answered: int, mastery: ?float, target: float, is_weak: bool}> */
    public function of(User $user): Collection
    {
        // Soal kosong di simulasi dihitung 0; di latihan berarti peserta berhenti lebih awal, jadi diabaikan.
        $recent = DB::table('exam_answers as a')
            ->join('exam_sessions as s', 's.id', '=', 'a.exam_session_id')
            ->join('questions as q', 'q.id', '=', 'a.question_id')
            ->join('subcategories as sc', 'sc.id', '=', 'q.subcategory_id')
            ->join('categories as c', 'c.id', '=', 'sc.category_id')
            ->leftJoin('question_options as o', 'o.id', '=', 'a.question_option_id')
            ->where('s.user_id', $user->id)->where('s.status', 'finished')
            ->where(fn ($query) => $query->where('s.mode', '<>', 'practice')->orWhereNotNull('a.question_option_id'))
            ->select('q.subcategory_id')
            ->selectRaw("case when c.scoring_method = 'weighted' then coalesce(o.weight, 0)::numeric / ? when o.weight > 0 then 1 else 0 end as ratio", [config('cpns.max_option_weight')])
            ->selectRaw('row_number() over (partition by q.subcategory_id order by s.finished_at desc, a.position desc) as age');

        $stats = DB::query()->fromSub($recent, 'recent')->where('age', '<=', self::WINDOW)
            ->groupBy('subcategory_id')->selectRaw('subcategory_id, count(*) as answered, sum(ratio) as total')->get()->keyBy('subcategory_id');

        return Subcategory::with('category')->where('is_current', true)->whereRelation('category.examType', 'is_active', true)->get()
            ->sortBy([['category.position', 'asc'], ['position', 'asc']])->values()
            ->map(function (Subcategory $subcategory) use ($stats) {
                $answered = (int) ($stats[$subcategory->id]->answered ?? 0);
                $mastery = $answered ? round(($stats[$subcategory->id]->total + self::PRIOR / 2) / ($answered + self::PRIOR), 3) : null;
                $target = $subcategory->category->mastery_target;

                return [
                    'subcategory_id' => $subcategory->id,
                    'name' => $subcategory->name,
                    'group_name' => $subcategory->group_name,
                    'category_code' => $subcategory->category->code,
                    'answered' => $answered,
                    'mastery' => $mastery,
                    'target' => $target,
                    'is_weak' => $answered >= self::MIN_ANSWERS && $mastery < $target,
                ];
            });
    }

    public static function weaknesses(Collection $mastery): Collection
    {
        return $mastery->where('is_weak', true)->sortByDesc(fn ($row) => $row['target'] - $row['mastery'])->values();
    }
}
