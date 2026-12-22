<?php

namespace App\Http\Controllers\Api;

use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Http\Resources\GenerationResource;
use App\Jobs\GenerateQuestions;
use App\Models\AiGeneration;
use App\Models\AiMessage;
use App\Models\ExamAnswer;
use App\Models\ExamSession;
use App\Models\Setting;
use App\Services\Ai\AiClient;
use App\Services\Ai\QuestionTutor;
use App\Services\Ai\ResultInsight;
use App\Services\Exam\ExamGate;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Semua fitur AI peserta. Setiap metode melewati ExamGate: AI hanya terbuka setelah tes selesai. */
class AiController extends Controller
{
    public function __construct(private ExamGate $gate) {}

    public function discussion(Request $request, ExamSession $session, int $position, QuestionTutor $tutor): JsonResponse
    {
        $answer = $this->answer($request, $session, $position);

        return response()->json(['data' => [
            'messages' => $answer->messages->map($this->message(...)),
            'remaining_today' => $tutor->remainingToday($request->user()),
        ]]);
    }

    public function ask(Request $request, ExamSession $session, int $position, QuestionTutor $tutor): JsonResponse
    {
        $data = $request->validate(['message' => ['required', 'string', 'max:1000']]);

        return response()->json(['data' => $this->message($tutor->ask($this->answer($request, $session, $position), $request->user(), $data['message']))], 201);
    }

    public function similar(Request $request, ExamSession $session, int $position, AiClient $ai): JsonResponse
    {
        $data = $request->validate(['count' => ['required', 'integer', 'between:1,5']]);
        $question = $this->answer($request, $session, $position)->question->load('subcategory');
        $user = $request->user();

        if ($question->subcategory->requires_image) {
            throw new ApiException('unsupported', 422, 'Soal bergambar belum bisa dibuat AI.');
        }
        if (! $ai->isEnabled()) {
            throw new ApiException('ai_unavailable', 503, 'Layanan AI sedang tidak tersedia. Coba lagi nanti.');
        }
        if (AiGeneration::where('user_id', $user->id)->where('audience', AiGeneration::PRACTICE)->where('created_at', '>=', today())->count() >= Setting::get('ai_daily_generations')) {
            throw new ApiException('ai_quota', 429, 'Batas pembuatan soal hari ini sudah habis. Kembali lagi besok.');
        }

        $generation = AiGeneration::create([
            'user_id' => $user->id, 'source_question_id' => $question->id, 'subcategory_id' => $question->subcategory_id,
            'difficulty' => $question->difficulty, 'count' => $data['count'], 'audience' => AiGeneration::PRACTICE,
        ]);
        GenerateQuestions::dispatch($generation);

        return (new GenerationResource($generation->refresh()->load('subcategory')))->response()->setStatusCode(202);
    }

    public function generation(Request $request, int $id): GenerationResource
    {
        return new GenerationResource(AiGeneration::with('subcategory')->where('user_id', $request->user()->id)->findOrFail($id));
    }

    public function insight(Request $request, ExamSession $session, ResultInsight $insight): JsonResponse
    {
        $this->gate->assertFinished($session);
        $this->gate->assertNoActiveExam($request->user());
        $result = $insight->for($session->result()->with(['sections', 'session', 'user'])->firstOrFail());

        return response()->json(['data' => $result->only(['insight', 'insight_at'])]);
    }

    private function answer(Request $request, ExamSession $session, int $position): ExamAnswer
    {
        $this->gate->assertFinished($session);
        $this->gate->assertNoActiveExam($request->user());
        $answer = $session->answers()->where('position', $position)->firstOrFail();
        $this->gate->assertNotInActivePractice($request->user(), $answer->question_id);

        return $answer;
    }

    private function message(AiMessage $message): array
    {
        return $message->only(['id', 'role', 'content', 'created_at']);
    }
}
