<?php

namespace App\Jobs;

use App\Enums\JobStatus;
use App\Exceptions\ApiException;
use App\Models\AiGeneration;
use App\Services\Ai\QuestionGenerator;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class GenerateQuestions implements ShouldQueue
{
    use Queueable;

    /** Diulang otomatis berarti membayar AI dua kali, jadi peminta yang memutuskan. */
    public int $tries = 1;

    public int $timeout = 330;

    public function __construct(public AiGeneration $generation) {}

    public function handle(QuestionGenerator $generator): void
    {
        $this->generation->update(['status' => JobStatus::Processing]);

        try {
            $created = $generator->run($this->generation->load('subcategory.category', 'user'));
        } catch (ApiException $e) {
            $this->finish(0, $e->getMessage());

            return;
        }

        $this->finish($created, $created ? null : 'Tidak ada soal yang lolos pemeriksaan mutu. Coba lagi.');
    }

    public function failed(?Throwable $e): void
    {
        $this->finish(0, 'Terjadi gangguan saat membuat soal. Coba lagi.');
    }

    private function finish(int $created, ?string $error): void
    {
        $this->generation->update(['status' => $error ? JobStatus::Failed : JobStatus::Done, 'created_count' => $created, 'error' => $error]);
    }
}
