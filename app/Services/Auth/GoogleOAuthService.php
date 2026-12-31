<?php

namespace App\Services\Auth;

use App\Contracts\GoogleOAuthServiceInterface;
use App\DTO\GoogleProfileData;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleOAuthService implements GoogleOAuthServiceInterface
{
    public function buatUrlOtorisasi(?string $fokus = null, ?string $state = null): string
    {
        $clientId = trim((string) config('jebolin.google_oauth.client_id', ''));
        $clientSecret = trim((string) config('jebolin.google_oauth.client_secret', ''));
        if ($clientId === '' || $clientSecret === '') {
            throw new RuntimeException('Login Google belum dikonfigurasi. Silakan masuk menggunakan email dan kata sandi.');
        }

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $this->resolveRedirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state ?? ($fokus ?? 'cpns'),
            'prompt' => 'select_account',
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?'.$query;
    }

    public function ambilProfilDariCallback(string $code): GoogleProfileData
    {
        $tokenResp = Http::timeout(10)->asForm()->post('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => config('jebolin.google_oauth.client_id'),
            'client_secret' => config('jebolin.google_oauth.client_secret'),
            'redirect_uri' => $this->resolveRedirectUri(),
            'grant_type' => 'authorization_code',
        ]);

        if (! $tokenResp->successful()) {
            throw new RuntimeException('Gagal menukar token otorisasi Google.');
        }

        $accessToken = (string) $tokenResp->json('access_token', '');
        if ($accessToken === '') {
            throw new RuntimeException('Token otorisasi Google tidak valid.');
        }

        $profileResp = Http::timeout(10)->withToken($accessToken)->get('https://www.googleapis.com/oauth2/v3/userinfo');

        if (! $profileResp->successful()) {
            throw new RuntimeException('Gagal memuat profil akun Google.');
        }

        $email = trim((string) $profileResp->json('email', ''));
        $googleId = trim((string) $profileResp->json('sub', ''));
        if ($email === '' || $googleId === '') {
            throw new RuntimeException('Email akun Google tidak dapat dibaca.');
        }

        return new GoogleProfileData(
            googleId: $googleId,
            name: (string) ($profileResp->json('name') ?: 'Pengguna Google'),
            email: $email,
            avatarUrl: $profileResp->json('picture'),
        );
    }

    private function resolveRedirectUri(): string
    {
        $configured = trim((string) config('jebolin.google_oauth.redirect_uri', ''));

        return $configured !== '' ? $configured : route('auth.google.callback');
    }
}
