<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\QuestionImportResource;
use App\Jobs\ImportQuestions;
use App\Models\QuestionImport;
use App\Services\Questions\QuestionSheet;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class QuestionImportController extends Controller
{
    private const XLSX = 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['per_page' => ['integer', 'between:1,100']]);

        return QuestionImportResource::collection(QuestionImport::with('user:id,name')->latest('id')->paginate($data['per_page'] ?? 20));
    }

    public function store(Request $request): JsonResponse
    {
        // Sebagian aplikasi menulis .xlsx yang hanya dikenali sebagai zip. Isinya tetap diperiksa saat dibaca.
        $request->validate(['file' => ['required', 'file', 'max:5120', 'extensions:xlsx', 'mimetypes:'.self::XLSX.',application/zip,application/octet-stream']], attributes: ['file' => 'berkas']);

        $file = $request->file('file');
        $path = $file->store('imports', 'local');
        abort_if($path === false, 500, 'Berkas gagal disimpan.');

        $import = QuestionImport::create([
            'user_id' => $request->user()->id, 'filename' => mb_substr($file->getClientOriginalName(), 0, 255), 'path' => $path,
        ]);
        ImportQuestions::dispatch($import);

        return (new QuestionImportResource($import->refresh()->load('user:id,name')))->response()->setStatusCode(202);
    }

    public function template(QuestionSheet $sheet): StreamedResponse
    {
        return response()->streamDownload(fn () => $sheet->writeTemplate('php://output'), 'templat-impor-soal.xlsx', ['Content-Type' => self::XLSX]);
    }
}
