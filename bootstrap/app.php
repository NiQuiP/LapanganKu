<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->preventRequestForgery(except: ['payments/midtrans/webhook']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if (! $request->is('api/*') || $response->getStatusCode() < 400) {
                return $response;
            }
            $status = $response->getStatusCode();
            $error = [
                'code' => match ($status) {
                    401 => 'UNAUTHENTICATED', 403 => 'FORBIDDEN', 404 => 'NOT_FOUND', 409 => 'CONFLICT',
                    419 => 'CSRF_EXPIRED', 422 => 'VALIDATION_ERROR', 429 => 'RATE_LIMITED', default => 'REQUEST_FAILED',
                },
                'message' => match ($status) {
                    401 => 'Silakan masuk terlebih dahulu.', 403 => 'Akses ditolak.', 404 => 'Data tidak ditemukan.',
                    419 => 'Sesi formulir berakhir. Muat ulang halaman.', 429 => 'Terlalu banyak percobaan.',
                    409, 422 => $exception instanceof HttpExceptionInterface && $exception->getMessage()
                        ? $exception->getMessage() : 'Periksa kembali data yang dikirim.',
                    default => 'Permintaan tidak dapat diproses.',
                },
            ];
            if ($exception instanceof ValidationException) {
                $error['details'] = $exception->errors();
            }

            return response()->json(['error' => $error], $status)->withHeaders(
                array_intersect_key($response->headers->all(), array_flip(['retry-after', 'x-ratelimit-limit', 'x-ratelimit-remaining']))
            );
        });
    })->create();
