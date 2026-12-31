<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PasswordResetController extends Controller
{
    public function formLupaSandi(): View
    {
        return view('auth.lupa-sandi');
    }

    public function kirimTautanReset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:120'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email belum sesuai.',
        ]);

        $email = strtolower($data['email']);
        $user = User::where('email', $email)->first();

        if ($user && $user->is_active) {
            $tokenAsli = Str::random(64);
            DB::table('password_reset_tokens')->updateOrInsert(
                ['email' => $email],
                [
                    'token' => hash('sha256', $tokenAsli),
                    'created_at' => now(),
                ]
            );

            $tautan = route('password.reset', ['token' => $tokenAsli, 'email' => $email]);
            try {
                Mail::raw(
                    "Halo {$user->name},\n\nKlik tautan berikut untuk mengatur ulang kata sandi akun jebolin.com Anda (berlaku 60 menit):\n{$tautan}\n\nAbaikan email ini jika Anda tidak meminta pengaturan ulang kata sandi.",
                    function ($pesan) use ($user): void {
                        $pesan->to($user->email, $user->name)
                            ->subject('Atur Ulang Kata Sandi — jebolin.com');
                    }
                );
            } catch (Throwable $e) {
                Log::warning('Gagal mengirim email reset kata sandi: '.$e->getMessage());
            }

            LogAktivitas::create([
                'actor_id' => $user->id,
                'role_aktif' => $user->role_slug->value,
                'aksi' => 'auth_minta_reset_sandi',
                'objek_tipe' => 'akun',
                'objek_id' => $user->id,
                'ringkasan_json' => ['status' => 'berhasil'],
                'ip_address' => $request->ip(),
                'dibuat_pada' => now(),
            ]);
        }

        // Selalu beri respons netral agar tidak membocorkan apakah email terdaftar
        return back()->with('sukses', 'Jika email terdaftar, tautan pengaturan ulang kata sandi telah dikirim.');
    }

    public function formResetSandi(Request $request, string $token): View
    {
        return view('auth.reset-sandi', [
            'token' => $token,
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function prosesResetSandi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        $email = strtolower($data['email']);
        $baris = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (
            ! $baris
            || ! hash_equals((string) $baris->token, hash('sha256', $data['token']))
            || Carbon::parse($baris->created_at)->addMinutes(60)->isPast()
        ) {
            return back()
                ->withInput(['email' => $email])
                ->withErrors(['email' => 'Tautan atur ulang kata sandi tidak valid atau sudah kedaluwarsa.']);
        }

        $user = User::where('email', $email)->first();
        if (! $user) {
            return back()->withErrors(['email' => 'Akun tidak ditemukan.']);
        }

        $user->update(['password' => Hash::make($data['password'])]);
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'auth_reset_sandi',
            'objek_tipe' => 'akun',
            'objek_id' => $user->id,
            'ringkasan_json' => ['status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return redirect()->route('login')->with('sukses', 'Kata sandi berhasil diperbarui. Silakan masuk dengan sandi baru Anda.');
    }
}
