<?php

namespace App\Services\Analytics;

use App\Models\Category;
use App\Models\ExamPackage;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Nilai terbaik tiap peserta. Nilai sama diurutkan TKP, TIU, TWK, lalu yang lebih dulu mencapainya. */
class Leaderboard
{
    private const LIMIT = 100;

    /** Subtes yang lebih akhir di urutan ujian menjadi penentu lebih dulu: TKP, TIU, TWK. */
    public function for(ExamPackage $package, User $viewer): array
    {
        $codes = Category::whereIn('id', $package->sections()->reorder()->pluck('category_id'))->orderByDesc('position')->pluck('code', 'id');
        $order = 'r.total_score desc, '.$codes->keys()->map(fn (int $id) => "s$id.score desc nulls last, ")->implode('').'r.finished_at, r.id';

        $best = DB::table('exam_results as r')->where('r.exam_package_id', $package->id)->where('r.mode', '<>', 'practice')
            // Jeda menggeser batas waktu sementara soal sudah terlihat, jadi sesi yang dijeda tidak sebanding.
            ->join('exam_sessions as e', 'e.id', '=', 'r.exam_session_id')
            ->whereRaw("extract(epoch from e.ends_at - e.started_at) <= (e.config->>'duration_seconds')::int")
            ->selectRaw("r.*, row_number() over (partition by r.user_id order by $order) as attempt");
        foreach ($codes as $id => $code) {
            $best->leftJoin("exam_result_sections as s$id", fn ($join) => $join->on("s$id.exam_result_id", 'r.id')->where("s$id.category_id", $id))
                ->selectRaw("s$id.score as score_$id");
        }

        $rankOrder = 'total_score desc, '.$codes->keys()->map(fn (int $id) => "score_$id desc nulls last, ")->implode('').'finished_at, b.id';
        $ranked = DB::query()->fromSub($best, 'b')->join('users', 'users.id', '=', 'b.user_id')
            ->where('attempt', 1)->where('users.status', 'active')
            ->selectRaw("b.*, users.name, users.show_on_leaderboard, row_number() over (order by $rankOrder) as rank");

        return DB::query()->fromSub($ranked, 'ranked')->where('rank', '<=', self::LIMIT)->orWhere('user_id', $viewer->id)->orderBy('rank')->get()
            ->map(fn ($row) => [
                'rank' => $row->rank,
                'name' => $row->user_id === $viewer->id || $row->show_on_leaderboard ? User::shortName($row->name) : 'Peserta anonim',
                'is_me' => $row->user_id === $viewer->id,
                'total_score' => $row->total_score,
                'sections' => $codes->mapWithKeys(fn ($code, $id) => [$code => $row->{"score_$id"}]),
                'finished_at' => $row->finished_at,
            ])->all();
    }
}
