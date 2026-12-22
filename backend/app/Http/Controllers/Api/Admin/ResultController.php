<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\ExamMode;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ResultRowResource;
use App\Models\Category;
use App\Models\ExamResult;
use App\Models\ExamResultSection;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ResultController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate(['per_page' => ['integer', 'between:1,100']]);

        return ResultRowResource::collection($this->filtered($request)->latest('finished_at')->latest('id')->paginate($data['per_page'] ?? 20));
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filtered($request);
        $categories = Category::whereIn('id', ExamResultSection::select('category_id'))->orderBy('position')->orderBy('id')->pluck('code', 'id');

        return response()->streamDownload(function () use ($query, $categories) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\u{FEFF}"); // Tanpa BOM, Excel salah membaca huruf beraksen.
            $this->writeRow($out, ['Nama', 'Email', 'Paket', 'Mode', ...$categories->values(), 'Total', 'Nilai maksimum', 'Status', 'Durasi (menit)', 'Selesai']);

            foreach ($query->lazyByIdDesc(500) as $result) {
                $scores = $result->sections->pluck('score', 'category_id');
                $this->writeRow($out, [
                    $result->user->name,
                    $result->user->email,
                    $result->session->config['title'],
                    $result->mode === ExamMode::Pressure ? 'Tekanan ujian' : 'Simulasi',
                    ...$categories->keys()->map(fn ($id) => $scores->get($id)),
                    $result->total_score,
                    $result->max_score,
                    match ($result->passed) {
                        true => 'Memenuhi', false => 'Belum memenuhi', null => ''
                    },
                    round($result->duration_seconds / 60, 1),
                    $result->finished_at->timezone(config('app.timezone'))->format('Y-m-d H:i:s'),
                ]);
            }
            fclose($out);
        }, 'hasil-ujian-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtered(Request $request): Builder
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'package_id' => ['nullable', 'integer'],
            'passed' => ['nullable', Rule::in(['0', '1', 'false', 'true'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);
        $day = fn (string $date) => CarbonImmutable::parse($date, config('app.timezone'));

        return ExamResult::exams()->with(ResultRowResource::RELATIONS)
            ->when($data['search'] ?? null, function ($query, $search) {
                $like = '%'.addcslashes($search, '%_\\').'%';
                $query->whereHas('user', fn ($q) => $q->where(fn ($user) => $user->whereLike('name', $like)->orWhereLike('email', $like)));
            })
            ->when($data['package_id'] ?? null, fn ($query, $id) => $query->where('exam_package_id', $id))
            ->when(isset($data['passed']), fn ($query) => $query->where('passed', $request->boolean('passed')))
            ->when($data['from'] ?? null, fn ($query, $from) => $query->where('finished_at', '>=', $day($from)))
            ->when($data['to'] ?? null, fn ($query, $to) => $query->where('finished_at', '<', $day($to)->addDay()));
    }

    /** Nama buatan peserta seperti "=HYPERLINK(...)" tidak boleh dijalankan sebagai rumus. */
    private function writeRow($out, array $cells): void
    {
        fputcsv($out, array_map(fn ($cell) => is_string($cell) && preg_match('/^[=+\-@\t\r]/', $cell) ? "'$cell" : $cell, $cells), escape: '');
    }
}
