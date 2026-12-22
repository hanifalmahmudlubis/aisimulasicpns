<?php

namespace App\Console\Commands;

use App\Enums\FinishReason;
use App\Enums\SessionStatus;
use App\Models\ExamSession;
use App\Services\Exam\FinishSession;
use Illuminate\Console\Command;
use Throwable;

class FinishExpiredSessions extends Command
{
    protected $signature = 'exams:finish-expired';

    protected $description = 'Menilai ujian yang waktunya sudah habis';

    public function handle(FinishSession $finish): int
    {
        $expired = ExamSession::where('status', SessionStatus::InProgress)
            ->where('ends_at', '<', now()->subSeconds(config('cpns.grace_seconds')))->get();

        foreach ($expired as $session) {
            try {
                $finish->handle($session, FinishReason::Timeout);
            } catch (Throwable $e) {
                report($e); // Satu sesi bermasalah tidak boleh menahan yang lain.
            }
        }

        $this->info("{$expired->count()} sesi ditutup.");

        return self::SUCCESS;
    }
}
