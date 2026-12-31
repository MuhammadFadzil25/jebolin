<?php

namespace App\Http\Controllers\Auth;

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
use Illuminate\View\View;

class AuthController extends Controller
{
    public function __construct(
        private readonly DompetKreditService $dompetKreditService,
        private readonly TwoFactorDanOtpService $twoFactorService,
    ) {}

    public function formMasuk(Request $request): View
    {
        return view('auth.masuk', [
            'fokus' => $request->query('fokus'),
        ]);
    }

    public function masuk(Request $request): RedirectResponse
    {
        $kredensial = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum sesuai.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        if (! Auth::attempt($kredensial, $request->boolean('remember'))) {
            return back()
                ->withErrors(['email' => 'Email atau kata sandi tidak sesuai.'])
                ->onlyInput('email');
        }

        $user = $request->user();

        if (! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()
                ->withErrors(['email' => 'Akun Anda sedang dinonaktifkan oleh administrator.'])
                ->onlyInput('email');
        }

        if ($user->two_factor_enabled) {
            Auth::logout();
            $request->session()->put('2fa_pending_user_id', $user->id);
            $request->session()->put('2fa_pending_remember', $request->boolean('remember'));
            $request->session()->put('2fa_pending_fokus', $request->input('fokus'));
            $request->session()->put('2fa_pending_expires_at', now()->addMinutes(5)->timestamp);
            $request->session()->put('2fa_pending_attempts', 0);

            if ($user->two_factor_method === 'email') {
                $this->twoFactorService->kirimOtpEmail($user, 'login_2fa');
            }

            return redirect()->route('auth.2fa.form');
        }

        $request->session()->regenerate();

        $fokusSlug = $request->input('fokus');
        if ($user->role_slug === RoleSlug::Peserta && $fokusSlug && ($jalur = JalurUjian::where('slug', $fokusSlug)->first())) {
            $user->update(['jalur_fokus_id' => $jalur->id]);
        }

        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'auth_masuk',
            'objek_tipe' => 'akun',
            'objek_id' => $user->id,
            'ringkasan_json' => ['metode' => 'email'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return redirect()->intended(route($user->dashboardRouteName()));
    }

    public function formDaftar(Request $request): View
    {
        return view('auth.daftar', [
            'fokus' => $request->query('fokus'),
            'ref' => $request->query('ref'),
        ]);
    }

    public function daftar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'fokus' => ['nullable', 'string', 'in:cpns,bumn,pppk,kedinasan,utbk'],
            'kode_referral_pengundang' => ['nullable', 'string', 'max:20'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $jalurId = isset($data['fokus'])
            ? JalurUjian::where('slug', $data['fokus'])->value('id')
            : JalurUjian::where('slug', 'cpns')->value('id');

        $pereferensiId = null;
        if (! empty($data['kode_referral_pengundang'])) {
            $kodeRef = strtoupper(trim($data['kode_referral_pengundang']));
            $pereferensiId = User::where('kode_referral', $kodeRef)->where('is_active', true)->value('id');
        }

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role_slug' => RoleSlug::Peserta,
            'kode_referral' => strtoupper(Str::random(8)),
            'direferensikan_oleh_id' => $pereferensiId,
            'jalur_fokus_id' => $jalurId,
            'is_active' => true,
        ]);

        $this->dompetKreditService->inisialisasiDompet($user, 1, 0);

        Auth::login($user);
        $request->session()->regenerate();

        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'auth_daftar',
            'objek_tipe' => 'akun',
            'objek_id' => $user->id,
            'ringkasan_json' => ['metode' => 'email'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return redirect()
            ->route('dashboard')
            ->with('sukses', 'Akun berhasil dibuat. Pilih formasi target dan coba 3 paket tryout gratis Anda.');
    }

