<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use RuntimeException;

/** Kesalahan yang perlu dibedakan klien lewat `code`. */
class ApiException extends RuntimeException
{
    public function __construct(public readonly string $errorCode, public readonly int $status, string $message)
    {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return response()->json(['message' => $this->getMessage(), 'code' => $this->errorCode], $this->status);
    }

    public function report(): bool
    {
        return true; // Sudah ditangani, tidak perlu masuk log.
    }
}
