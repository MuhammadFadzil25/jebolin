@extends('layouts.utama')

@section('judul', 'Masuk — jebolin')

@section('konten')
<main class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#F4F2EC] px-4 py-12 text-[#0B1F42] dark:bg-[#060C1A] dark:text-white sm:px-6">
    <div class="w-full max-w-[440px] overflow-hidden rounded-[26px] border border-[#DDD6C7] bg-[#FCFBF8] shadow-[0_24px_60px_-28px_rgba(11,31,66,0.28)] dark:border-white/15 dark:bg-[#0D1A33]">
        <div class="flex h-[4px] w-full" aria-hidden="true">
            <span class="w-[56%] bg-[#1D4ED8]"></span>
            <span class="w-[26%] bg-[#38BDF8]"></span>
            <span class="w-[18%] bg-[#D97706]"></span>
        </div>

        <div class="p-8 sm:p-10">
            <div class="flex items-center justify-between gap-3">
                <a href="{{ route('beranda') }}" class="inline-flex items-center" aria-label="jebolin">
                    <x-logo-jebolin suffix=".com" warnaAksen="#38BDF8" warnaAksenTerang="#1D4ED8" ukuran="md" :modeGelap="false" />
                </a>
                <a href="{{ route('beranda') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#DDD6C7] bg-[#F4F2EC] px-3 py-1.5 text-xs font-semibold text-[#0B1F42] transition hover:border-[#1D4ED8]/50 hover:bg-[#EEF3FB] dark:border-white/15 dark:bg-white/[0.06] dark:text-slate-200 dark:hover:bg-white/[0.12]">
                    <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>

            <h1 class="mt-8 font-display text-2xl font-bold tracking-tight text-[#0B1F42] dark:text-white">Masuk</h1>

            @if (session('galat'))
                <div role="alert" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800 dark:border-rose-400/30 dark:bg-rose-500/15 dark:text-rose-200">
                    {{ session('galat') }}
                </div>
            @endif

            @if (session('sukses'))
                <div role="status" class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-xs font-medium text-emerald-800 dark:border-emerald-400/30 dark:bg-emerald-500/15 dark:text-emerald-200">
                    {{ session('sukses') }}
                </div>
            @endif

            <a href="{{ route('auth.google', ($fokus ?? null) ? ['fokus' => $fokus] : []) }}"
                class="mt-6 flex h-12 w-full items-center justify-center gap-3 rounded-xl border border-[#C9D8EE] bg-[#FCFBF8] text-sm font-semibold text-slate-900 shadow-xs transition hover:border-[#1D4ED8] hover:bg-[#EEF3FB] dark:border-white/15 dark:bg-white dark:hover:bg-slate-100">
                <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                    <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                </svg>
                <span>Masuk dengan Google</span>
            </a>

            <div class="my-6 flex items-center gap-3 text-xs font-medium text-slate-400">
                <span class="h-px flex-1 bg-[#E6E1D6] dark:bg-white/10"></span>
                <span>atau</span>
                <span class="h-px flex-1 bg-[#E6E1D6] dark:bg-white/10"></span>
            </div>

            <form method="POST" action="{{ route('masuk.proses') }}" class="space-y-4">
                @csrf
                @if ($fokus ?? null)
                    <input type="hidden" name="fokus" value="{{ $fokus }}">
                @endif

                <div>
                    <label for="email" class="block text-xs font-semibold text-[#0B1F42] dark:text-slate-200">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus placeholder="nama@gmail.com"
                        class="mt-1.5 h-12 w-full rounded-xl border border-[#D4CEC0] bg-[#F4F2EC]/60 px-4 text-sm text-[#0B1F42] placeholder-slate-400 focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none dark:border-white/15 dark:bg-[#071126] dark:text-white dark:placeholder-slate-500 dark:focus:border-sky-400">
                    @error('email') <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <div class="flex items-center justify-between gap-2">
                        <label for="password" class="block text-xs font-semibold text-[#0B1F42] dark:text-slate-200">Kata sandi</label>
                        <a href="{{ route('password.request') }}" class="text-xs font-semibold text-[#1D4ED8] hover:underline dark:text-sky-300">Lupa kata sandi?</a>
                    </div>
                    <input id="password" name="password" type="password" required placeholder="••••••••"
                        class="mt-1.5 h-12 w-full rounded-xl border border-[#D4CEC0] bg-[#F4F2EC]/60 px-4 text-sm text-[#0B1F42] placeholder-slate-400 focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none dark:border-white/15 dark:bg-[#071126] dark:text-white dark:placeholder-slate-500 dark:focus:border-sky-400">
                    @error('password') <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <label class="flex items-center gap-2 text-xs font-medium text-slate-600 dark:text-slate-300">
                    <input type="checkbox" name="remember" class="h-4 w-4 rounded border-[#D4CEC0] bg-[#FCFBF8] text-[#1D4ED8] dark:border-white/20 dark:bg-[#071126]">
                    <span>Ingat saya</span>
                </label>

                <button type="submit" class="h-12 w-full rounded-xl bg-[#0B1F42] text-sm font-semibold text-white shadow-sm transition hover:bg-[#1D4ED8] dark:bg-sky-400 dark:text-slate-950 dark:hover:bg-sky-300">
                    Masuk
                </button>
            </form>

            <p class="mt-6 text-center text-xs text-slate-600 dark:text-slate-400">
                Belum punya akun?
                <a href="{{ route('daftar', ($fokus ?? null) ? ['fokus' => $fokus] : []) }}" class="font-semibold text-[#1D4ED8] hover:underline dark:text-sky-300">Daftar</a>
            </p>
        </div>
    </div>
</main>
@endsection