    public function keluar(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user) {
            LogAktivitas::create([
                'actor_id' => $user->id,
                'role_aktif' => $user->role_slug->value,
                'aksi' => 'auth_keluar',
                'objek_tipe' => 'akun',
                'objek_id' => $user->id,
                'ringkasan_json' => null,
                'ip_address' => $request->ip(),
                'dibuat_pada' => now(),
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('beranda');
    }

    public function form2fa(Request $request): View|RedirectResponse
    {
        $userId = $request->session()->get('2fa_pending_user_id');
        $expiresAt = (int) $request->session()->get('2fa_pending_expires_at', 0);
        if (! $userId || ($expiresAt > 0 && now()->timestamp > $expiresAt)) {
            $request->session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_fokus', '2fa_pending_expires_at', '2fa_pending_attempts']);

            return redirect()->route('login')
                ->withErrors(['email' => $expiresAt > 0 ? 'Sesi verifikasi 2FA telah kedaluwarsa. Silakan masuk kembali.' : 'Sesi verifikasi 2FA tidak ditemukan.']);
        }

        $user = User::find($userId);
        if (! $user) {
            $request->session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_fokus', '2fa_pending_expires_at', '2fa_pending_attempts']);

            return redirect()->route('login');
        }

        return view('auth.tantangan-2fa', [
            'user' => $user,
        ]);
    }

    public function verifikasi2fa(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'min:6', 'max:12'],
        ], [
            'kode.required' => 'Masukkan kode keamanan 6 digit atau kode pemulihan.',
        ]);

        $userId = $request->session()->get('2fa_pending_user_id');
        $expiresAt = (int) $request->session()->get('2fa_pending_expires_at', 0);
        if (! $userId || ($expiresAt > 0 && now()->timestamp > $expiresAt)) {
            $request->session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_fokus', '2fa_pending_expires_at', '2fa_pending_attempts']);

            return redirect()->route('login')->withErrors(['email' => 'Sesi verifikasi 2FA telah kedaluwarsa. Silakan masuk kembali.']);
        }

        $attempts = (int) $request->session()->get('2fa_pending_attempts', 0);
        if ($attempts >= 5) {
            $request->session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_fokus', '2fa_pending_expires_at', '2fa_pending_attempts']);

            return redirect()->route('login')->withErrors(['email' => 'Terlalu banyak percobaan 2FA gagal. Silakan masuk kembali.']);
        }

        $user = User::find($userId);
        if (! $user) {
            return redirect()->route('login');
        }

        $kodeInput = trim($data['kode']);
        $pakaiRecovery = str_contains($kodeInput, '-') || strlen($kodeInput) >= 9;

        if ($pakaiRecovery) {
            $valid = $this->twoFactorService->gunakanRecoveryCode($user, $kodeInput);
        } else {
            $valid = $user->two_factor_method === 'email'
                ? $this->twoFactorService->verifikasiOtpEmail($user, $kodeInput)
                : $this->twoFactorService->verifikasiTotp((string) $user->two_factor_secret, $kodeInput, 1, $user->id);
        }

        if (! $valid) {
            $attemptsBaru = $attempts + 1;
            $request->session()->put('2fa_pending_attempts', $attemptsBaru);
            if ($attemptsBaru >= 5) {
                $request->session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_fokus', '2fa_pending_expires_at', '2fa_pending_attempts']);

                return redirect()->route('login')->withErrors(['email' => 'Terlalu banyak percobaan 2FA gagal. Silakan masuk kembali.']);
            }

            return back()->withErrors(['kode' => 'Kode keamanan 2FA tidak cocok atau kedaluwarsa (sisa percobaan: '.(5 - $attemptsBaru).').']);
        }

        $remember = (bool) $request->session()->get('2fa_pending_remember', false);
        $fokusSlug = $request->session()->get('2fa_pending_fokus');
        $request->session()->forget(['2fa_pending_user_id', '2fa_pending_remember', '2fa_pending_fokus', '2fa_pending_expires_at', '2fa_pending_attempts']);

        Auth::login($user, $remember);
        $request->session()->regenerate();

        if ($user->role_slug === RoleSlug::Peserta && $fokusSlug && ($jalur = JalurUjian::where('slug', $fokusSlug)->first())) {
            $user->update(['jalur_fokus_id' => $jalur->id]);
        }

        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'auth_masuk_2fa',
            'objek_tipe' => 'akun',
            'objek_id' => $user->id,
            'ringkasan_json' => ['metode' => $user->two_factor_method, 'status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return redirect()->intended(route($user->dashboardRouteName()));
    }
}
