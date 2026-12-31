<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\PerbaruiSandiRequest;
use App\Models\LogAktivitas;
use App\Services\Keamanan\TwoFactorDanOtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class KeamananAkunController extends Controller
{
    public function __construct(
        private readonly TwoFactorDanOtpService $twoFactorService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $daftarJurusan = [];
        $ringkasanPath = database_path('data/sscasn_2026/ringkasan_referensi.json');
        if (File::exists($ringkasanPath)) {
            $ringkasan = json_decode(File::get($ringkasanPath), true);
            $daftarJurusan = collect($ringkasan['jurusan_terbanyak'] ?? [])
                ->pluck('nama')
                ->filter()
                ->values()
                ->all();
        }

        return view('akun.keamanan', [
            'user' => $user,
            'daftarUniversitas' => config('jebolin.universitas_populer', []),
            'daftarProvinsi' => config('jebolin.provinsi_indonesia', []),
            'daftarJurusan' => $daftarJurusan,
            'syaratProfil' => [
                'lengkap' => $user->sudahLengkapiProfilUjianGratis(),
                'persen' => $user->persentaseKelengkapanProfil(),
                'kurang' => $user->daftarSyaratProfilBelumLengkap(),
                'jumlah_referral' => $user->jumlahReferralValid(),
            ],
        ]);
    }

    public function perbaruiProfil(Request $request): RedirectResponse|JsonResponse
    {
        $data = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'min:2', 'max:100'],
            'tempat_tinggal' => ['nullable', 'string', 'max:120'],
            'provinsi_domisili' => ['nullable', 'string', 'max:80'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'no_hp' => ['nullable', 'string', 'max:25'],
            'jenjang_pendidikan' => [
                'nullable',
                'string',
                'in:SMA / SMK / MA,SLTA / SMA / SMK / MA,D-III,Diploma III (D-III),D-IV / S-1,Diploma IV (D-IV),Sarjana (S-1),Profesi,S-2,Magister (S-2),Doktor (S-3)',
            ],
            'universitas' => ['nullable', 'string', 'max:160'],
            'jurusan' => ['nullable', 'string', 'max:120'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'jenjang_pendidikan.in' => 'Pilih jenjang pendidikan yang tersedia.',
            'tanggal_lahir.before' => 'Tanggal lahir harus sebelum hari ini.',
        ]);

        $user = $request->user();
        $updates = [];

        foreach (['name', 'tempat_tinggal', 'provinsi_domisili', 'tanggal_lahir', 'no_hp', 'jenjang_pendidikan', 'universitas', 'jurusan'] as $kolom) {
            if (array_key_exists($kolom, $data)) {
                $nilai = $data[$kolom];
                $updates[$kolom] = is_string($nilai) ? (trim($nilai) !== '' ? trim($nilai) : null) : $nilai;
            }
        }

        if ($updates !== []) {
            $user->update($updates);
        }

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'akun_perbarui_profil',
            'objek_tipe' => 'akun',
            'objek_id' => $user->id,
            'ringkasan_json' => ['status' => 'berhasil', 'kolom' => array_keys($updates)],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Profil pendidikan berhasil disimpan.',
                'data' => [
                    'jenjang_pendidikan' => $user->jenjang_pendidikan,
                    'universitas' => $user->universitas,
                    'jurusan' => $user->jurusan,
                ],
            ]);
        }

        return back()->with('sukses', 'Profil akun dan data akademik berhasil diperbarui.');
    }

    public function perbaruiSandi(PerbaruiSandiRequest $request): RedirectResponse
    {
        $user = $request->user();

        $user->update([
            'password' => Hash::make($request->validated('password')),
        ]);

        $request->session()->regenerate();
        $request->attributes->set('aktivitas_dicatat', true);

        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'akun_ganti_sandi',
            'objek_tipe' => 'akun',
            'objek_id' => $user->id,
            'ringkasan_json' => ['status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return back()->with('sukses', 'Kata sandi akun berhasil diperbarui.');
    }

    public function kirimKodeEmail(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();
        $this->twoFactorService->kirimOtpEmail($user, 'verifikasi_email');

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'akun_kirim_otp_email',
            'objek_tipe' => 'akun',
            'objek_id' => $user->id,
            'ringkasan_json' => ['status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        $pesan = "Kode verifikasi 6 digit telah dikirim ke {$user->email}. Berlaku 10 menit.";

        if ($request->expectsJson()) {
            return response()->json(['success' => true, 'message' => $pesan]);
        }

        return back()->with('sukses', $pesan);
    }

    public function verifikasiKodeEmail(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'kode' => ['required', 'string', 'min:6', 'max:8'],
        ], [
            'kode.required' => 'Masukkan kode OTP 6 digit dari email Anda.',
        ]);

        $user = $request->user();
        if (! $this->twoFactorService->verifikasiOtpEmail($user, $data['kode'])) {
            return back()->with('galat', 'Kode OTP tidak valid atau sudah kedaluwarsa.');
        }

        $user->update(['email_verified_at' => now()]);

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'akun_verifikasi_email',
            'objek_tipe' => 'akun',
            'objek_id' => $user->id,
            'ringkasan_json' => ['status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return back()->with('sukses', 'Alamat email berhasil diverifikasi. Notifikasi peringkat kini aktif.');
    }

    public function siapkan2fa(Request $request): JsonResponse
    {
        $user = $request->user();
        $secret = $this->twoFactorService->buatSecretBase32();
        $request->session()->put('2fa_setup_secret', $secret);

        return response()->json([
            'success' => true,
            'data' => [
                'secret' => $secret,
                'otpauth_uri' => $this->twoFactorService->buatOtpAuthUri($user, $secret),
            ],
        ]);
    }

    public function aktifkan2fa(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'metode' => ['required', 'string', 'in:totp,email'],
            'kode' => ['required', 'string', 'min:6', 'max:8'],
        ], [
            'kode.required' => 'Masukkan kode 6 digit untuk mengaktifkan 2FA.',
        ]);

        $user = $request->user();
        $metode = $data['metode'];

        if ($metode === 'totp') {
            $secret = (string) $request->session()->get('2fa_setup_secret', '');
            if ($secret === '' || ! $this->twoFactorService->verifikasiTotp($secret, $data['kode'])) {
                return back()->with('galat', 'Kode Authenticator tidak cocok. Pastikan jam perangkat akurat lalu coba lagi.');
            }
            $recoveryCodes = $this->twoFactorService->buatRecoveryCodes(8);
            $user->update([
                'two_factor_enabled' => true,
                'two_factor_method' => 'totp',
                'two_factor_secret' => $secret,
                'two_factor_recovery_codes' => $recoveryCodes,
            ]);
            $request->session()->forget('2fa_setup_secret');
            $request->session()->flash('recovery_codes_baru', $recoveryCodes);
        } else {
            if (! $this->twoFactorService->verifikasiOtpEmail($user, $data['kode'])) {
                return back()->with('galat', 'Kode OTP Email tidak valid atau sudah kedaluwarsa.');
            }
            $recoveryCodes = $this->twoFactorService->buatRecoveryCodes(8);
            $user->update([
                'two_factor_enabled' => true,
                'two_factor_method' => 'email',
                'two_factor_recovery_codes' => $recoveryCodes,
                'email_verified_at' => $user->email_verified_at ?? now(),
            ]);
            $request->session()->flash('recovery_codes_baru', $recoveryCodes);
        }

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'akun_aktifkan_2fa',
            'objek_tipe' => 'akun',
            'objek_id' => $user->id,
            'ringkasan_json' => ['metode' => $metode, 'status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return back()->with('sukses', 'Autentikasi dua faktor (2FA) berhasil diaktifkan. Simpan kode pemulihan Anda.');
    }

    public function nonaktifkan2fa(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
        ], [
            'current_password.required' => 'Masukkan kata sandi saat ini untuk menonaktifkan 2FA.',
            'current_password.current_password' => 'Kata sandi saat ini tidak sesuai.',
        ]);

        $user = $request->user();
        $user->update([
            'two_factor_enabled' => false,
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
        ]);

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'akun_nonaktifkan_2fa',
            'objek_tipe' => 'akun',
            'objek_id' => $user->id,
            'ringkasan_json' => ['status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return back()->with('sukses', 'Autentikasi dua faktor (2FA) dinonaktifkan.');
    }

    public function perbaruiNotifikasi(Request $request): RedirectResponse
    {
        $user = $request->user();
        $user->update([
            'notif_peringkat_turun' => $request->boolean('notif_peringkat_turun'),
            'notif_hasil_tryout' => $request->boolean('notif_hasil_tryout'),
            'notif_update_formasi' => $request->boolean('notif_update_formasi'),
            'notif_kuis_harian_email' => $request->boolean('notif_kuis_harian_email'),
            'notif_kuis_harian_wa' => $request->boolean('notif_kuis_harian_wa'),
        ]);

        return back()->with('sukses', 'Preferensi notifikasi email & kuis harian berhasil disimpan.');
    }
}
