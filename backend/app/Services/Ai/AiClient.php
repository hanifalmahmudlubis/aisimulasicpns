<?php

namespace App\Services\Ai;

use App\Exceptions\ApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/** Satu-satunya tempat yang berbicara dengan penyedia AI (Groq). Ganti kelas ini bila penyedianya berganti. */
class AiClient
{
    private const URL = 'https://api.groq.com/openai/v1/chat/completions';

    private const MAX_TOKENS = 16000;

    /** Termasuk token berpikir; jawabannya sendiri dibatasi 180 kata oleh instruksi. */
    private const MAX_REPLY_TOKENS = 4000;

    /** Detik per percobaan. Dua percobaan harus selesai sebelum fastcgi_read_timeout Nginx (150 detik). */
    private const TIMEOUT = 60;

    /** Batas per menit Groq sering pulih dalam hitungan detik. Lebih lama dari ini peserta tidak perlu menunggu. */
    private const MAX_RETRY_AFTER = 15;

    /** Model sering memakai tanda hubung dan spasi khusus yang tampak sama tetapi menggagalkan pencarian soal. */
    private const PLAIN = ["\u{2010}" => '-', "\u{2011}" => '-', "\u{00A0}" => ' ', "\u{202F}" => ' ', "\u{200B}" => ''];

    public function isEnabled(): bool
    {
        return filled(config('cpns.ai.api_key'));
    }

    public function assertEnabled(): void
    {
        if (! $this->isEnabled()) {
            throw $this->unavailable('GROQ_API_KEY belum diisi.');
        }
    }

    /** @param  list<array{role: string, content: string}>  $messages */
    public function reply(string $system, array $messages): AiReply
    {
        return $this->send($system, $messages, ['reasoning_effort' => 'low', 'max_completion_tokens' => self::MAX_REPLY_TOKENS], self::TIMEOUT);
    }

    /** Jawaban JSON menurut skema. Isinya tetap wajib diperiksa pemanggil. */
    public function json(string $system, string $prompt, array $schema, string $effort = 'low', int $timeout = self::TIMEOUT): array
    {
        $reply = $this->send($system, [['role' => 'user', 'content' => $prompt]], [
            'reasoning_effort' => $effort,
            'max_completion_tokens' => self::MAX_TOKENS,
            'response_format' => ['type' => 'json_schema', 'json_schema' => ['name' => 'jawaban', 'strict' => true, 'schema' => $schema]],
        ], $timeout);

        return json_decode($reply->text, true) ?? throw $this->unavailable('Jawaban AI bukan JSON yang sah.');
    }

    private function send(string $system, array $messages, array $options, int $timeout): AiReply
    {
        $this->assertEnabled();

        try {
            $response = Http::withToken(config('cpns.ai.api_key'))->timeout($timeout)
                ->retry(2, fn (int $attempt, Throwable $e) => 1000 * max(1, $this->retryAfter($e)), fn (Throwable $e) => $this->shouldRetry($e))
                ->post(self::URL, [
                    'model' => config('cpns.ai.model'),
                    'messages' => [['role' => 'system', 'content' => $system], ...$messages],
                    'include_reasoning' => false,
                    ...$options,
                ]);
        } catch (ConnectionException|RequestException $e) {
            throw $this->unavailable($e->getMessage());
        }

        $text = trim(strtr((string) $response->json('choices.0.message.content'), self::PLAIN));
        $reason = $response->json('choices.0.finish_reason');

        // Jawaban terpotong tidak layak ditampilkan.
        if ($reason !== 'stop' || $text === '') {
            throw $this->unavailable("Berhenti karena $reason.");
        }

        return new AiReply($text, (int) $response->json('usage.prompt_tokens'), (int) $response->json('usage.completion_tokens'));
    }

    private function shouldRetry(Throwable $e): bool
    {
        return $e instanceof ConnectionException
            || $e instanceof RequestException && ($e->response->serverError() || $e->response->status() === 429 && $this->retryAfter($e) <= self::MAX_RETRY_AFTER);
    }

    private function retryAfter(Throwable $e): int
    {
        return $e instanceof RequestException ? (int) ceil((float) $e->response->header('retry-after')) : 0;
    }

    private function unavailable(string $reason): ApiException
    {
        Log::warning('Layanan AI gagal', ['reason' => $reason]);

        return new ApiException('ai_unavailable', 503, 'Layanan AI sedang tidak tersedia. Coba lagi beberapa saat lagi.');
    }
}
