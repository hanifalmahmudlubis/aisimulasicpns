<?php

use App\Http\Middleware\EnsureAccountActive;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();
        $middleware->alias(['active' => EnsureAccountActive::class]);
        $middleware->redirectGuestsTo(fn () => null);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->render(fn (AuthenticationException $e, Request $request) => $request->is('api/*')
            ? response()->json(['message' => 'Silakan masuk terlebih dahulu.', 'code' => 'unauthenticated'], 401)
            : null);
        // Pesan bawaan kerangka berbahasa Inggris dan menyebut nama kelas model.
        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            $message = [
                403 => 'Anda tidak berhak melakukan ini.',
                404 => 'Data tidak ditemukan.',
                405 => 'Metode permintaan tidak didukung.',
                413 => 'Berkas terlalu besar.',
                419 => 'Halaman sudah kedaluwarsa. Muat ulang lalu coba lagi.',
                429 => 'Terlalu banyak permintaan. Tunggu sebentar lalu coba lagi.',
            ][$e->getStatusCode()] ?? null;

            return $message && $request->is('api/*') ? response()->json(['message' => $message], $e->getStatusCode(), $e->getHeaders()) : null;
        });
    })->create();
