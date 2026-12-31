<?php

namespace App\Http\Middleware;

use App\Models\LogAktivitas;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CatatAktivitasPengguna
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $route = $request->route()?->getName();

        if (
            ! $request->user()
            || ! $route
            || ! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            || ! preg_match('/^(dashboard|ujian|buku-kesalahan|kredit|akun|admin|pembayaran|soal)\./', $route)
            || $route === 'ujian.simpan-jawaban'
            || $request->attributes->get('aktivitas_dicatat')
        ) {
            return $response;
        }

        $isError = $response->getStatusCode() >= 400
            || ($request->hasSession() && $request->session()->hasAny(['errors', 'galat']));

        $bagian = explode('.', $route);
        $objekTipe = $bagian[0] ?? 'sistem';

        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => str_replace('.', '_', $route),
            'objek_tipe' => $objekTipe,
            'objek_id' => null,
            'ringkasan_json' => [
                'method' => $request->method(),
                'route' => $route,
                'path' => $request->path(),
                'http_status' => $response->getStatusCode(),
                'status' => $isError ? 'error' : 'berhasil',
            ],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return $response;
    }
}
