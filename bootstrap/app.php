<?php

use App\Http\Middleware\CatatAktivitasPengguna;
use App\Http\Middleware\CatatKunjunganWeb;
use App\Http\Middleware\CekKunciHalamanPublik;
use App\Http\Middleware\EnsureAccountActive;
use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->redirectUsersTo(fn (Request $request): string => route($request->user()->dashboardRouteName()));
        $middleware->web(append: [
            SecurityHeadersMiddleware::class,
            CatatAktivitasPengguna::class,
            CatatKunjunganWeb::class,
        ]);
        $middleware->api(append: [
            SecurityHeadersMiddleware::class,
        ]);
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'akun.aktif' => EnsureAccountActive::class,
            'kunci.halaman' => CekKunciHalamanPublik::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if (! $request->is('api/*')) {
                return $response;
            }

            $status = $response->getStatusCode();
            $errors = $exception instanceof ValidationException
                ? $exception->errors()
                : null;
            $message = match (true) {
                $status === 401 => 'Sesi Jebolin telah berakhir. Silakan masuk kembali.',
                $status === 422 => 'Isian belum sesuai ketentuan. Periksa kolom yang ditandai.',
                $status === 429 => 'Batas percobaan akses tercapai. Tunggu sebentar sebelum mencoba kembali.',
                $status >= 500 => 'Server Jebolin belum dapat memproses permintaan. Coba beberapa saat lagi.',
                $status === 404 => 'Data yang diminta tidak ditemukan atau tidak dapat diakses oleh akun Anda.',
                $status === 403 => $exception->getMessage() ?: 'Akun Anda tidak diizinkan mengakses endpoint ini.',
                default => 'Permintaan API gagal diproses.',
            };

            $headers = $response->headers->all();
            unset($headers['content-type'], $headers['content-length']);

            return response()->json([
                'success' => false,
                'message' => $message,
                'data' => null,
                'errors' => $errors,
            ], $status, $headers);
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
