<?php

namespace App\Jobs;

use App\Enums\JobStatus;
use App\Enums\QuestionOrigin;
use App\Enums\QuestionStatus;
use App\Enums\ScoringMethod;
use App\Models\QuestionImport;
use App\Models\Subcategory;
use App\Services\Questions\QuestionSheet;
use App\Services\Questions\QuestionWriter;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class ImportQuestions implements ShouldQueue
{
    use Queueable;

    private const MAX_ROWS = 2000;

    private const MAX_MESSAGES = 200;

    private const DIFFICULTIES = ['mudah' => 'easy', 'sedang' => 'medium', 'sulit' => 'hard'];

    public int $tries = 2;

    /** Di bawah `retry_after` antrean Redis (360 detik), agar tidak dijalankan ganda. */
    public int $timeout = 300;

    public function __construct(public QuestionImport $import) {}

    public function handle(QuestionSheet $sheet, QuestionWriter $writer): void
    {
        $started = QuestionImport::whereKey($this->import->id)->where('status', '<>', JobStatus::Done)->update(['status' => JobStatus::Processing]);
        if (! $started) {
            return;
        }

        try {
            $rows = $sheet->read(Storage::disk('local')->path($this->import->path), self::MAX_ROWS);
        } catch (RuntimeException $e) {
            $this->markFailed($e->getMessage());

            return;
        }

        // Satu transaksi: bila worker mati di tengah jalan, pengulangan mulai bersih dan hitungannya tetap benar.
        DB::transaction(function () use ($rows, $writer) {
            $import = QuestionImport::with('user')->lockForUpdate()->findOrFail($this->import->id);
            if ($import->status === JobStatus::Done) {
                return;
            }

            $subcategories = $this->subcategories();
            $imported = 0;
            $errors = [];
            foreach ($rows as $number => $row) {
                try {
                    $writer->create($this->toQuestion($row, $subcategories), QuestionOrigin::Import, QuestionStatus::Draft, $import->user);
                    $imported++;
                } catch (ValidationException $e) {
                    $errors[] = ['row' => $number, 'message' => implode(' ', Arr::flatten($e->errors()))];
                }
            }

            $import->update([
                'status' => JobStatus::Done,
                'total_rows' => count($rows),
                'imported_rows' => $imported,
                'errors' => array_slice($errors, 0, self::MAX_MESSAGES),
            ]);
        });
    }

    public function failed(?Throwable $e): void
    {
        $this->markFailed('Impor berhenti karena kesalahan sistem dan tidak ada soal yang masuk. Coba unggah lagi.');
    }

    private function markFailed(string $message): void
    {
        $this->import->update(['status' => JobStatus::Failed, 'errors' => [['row' => null, 'message' => $message]]]);
    }

    /** @return Collection<string, Subcategory> berkunci "twk/nasionalisme" */
    private function subcategories(): Collection
    {
        return Subcategory::with('category')->whereRelation('category.examType', 'is_active', true)->get()
            ->keyBy(fn ($subcategory) => mb_strtolower("{$subcategory->category->code}/$subcategory->code"));
    }

    private function toQuestion(array $row, Collection $subcategories): array
    {
        $text = fn (string $column) => QuestionSheet::text($row, $column);

        $code = $text('kode_subtes').'/'.$text('kode_submateri');
        $subcategory = $subcategories->get(mb_strtolower($code))
            ?? throw ValidationException::withMessages(['kode_submateri' => "Kode subtes/submateri \"$code\" tidak dikenal."]);

        $weighted = $subcategory->category->scoring_method === ScoringMethod::Weighted;
        $key = mb_strtolower($text('kunci') ?? '');
        if (! $weighted && ! in_array($key, QuestionSheet::LETTERS, true)) {
            throw ValidationException::withMessages(['kunci' => 'Kunci harus A, B, C, D, atau E.']);
        }
        $difficulty = mb_strtolower($text('kesulitan') ?? '');

        return [
            'subcategory_id' => $subcategory->id,
            'difficulty' => self::DIFFICULTIES[$difficulty] ?? $difficulty,
            'pattern_year' => $text('tahun_pola'),
            'content' => $text('soal'),
            'explanation' => $text('pembahasan'),
            'source' => $text('sumber'),
            'license' => $text('lisensi'),
            'options' => array_map(fn ($letter) => [
                'content' => $text("opsi_$letter"),
                'weight' => $weighted ? $text("bobot_$letter") : (int) ($letter === $key),
            ], QuestionSheet::LETTERS),
        ];
    }
}
