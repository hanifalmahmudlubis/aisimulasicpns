<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\Difficulty;
use App\Enums\QuestionOrigin;
use App\Enums\QuestionStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\QuestionResource;
use App\Models\Question;
use App\Services\Questions\QuestionWorkflow;
use App\Services\Questions\QuestionWriter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class QuestionController extends Controller
{
    private const FIELDS = ['subcategory_id', 'difficulty', 'pattern_year', 'content', 'image_path', 'explanation', 'source', 'license', 'options'];

    public function __construct(private QuestionWriter $writer, private QuestionWorkflow $workflow) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::enum(QuestionStatus::class)],
            'category_id' => ['nullable', 'integer'],
            'subcategory_id' => ['nullable', 'integer'],
            'difficulty' => ['nullable', Rule::enum(Difficulty::class)],
            'pattern_year' => ['nullable', 'integer', 'between:0,9999'],
            'origin' => ['nullable', Rule::enum(QuestionOrigin::class)],
            'per_page' => ['integer', 'between:1,100'],
        ]);

        return QuestionResource::collection(Question::with(QuestionResource::RELATIONS)->withCount('answers')
            // Soal privat peserta hanya terlihat selama menunggu tinjauan.
            ->where(fn ($query) => $query->whereNull('owner_id')->orWhere('status', QuestionStatus::InReview))
            ->when($data['search'] ?? null, fn ($query, $search) => $query->whereLike('content', '%'.addcslashes($search, '%_\\').'%'))
            ->when($data['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($data['category_id'] ?? null, fn ($query, $id) => $query->whereRelation('subcategory', 'category_id', $id))
            ->when($data['subcategory_id'] ?? null, fn ($query, $id) => $query->where('subcategory_id', $id))
            ->when($data['difficulty'] ?? null, fn ($query, $difficulty) => $query->where('difficulty', $difficulty))
            ->when($data['pattern_year'] ?? null, fn ($query, $year) => $query->where('pattern_year', $year))
            ->when($data['origin'] ?? null, fn ($query, $origin) => $query->where('origin', $origin))
            ->latest('id')->paginate($data['per_page'] ?? 20));
    }

    public function show(Question $question): QuestionResource
    {
        abort_if($question->owner_id !== null && $question->status !== QuestionStatus::InReview, 404);

        return $this->respond($question);
    }

    public function similar(Request $request): JsonResponse
    {
        $data = $request->validate(['content' => ['required', 'string', 'max:5000'], 'except_id' => ['nullable', 'integer']]);

        return response()->json(['data' => $this->writer->similar($data['content'], $data['except_id'] ?? null)->map(fn ($question) => [
            'id' => $question->id, 'content' => $question->content, 'similarity' => round((float) $question->similarity, 2),
        ])]);
    }

    public function store(Request $request): QuestionResource
    {
        return $this->respond($this->writer->create($request->only(self::FIELDS), QuestionOrigin::Manual, QuestionStatus::Draft, $request->user()));
    }

    public function update(Request $request, Question $question): QuestionResource
    {
        $this->assertShared($question);

        return $this->respond($this->writer->update($question, $request->only(self::FIELDS), $request->user()));
    }

    public function destroy(Question $question): Response
    {
        $this->assertShared($question);
        $question->delete();

        return response()->noContent();
    }

    public function submit(Question $question): QuestionResource
    {
        $this->assertShared($question);

        return $this->respond($this->workflow->submit($question));
    }

    public function review(Request $request, Question $question): QuestionResource
    {
        $data = $request->validate([
            'decision' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['nullable', 'string', 'max:1000', 'required_if:decision,reject'],
            'version' => ['required', 'string'],
        ], attributes: ['note' => 'catatan']);

        return $this->respond($this->workflow->review($question, $request->user(), $data['decision'] === 'approve', $data['note'] ?? null, $data['version']));
    }

    public function archive(Question $question): QuestionResource
    {
        $this->assertShared($question);

        return $this->respond($this->workflow->archive($question));
    }

    public function image(Request $request): JsonResponse
    {
        // `mimes` dan `dimensions` membaca isi berkas, bukan nama atau tipe yang dikirim peramban.
        $request->validate(['image' => ['required', 'file', 'max:2048', 'mimes:png,jpg,jpeg,webp', 'dimensions:max_width=4000,max_height=4000']], attributes: ['image' => 'gambar']);

        $path = $request->file('image')->store('questions', 'public');
        abort_if($path === false, 500, 'Gambar gagal disimpan.');

        return response()->json(['data' => ['path' => $path, 'url' => Storage::disk('public')->url($path)]], 201);
    }

    /** Soal privat hanya bisa ditinjau, tidak bisa diubah pengelola. */
    private function assertShared(Question $question): void
    {
        abort_if($question->owner_id !== null, 404);
    }

    private function respond(Question $question): QuestionResource
    {
        return new QuestionResource($question->refresh()->load(QuestionResource::RELATIONS)->loadCount('answers'));
    }
}
