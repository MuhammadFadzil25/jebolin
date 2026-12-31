<?php

namespace App\Http\Middleware;

use App\Models\KunjunganWeb;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class CatatKunjunganWeb
{
    /**
     * @var list<string>
     */
    private const CTA_PATHS = [
        'daftar',
        'masuk',
        'cpns',
        'bumn',
        'pppk',
        'kedinasan',
        'utbk',
        'paket-tryout',
        'produk',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            if ($request->method() !== 'GET' || $response->getStatusCode() >= 400 || $request->expectsJson()) {
                return $response;
            }

            $path = ltrim($request->path(), '/');
            if (
                str_starts_with($path, 'admin')
                || str_starts_with($path, 'api/')
                || str_starts_with($path, 'build/')
                || str_starts_with($path, 'images/')
                || str_starts_with($path, 'uploads/')
                || $path === 'up'
                || $path === 'favicon.ico'
            ) {
                return $response;
            }

            $refererRaw = (string) $request->headers->get('referer', '');
            $refererHost = null;
            $refererUrl = null;
            if ($refererRaw !== '') {
                $parsedHost = parse_url($refererRaw, PHP_URL_HOST);
                if (is_string($parsedHost) && $parsedHost !== '' && strcasecmp($parsedHost, $request->getHost()) !== 0) {
                    $refererHost = mb_substr(strtolower($parsedHost), 0, 180);
                    $refererUrl = mb_substr($refererRaw, 0, 500);
                }
            }

            $ua = (string) $request->userAgent();
            $uaLower = strtolower($ua);
            $perangkat = match (true) {
                str_contains($uaLower, 'ipad') || str_contains($uaLower, 'tablet') => 'Tablet',
                str_contains($uaLower, 'mobile') || str_contains($uaLower, 'android') || str_contains($uaLower, 'iphone') => 'Mobile',
                default => 'Desktop',
            };

            $normalizedPath = '/'.($path === '' ? '' : $path);
            $isKlikCta = in_array($path, self::CTA_PATHS, true);

            KunjunganWeb::create([
                'ip_address' => mb_substr((string) ($request->ip() ?? '0.0.0.0'), 0, 45),
                'path' => mb_substr($normalizedPath, 0, 255),
                'method' => 'GET',
                'referer_host' => $refererHost,
                'referer_url' => $refererUrl,
                'perangkat' => $perangkat,
                'user_agent' => $ua !== '' ? mb_substr($ua, 0, 255) : null,
                'user_id' => $request->user()?->id,
                'is_klik_cta' => $isKlikCta,
                'dibuat_pada' => now(),
            ]);
        } catch (Throwable) {
            // Jangan ganggu respons pengguna bila pencatatan trafik terkendala
        }

        return $response;
    }
}
