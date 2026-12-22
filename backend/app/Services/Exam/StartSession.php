<?php

namespace App\Services\Exam;

use App\Enums\Difficulty;
use App\Enums\ExamMode;
use App\Enums\JobStatus;
use App\Exceptions\ApiException;
use App\Models\AiGeneration;
use App\Models\Category;
use App\Models\ExamPackage;
use App\Models\ExamSession;
use App\Models\PassingGrade;
use App\Models\Question;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class StartSession
{
    public function __construct(private FinishSession $finish, private ExamGate $gate) {}

    /** Bila masih ada simulasi aktif, sesi itu yang dikembalikan. */
    public function exam(User $user, ExamPackage $package, ExamMode $mode, ?PassingGrade $grade): ExamSession
    {
        if ($active = $this->finish->activeExamOf($user)) {
            return $active;
        }

        $ranked = $this->rank($user, $package->sections->flatMap->rules->pluck('question_count', 'subcategory_id'), $package->pattern_year);
        $questionIds = $package->sections->flatMap(function ($section) use ($ranked, $package) {
            $ids = $section->rules->flatMap(function ($rule) use ($ranked) {
                $picked = $ranked->get($rule->subcategory_id, collect())->take($rule->question_count);
                if ($picked->count() < $rule->question_count) {
                    throw new ApiException('not_enough_questions', 409, "Bank soal {$rule->subcategory->name} belum mencukupi. Coba lagi nanti.");
                }

                return $picked->pluck('id');
            });

            return $package->shuffle_questions ? $ids->shuffle() : $ids;
        });

        $minutes = $user->extended_time && $package->extended_duration_minutes ? $package->extended_duration_minutes : $package->duration_minutes;

        try {
            return $this->create($user, $mode, $questionIds, [
                'title' => $package->name,
                'duration_seconds' => $minutes * 60,
                'passing_grade' => $grade ? [
                    'name' => $grade->name,
                    'min_total' => $grade->min_total,
                    'items' => $grade->items->pluck('min_score', 'category_id')->all(),
                ] : null,
                'sections' => $package->sections->map(fn ($section) => $this->section($section->category, $section->only(['correct_score', 'wrong_score', 'blank_score'])))->all(),
            ], $package);
        } catch (UniqueConstraintViolationException) {
            // Dua tab menekan "Mulai" bersamaan; indeks unik memilih satu pemenang.
            return $this->finish->activeExamOf($user) ?? throw new ApiException('invalid_transition', 409, 'Simulasi gagal dimulai. Coba lagi.');
        }
    }

    public function practice(User $user, array $subcategoryIds, int $count, ?Difficulty $difficulty, ?int $year = null): ExamSession
    {
        $this->gate->assertNoActiveExam($user);

        // Diurutkan per peringkat agar soal terbagi rata di antara submateri yang dipilih.
        $ids = $this->rank($user, collect($subcategoryIds)->mapWithKeys(fn ($id) => [$id => $count]), $year, $difficulty)
            ->flatten(1)->sortBy('rank')->take($count)->pluck('id');

        return $this->startPractice($user, $ids, null);
    }

    public function similar(User $user, AiGeneration $generation): ExamSession
    {
        $this->gate->assertNoActiveExam($user);

        if ($generation->status !== JobStatus::Done) {
            throw new ApiException('invalid_transition', 409, 'Soal belum selesai dibuat.');
        }

        return $this->startPractice($user, $generation->questions()->availableTo($user)->pluck('id'), 'Soal serupa');
    }

    private function startPractice(User $user, Collection $questionIds, ?string $title): ExamSession
    {
        if ($questionIds->isEmpty()) {
            throw new ApiException('not_enough_questions', 409, 'Belum ada soal untuk pilihan ini.');
        }

        $categories = Category::whereHas('subcategories.questions', fn ($query) => $query->whereIn('questions.id', $questionIds))->orderBy('position')->get();
        $names = Question::whereIn('id', $questionIds)->with('subcategory:id,name')->get()->pluck('subcategory.name')->unique();

        return $this->create($user, ExamMode::Practice, $questionIds->shuffle(), [
            'title' => $title ?? ($names->count() <= 2 ? $names->join(' dan ') : "Latihan {$names->count()} submateri"),
            'duration_seconds' => null,
            'passing_grade' => null,
            'sections' => $categories->map(fn ($category) => $this->section($category, config('cpns.practice_scoring')))->all(),
        ]);
    }

    /**
     * Soal per submateri: yang paling jarang dikerjakan peserta didahulukan, sisanya acak.
     *
     * @param  Collection<int, int>  $counts  [subcategory_id => jumlah]
     * @return Collection<int, Collection<int, object{id: int, subcategory_id: int, rank: int}>>
     */
    private function rank(User $user, Collection $counts, ?int $year, ?Difficulty $difficulty = null): Collection
    {
        $seen = DB::table('exam_answers')->join('exam_sessions', 'exam_sessions.id', '=', 'exam_answers.exam_session_id')
            ->where('exam_sessions.user_id', $user->id)
            ->groupBy('question_id')->select('question_id', DB::raw('count(*) as times'));

        $ranked = Question::inBank()->ofPattern($year)
            ->leftJoinSub($seen, 'seen', 'seen.question_id', '=', 'questions.id')
            ->whereIn('subcategory_id', $counts->keys())
            ->when($difficulty, fn ($query) => $query->where('difficulty', $difficulty))
            ->select('questions.id', 'subcategory_id')
            ->selectRaw('row_number() over (partition by subcategory_id order by coalesce(seen.times, 0), random()) as rank');

        return DB::query()->fromSub($ranked, 'ranked')->where('rank', '<=', $counts->max() ?? 0)->orderBy('rank')->get()->groupBy('subcategory_id');
    }

    private function section(Category $category, array $scores): array
    {
        return ['category_id' => $category->id, 'code' => $category->code, 'name' => $category->name, 'scoring_method' => $category->scoring_method->value, ...$scores];
    }

    private function create(User $user, ExamMode $mode, Collection $questionIds, array $config, ?ExamPackage $package = null): ExamSession
    {
        return DB::transaction(function () use ($user, $mode, $questionIds, $config, $package) {
            // Kunci dulu, baru baca opsi: editor yang sedang mengganti opsi soal ini harus selesai lebih dulu.
            $available = Question::availableTo($user)->whereKey($questionIds)->orderBy('id')->lock('for key share')->pluck('id');
            if ($available->count() < $questionIds->count()) {
                throw new ApiException('questions_changed', 409, 'Bank soal baru saja diperbarui. Coba mulai lagi.');
            }
            $options = DB::table('question_options')->whereIn('question_id', $questionIds)->orderBy('position')->get(['id', 'question_id'])->groupBy('question_id');

            $now = now();
            $session = $user->examSessions()->create([
                'exam_package_id' => $package?->id,
                'mode' => $mode,
                'config' => $config,
                'started_at' => $now,
                'ends_at' => $config['duration_seconds'] ? $now->copy()->addSeconds($config['duration_seconds']) : null,
            ]);

            DB::table('exam_answers')->insert($questionIds->values()->map(function ($id, $index) use ($session, $options, $package) {
                $order = $options[$id]->pluck('id');

                return [
                    'exam_session_id' => $session->id,
                    'question_id' => $id,
                    'position' => $index + 1,
                    'option_order' => ($package?->shuffle_options ?? true ? $order->shuffle() : $order)->values()->toJson(),
                ];
            })->all());

            return $session;
        });
    }
}
