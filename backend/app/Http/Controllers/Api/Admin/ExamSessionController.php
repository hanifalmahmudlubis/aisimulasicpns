<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ExamMode;
use App\Enums\FinishReason;
use App\Enums\SessionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ActiveSessionResource;
use App\Http\Resources\Admin\ResultRowResource;
use App\Models\AuditLog;
use App\Models\ExamSession;
use App\Services\Exam\FinishSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ExamSessionController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['per_page' => ['integer', 'between:1,100']]);

        return ActiveSessionResource::collection(ExamSession::active()->exams()->with('user:id,name')
            ->withCount(['answers as total', 'answers as answered' => fn ($query) => $query->whereNotNull('question_option_id')])
            ->latest('started_at')->orderBy('id')->paginate($data['per_page'] ?? 50));
    }

    public function finish(ExamSession $session, FinishSession $finish): JsonResponse
    {
        abort_if($session->mode === ExamMode::Practice, 404);

        $result = $finish->handle($session, FinishReason::Admin);
        // Sesi yang sudah selesai lebih dulu tidak dicatat sebagai tindakan admin.
        if ($session->status !== SessionStatus::Finished) {
            AuditLog::record('exam_session.finished', $session);
        }

        return (new ResultRowResource($result->load(ResultRowResource::RELATIONS)))->response()->setStatusCode(200);
    }
}
