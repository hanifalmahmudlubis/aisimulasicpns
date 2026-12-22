<?php

namespace App\Services\Ai;

use App\Exceptions\ApiException;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

/**
 * Jatah AI harian per orang dan per fitur. Dihitung sebelum AI dipanggil, jadi permintaan yang gagal
 * atau dikirim bersamaan tetap terhitung: tagihan penyedia muncul di kedua keadaan itu.
 */
class AiQuota
{
    /** Batas penulisan bank soal oleh pengelola. */
    private const BANK_LIMIT = 50;

    /** Lebih lama daripada satu panggilan beserta pengulangannya di AiClient. */
    private const LOCK_SECONDS = 200;

    public function remaining(User $user, string $feature): int
    {
        return max(0, $this->limit($feature) - (int) Cache::get($this->key($user, $feature)));
    }

    public function take(User $user, string $feature): void
    {
        $key = $this->key($user, $feature);
        Cache::add($key, 0, now()->addDay());

        if (Cache::increment($key) > $this->limit($feature)) {
            Cache::decrement($key);

            throw new ApiException('ai_quota', 429, 'Batas penggunaan AI hari ini sudah habis. Kembali lagi besok.');
        }
    }

    /**
     * Untuk panggilan yang ditunggu peserta. Satu orang hanya boleh menahan satu proses PHP.
     *
     * @template T
     *
     * @param  callable(): T  $call
     * @return T
     */
    public function wait(User $user, string $feature, callable $call): mixed
    {
        $lock = Cache::lock("ai-ditunggu:$user->id", self::LOCK_SECONDS);
        if (! $lock->get()) {
            throw new ApiException('ai_busy', 429, 'AI masih mengerjakan permintaan Anda sebelumnya. Tunggu sebentar.');
        }

        try {
            $this->take($user, $feature);

            return $call();
        } finally {
            $lock->release();
        }
    }

    private function limit(string $feature): int
    {
        return match ($feature) {
            'discussion' => Setting::get('ai_daily_messages'),
            'bank' => self::BANK_LIMIT,
            'similar', 'plan', 'insight' => Setting::get('ai_daily_generations'),
        };
    }

    private function key(User $user, string $feature): string
    {
        return "ai:$feature:$user->id:".today()->toDateString();
    }
}
