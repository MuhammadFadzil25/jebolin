<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\GoogleOAuthServiceInterface;
use App\DTO\GoogleProfileData;
use App\Enums\RoleSlug;
use App\Http\Controllers\Controller;
use App\Models\JalurUjian;
use App\Models\LogAktivitas;
use App\Models\User;
use App\Services\Keamanan\TwoFactorDanOtpService;
use App\Services\Kredit\DompetKreditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class GoogleAuthController extends Controller
{
    public function __construct(
        private readonly GoogleOAuthServiceInterface $googleOAuthService,
        private readonly DompetKreditService $dompetKreditService,
        private readonly TwoFactorDanOtpService $twoFactorService,
    ) {}

    public function arahkanKeGoogle(Request $request): RedirectResponse
    {
        $fokus = is_string($request->query('fokus')) ? $request->query('fokus') : null;
        $ref = is_string($request->query('ref')) ? strtoupper(trim($request->query('ref'))) : null;

        // Pastikan host OAuth selalu sama persis dengan GOOGLE_REDIRECT_URI (mis. www -> apex)
        // agar cookie session google_oauth_state selalu ikut saat callback dari Google.
        $redirectUri = trim((string) config('jebolin.google_oauth.redirect_uri', ''));
        if ($redirectUri !== '') {
            $targetHost = parse_url($redirectUri, PHP_URL_HOST);
            $targetScheme = parse_url($redirectUri, PHP_URL_SCHEME) ?: $request->getScheme();
            $targetPort = parse_url($redirectUri, PHP_URL_PORT);

            if (is_string($targetHost) && $targetHost !== '' && strcasecmp($targetHost, $request->getHost()) !== 0) {
                $portSuffix = $targetPort ? ':'.$targetPort : '';
                $query = http_build_query(array_filter(['fokus' => $fokus, 'ref' => $ref]));
                $canonicalStartUrl = $targetScheme.'://'.$targetHost.$portSuffix.'/auth/google'.($query !== '' ? '?'.$query : '');

                return redirect()->away($canonicalStartUrl);
            }
        }

        $stateToken = Str::random(40);

        $request->session()->put('google_oauth_state', $stateToken);
        $request->session()->put('google_oauth_fokus', $fokus);
        if ($ref !== null && $ref !== '') {
            $request->session()->put('google_oauth_ref', $ref);
        } else {
            $request->session()->forget('google_oauth_ref');
        }

        try {
            $url = $this->googleOAuthService->buatUrlOtorisasi($fokus, $stateToken);
        } catch (RuntimeException $e) {
            $request->session()->forget(['google_oauth_state', 'google_oauth_fokus', 'google_oauth_ref']);

            return redirect()->route('login')->with('galat', $e->getMessage());
        }

        return redirect()->away($url);
    }

    public function callbackGoogle(Request $request): RedirectResponse
    {
        $code = (string) $request->query('code', '');
        $stateDiterima = (string) $request->query('state', '');
        $stateTersimpan = (string) $request->session()->pull('google_oauth_state', '');
        $fokus = $request->session()->pull('google_oauth_fokus');
        $ref = $request->session()->pull('google_oauth_ref');

        if ($code === '') {
            return redirect()->route('login')->with('galat', 'Autentikasi Google dibatalkan.');
        }

        if ($stateTersimpan === '' || ! hash_equals($stateTersimpan, $stateDiterima)) {
            return redirect()->route('login')->with('galat', 'Sesi autentikasi Google tidak valid. Silakan coba kembali.');
        }

        try {
            $profil = $this->googleOAuthService->ambilProfilDariCallback($code);
        } catch (RuntimeException $e) {
            return redirect()->route('login')->with('galat', $e->getMessage());
        }

        return $this->masukDenganProfilGoogle(
            $request,
            $profil,
            is_string($fokus) ? $fokus : null,
            is_string($ref) && $ref !== '' ? $ref : null,
        );
    }

    private function masukDenganProfilGoogle(Request $request, GoogleProfileData $profil, ?string $fokus, ?string $ref = null): RedirectResponse
    {
        $jalurId = $fokus ? JalurUjian::where('slug', $fokus)->value('id') : null;

        $user = User::query()
            ->where('google_id', $profil->googleId)
            ->orWhere('email', $profil->email)
            ->first();

        if (! $user) {
            $pereferensiId = $ref
                ? User::query()->where('kode_referral', strtoupper(trim($ref)))->where('is_active', true)->value('id')
                : null;

            $user = User::create([
                'name' => $profil->name,
                'email' => $profil->email,
                'email_verified_at' => now(),
                'google_id' => $profil->googleId,
                'avatar_url' => $profil->avatarUrl,
                'password' => Hash::make(Str::random(32)),
                'role_slug' => RoleSlug::Peserta,
                'kode_referral' => strtoupper(Str::random(8)),
                'direferensikan_oleh_id' => $pereferensiId,
                'jalur_fokus_id' => $jalurId ?? JalurUjian::where('slug', 'cpns')->value('id'),
                'is_active' => true,
            ]);
            $this->dompetKreditService->inisialisasiDompet($user, 1, 0);
        } else {
            if (! $user->is_active) {
                return redirect()->route('login')
                    ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan oleh administrator.']);
            }

            $updates = [];
            if (! $user->google_id) {
                $updates['google_id'] = $profil->googleId;
            }
            if ($profil->avatarUrl) {
                $updates['avatar_url'] = $profil->avatarUrl;
            }
            if ($jalurId && ! $user->jalur_fokus_id) {
                $updates['jalur_fokus_id'] = $jalurId;
            }
            if (! $user->email_verified_at) {
                $updates['email_verified_at'] = now();
            }
            if ($updates !== []) {
                $user->update($updates);
            }
        }

        if ($user->two_factor_enabled) {
            $request->session()->put('2fa_pending_user_id', $user->id);
            $request->session()->put('2fa_pending_remember', true);
            $request->session()->put('2fa_pending_fokus', $fokus);
            $request->session()->put('2fa_pending_expires_at', now()->addMinutes(5)->timestamp);
            $request->session()->put('2fa_pending_attempts', 0);

            if ($user->two_factor_method === 'email') {
                $this->twoFactorService->kirimOtpEmail($user, 'login_2fa');
            }

            return redirect()->route('auth.2fa.form')
                ->with('sukses', 'Verifikasi keamanan 2 faktor diperlukan untuk menyelesaikan masuk dengan Google.');
        }

        Auth::login($user, true);
        $request->session()->regenerate();

        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'auth_masuk_google',
            'objek_tipe' => 'akun',
            'objek_id' => $user->id,
            'ringkasan_json' => ['metode' => 'google_live', 'status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return redirect()
            ->route($user->dashboardRouteName())
            ->with('sukses', 'Berhasil masuk menggunakan akun Google.');
    }
}
