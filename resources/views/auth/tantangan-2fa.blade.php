@extends('layouts.utama')

@section('judul', 'Verifikasi 2FA — jebolin.com')

@section('konten')
<div class="flex min-h-screen items-center justify-center bg-[#F4F2EC] p-4 dark:bg-[#060C1A]">
    <div class="w-full max-w-md overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xl dark:border-white/10 dark:bg-[#0B1528]">
        <div class="h-1.5 w-full bg-gradient-to-r from-[#0B1F42] via-[#1D4ED8] to-[#C27803]"></div>
        <div class="p-7">
            <div class="flex justify-center">
                <x-logo-jebolin suffix=".com" warnaAksen="#38BDF8" warnaAksenTerang="#1D4ED8" ukuran="md" :modeGelap="false" />
            </div>

            <h1 class="mt-6 text-center font-display text-xl font-bold text-[#0B1F42] dark:text-white">Verifikasi Dua Faktor</h1>
            <p class="mt-1.5 text-center text-xs text-slate-600 dark:text-slate-300">
                @if ($user->two_factor_method === 'email')
                    Masukkan kode OTP 6 digit yang baru dikirim ke <strong>{{ $user->email }}</strong>.
                @else
                    Masukkan kode 6 digit dari aplikasi Authenticator untuk <strong>{{ $user->email }}</strong>.
                @endif
            </p>

            <form method="POST" action="{{ route('auth.2fa.verifikasi') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label for="kode" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Kode Keamanan (6 digit)</label>
                    <input id="kode" name="kode" type="text" inputmode="numeric" maxlength="6" required autofocus placeholder="000000"
                        class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-white px-4 py-3 text-center font-mono-tech text-xl font-bold tracking-[0.35em] text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none">
                    @error('kode') <p class="mt-1.5 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <button type="submit" class="w-full rounded-xl bg-[#0B1F42] py-3 text-sm font-semibold text-white transition hover:bg-[#1D4ED8]">
                    Verifikasi &amp; Masuk
                </button>
            </form>

            <div class="mt-5 text-center">
                <a href="{{ route('login') }}" class="text-xs font-semibold text-[#1D4ED8] underline underline-offset-4">Kembali ke halaman masuk</a>
            </div>
        </div>
    </div>
</div>
@endsection
