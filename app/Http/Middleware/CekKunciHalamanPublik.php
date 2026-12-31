<?php

namespace App\Http\Middleware;

use App\Services\Keamanan\KunciHalamanService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CekKunciHalamanPublik
{
    public function __construct(
        private readonly KunciHalamanService $kunciHalamanService,
    ) {}

    public function handle(Request $request, Closure $next, string $kunci): Response
    {
        $kunciAktif = $kunci === 'jalur'
            ? 'jalur_'.strtolower((string) $request->route('slug'))
            : $kunci;

        $detail = $this->kunciHalamanService->ambilDetail($kunciAktif);
        if (! $detail || ! $detail['terkunci']) {
            return $next($request);
        }

        // Admin IT tetap boleh mempratinjau halaman yang dikunci dengan ?preview=1
        if ($request->boolean('preview') && $request->user()?->isAdminIt()) {
            return $next($request);
        }

        return response()->view('publik.halaman-terkunci', [
            'halaman' => $detail,
        ], 200);
    }
}
