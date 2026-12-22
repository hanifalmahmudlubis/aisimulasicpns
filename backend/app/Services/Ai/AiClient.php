<?php

namespace App\Services\Ai;

use Anthropic\Client;
use Anthropic\Core\Exceptions\APIException;
use App\Exceptions\ApiException as AppException;
use GuzzleHttp\Client as HttpClient;
use Illuminate\Support\Facades\Log;

/** Satu-satunya tempat yang berbicara dengan penyedia AI. Ganti kelas ini bila penyedianya berganti. */
class AiClient
{
    private const MAX_TOKENS = 16000;

    /** Termasuk token berpikir; jawabannya sendiri dibatasi 180 kata oleh instruksi. */
    private const MAX_REPLY_TOKENS = 4000;

    /** @param  array  $http  opsi Guzzle tambahan, dipakai tes untuk memalsukan jaringan */
    public function __construct(private array $http = []) {}

    public function isEnabled(): bool
    {
        return filled(config('cpns.ai.api_key'));
    }

    public function assertEnabled(): void
    {
        if (! $this->isEnabled()) {
            throw $this->unavailable('ANTHROPIC_API_KEY belum diisi.');
        }
    }

    /** @param  list<array{role: string, content: string}>  $messages */
    public function reply(string $system, array $messages): AiReply
    {
        return $this->send($system, $messages, ['effort' => 'low'], 90, self::MAX_REPLY_TOKENS);
    }

    /** Jawaban JSON menurut skema. Isinya tetap wajib diperiksa pemanggil. */
    public function json(string $system, string $prompt, array $schema, string $effort = 'low', int $timeout = 90): array
    {
        $reply = $this->send($system, [['role' => 'user', 'content' => $prompt]], [
            'effort' => $effort, 'format' => ['type' => 'json_schema', 'schema' => $schema],
        ], $timeout);

        return json_decode($reply->text, true) ?? throw $this->unavailable('Jawaban AI bukan JSON yang sah.');
    }

    private function send(string $system, array $messages, array $output, int $timeout, int $maxTokens = self::MAX_TOKENS): AiReply
    {
        $this->assertEnabled();

        try {
            // `fallbacks`: bila model menolak karena alasan kebijakan, penyedia mencoba model cadangannya sendiri.
            $message = (new Client(apiKey: config('cpns.ai.api_key')))->beta->messages->create(
                maxTokens: $maxTokens,
                messages: $messages,
                model: config('cpns.ai.model'),
                cacheControl: ['type' => 'ephemeral'],
                fallbacks: 'default',
                outputConfig: $output,
                system: $system,
                betas: ['server-side-fallback-2026-07-01'],
                requestOptions: ['transporter' => new HttpClient(['timeout' => $timeout, ...$this->http]), 'maxRetries' => 1],
            );
        } catch (APIException $e) {
            throw $this->unavailable($e->getMessage());
        }

        $text = '';
        foreach ($message->content as $block) {
            $text .= $block->type === 'text' ? $block->text : '';
        }

        // Termasuk menolak, terpotong, dan gagal memenuhi skema: semuanya tidak layak ditampilkan.
        if ($message->stopReason !== 'end_turn' || trim($text) === '') {
            throw $this->unavailable("Berhenti karena {$message->stopReason}.");
        }

        $usage = $message->usage;

        return new AiReply(trim($text), $usage->inputTokens + ($usage->cacheCreationInputTokens ?? 0) + ($usage->cacheReadInputTokens ?? 0), $usage->outputTokens);
    }

    private function unavailable(string $reason): AppException
    {
        Log::warning('Layanan AI gagal', ['reason' => $reason]);

        return new AppException('ai_unavailable', 503, 'Layanan AI sedang tidak tersedia. Coba lagi beberapa saat lagi.');
    }
}
