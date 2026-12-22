<?php

namespace App\Http\Controllers\Api;

use App\Enums\Difficulty;
use App\Enums\ExamMode;
use App\Enums\FinishReason;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\AttemptResource;
use App\Http\Resources\ResultResource;
use App\Http\Resources\ReviewResource;
use App\Http\Resources\SessionRowResource;
use App\Models\AiGeneration;
use App\Models\ExamPackage;
use App\Models\ExamSession;
use App\Models\PassingGrade;
use App\Services\Exam\ExamGate;
use App\Services\Exam\FinishSession;
use App\Services\Exam\PauseSession;
use App\Services\Exam\SaveAnswer;
use App\Services\Exam\StartSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class ExamSessionController extends Controller
{
    public function __construct(private FinishSession $finish) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['mode' => [Rule::enum(ExamMode::class)], 'per_page' => ['integer', 'between:1,100']]);

        return SessionRowResource::collection($request->user()->examSessions()->with('result')
            ->when($data['mode'] ?? null, fn ($query, $mode) => $query->where('mode', $mode))
            ->latest('started_at')->paginate($data['per_page'] ?? 15));
    }

    public function active(Request $request): JsonResponse
    {
        $session = $this->finish->activeExamOf($request->user())?->load('result');

        return response()->json(['data' => $session ? new SessionRowResource($session) : null]);
    }

    public function store(Request $request, StartSession $start): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', Rule::in([ExamMode::Tryout->value, ExamMode::Pressure->value])],
            'package' => ['required', 'string'],
            'passing_grade_id' => ['nullable', 'integer', 'exists:passing_grades,id'],
        ]);
        $package = ExamPackage::withStructure()->where('is_published', true)->where('slug', $data['package'])->firstOrFail();
        $gradeId = $data['passing_grade_id'] ?? $request->user()->default_passing_grade_id;
        // Pilihan di profil bisa berasal dari jenis ujian lain; saat itu dipakai ambang batas bawaan.
        $grades = PassingGrade::with('items')->where('exam_type_id', $package->exam_type_id)->get();
        $grade = $grades->find($gradeId) ?? $grades->firstWhere('is_default', true);

        return $this->attempt($start->exam($request->user(), $package, ExamMode::from($data['mode']), $grade));
    }

    public function practice(Request $request, StartSession $start): JsonResponse
    {
        $data = $request->validate([
            'ai_generation_id' => ['integer'],
            'subcategory_ids' => ['required_without:ai_generation_id', 'array', 'min:1'],
            'subcategory_ids.*' => ['integer', 'exists:subcategories,id'],
            'count' => ['required_without:ai_generation_id', 'integer', 'between:5,50'],
            'difficulty' => ['nullable', Rule::enum(Difficulty::class)],
            'pattern_year' => ['nullable', 'integer', 'between:0,9999'],
        ]);
        $user = $request->user();

        return $this->attempt(isset($data['ai_generation_id'])
            ? $start->similar($user, AiGeneration::where('user_id', $user->id)->where('audience', AiGeneration::PRACTICE)->findOrFail($data['ai_generation_id']))
            : $start->practice($user, $data['subcategory_ids'], $data['count'], Difficulty::tryFrom($data['difficulty'] ?? ''), $data['pattern_year'] ?? null));
    }

    public function show(ExamSession $session, ExamGate $gate): AttemptResource
    {
        // Latihan memuat kunci soal yang sudah dijawab.
        if ($session->mode === ExamMode::Practice && $session->status !== SessionStatus::Finished) {
            $gate->assertNoActiveExam($session->user);
        }

        return new AttemptResource($this->finish->ifExpired($session));
    }

    public function answer(Request $request, ExamSession $session, int $position, SaveAnswer $save): JsonResponse
    {
        $answer = $save->handle($session, $position, $request->validate([
            'option_id' => ['present', 'nullable', 'integer'],
            'is_flagged' => ['required', 'boolean:strict'],
            'revision' => ['required', 'integer', 'min:1', 'max:1000000'],
            'seconds_spent' => ['required', 'integer', 'between:0,7200'],
        ]));

        return response()->json(['data' => [
            'position' => $answer->position,
            'selected_option_id' => $answer->question_option_id,
            'is_flagged' => $answer->is_flagged,
            'revision' => $answer->revision,
            'feedback' => $session->mode === ExamMode::Practice && $answer->question_option_id
                ? AttemptResource::feedback([$answer->question_id])[$answer->question_id]
                : null,
        ]]);
    }

    public function pause(ExamSession $session, PauseSession $pause): AttemptResource
    {
        return new AttemptResource($pause->pause($session));
    }

    public function resume(ExamSession $session, PauseSession $pause): AttemptResource
    {
        return new AttemptResource($pause->resume($session));
    }

    public function focusLoss(ExamSession $session): Response
    {
        ExamSession::whereKey($session->id)->where('mode', ExamMode::Pressure)->where('status', SessionStatus::InProgress)->increment('focus_losses');

        return response()->noContent();
    }

    public function submit(ExamSession $session): ResultResource
    {
        return $this->resultOf($this->finish->handle($session, FinishReason::Submitted)->exam_session_id);
    }

    public function result(ExamSession $session, ExamGate $gate): ResultResource
    {
        $gate->assertFinished($session);

        return $this->resultOf($session->id);
    }

    public function review(Request $request, ExamSession $session, ExamGate $gate): AnonymousResourceCollection
    {
        $gate->assertFinished($session);
        $gate->assertNoActiveExam($request->user());

        return ReviewResource::collection($session->answers()
            ->with(['selectedOption', 'question.options', 'question.subcategory.category'])->get());
    }

    private function attempt(ExamSession $session): JsonResponse
    {
        return (new AttemptResource($session))->response()->setStatusCode($session->wasRecentlyCreated ? 201 : 200);
    }

    private function resultOf(string $sessionId): ResultResource
    {
        return new ResultResource(ExamSession::findOrFail($sessionId)->result()->with(['sections', 'session'])->firstOrFail());
    }
}
