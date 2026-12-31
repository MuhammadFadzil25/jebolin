@extends('layouts.utama')

@section('judul', 'Daftar Gratis — jebolin.com')

@section('konten')
<main class="relative flex min-h-screen items-center justify-center overflow-hidden bg-[#EAEFF8] px-4 py-10 text-[#0B1F42] dark:bg-gradient-to-br dark:from-[#050B18] dark:via-[#0B1730] dark:to-[#081F2D] dark:text-white sm:px-6 lg:px-10">
    <div class="relative grid w-full max-w-5xl overflow-hidden rounded-[28px] border border-[#C9D8EE] bg-[#FCFBF8] shadow-[0_30px_80px_-28px_rgba(11,31,66,0.32)] dark:border-white/15 dark:bg-[#0D1A33] lg:grid-cols-12">
        {{-- Kolom Kiri: Editorial Biru Eksekutif --}}
        <aside class="hidden flex-col justify-between bg-gradient-to-br from-[#081733] via-[#0E2759] to-[#173B7A] p-10 text-white lg:col-span-5 lg:flex">
            <div>
                <a href="{{ route('beranda') }}" class="inline-flex items-center" aria-label="jebolin.com">
                    <x-logo-jebolin suffix=".com" warnaAksen="#38BDF8" warnaAksenTerang="#38BDF8" ukuran="lg" :modeGelap="true" />
                </a>
                <h2 class="mt-8 font-display text-2xl font-bold leading-snug tracking-tight text-white">
                    Mulai dari 3 paket tryout gratis &amp; temukan posisi aslimu.
                </h2>
                <p class="mt-3 text-sm leading-relaxed text-sky-100/90">
                    Pilih karier target (ASN, BUMN, PPPK, Kedinasan, atau PTN), cocokkan formasi SSCASN, lalu pelajari pembahasan per opsi gaya UWorld.
                </p>
            </div>

            <div class="space-y-3 border-t border-white/15 pt-6 text-xs text-sky-100">
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white/10 text-amber-300">
                        <i data-lucide="award" class="h-4 w-4"></i>
                    </span>
                    <span>Tanpa kartu kredit · Tanpa langganan otomatis</span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white/10 text-sky-300">
                        <i data-lucide="bar-chart-3" class="h-4 w-4"></i>
                    </span>
                    <span>Peringkat Indonesia, Provinsi &amp; satu formasi</span>
                </div>
                <div class="flex items-center gap-3">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-xl bg-white/10 text-emerald-300">
                        <i data-lucide="refresh-cw" class="h-4 w-4"></i>
                    </span>
                    <span>Klinik Evaluasi gratis untuk mengulang soal salah</span>
                </div>
            </div>
        </aside>

        {{-- Kolom Kanan: Form Daftar Lega --}}
        <div class="p-8 sm:p-12 lg:col-span-7">
            <div class="mb-8 flex items-center justify-between gap-4 border-b border-[#E6E1D6] pb-5 dark:border-white/10">
                <a href="{{ route('beranda') }}" class="inline-flex items-center lg:invisible" aria-label="jebolin.com">
                    <x-logo-jebolin suffix=".com" warnaAksen="#34D399" warnaAksenTerang="#1D4ED8" ukuran="lg" :modeGelap="false" />
                </a>
                <a href="{{ route('beranda') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-[#C9D8EE] bg-[#EEF3FB] px-3.5 py-2 text-xs font-semibold text-[#0B1F42] transition hover:bg-[#DDE7F7] dark:border-white/15 dark:bg-white/[0.06] dark:text-slate-200 dark:hover:bg-white/[0.12]">
                    <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                    <span>Kembali ke Beranda</span>
                </a>
            </div>

            <h1 class="font-display text-3xl font-bold tracking-tight text-[#0B1F42] dark:text-white">Buat akun baru</h1>
            <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-300">Daftar cepat untuk langsung mengakses 3 paket tryout gratis.</p>

            <a href="{{ route('auth.google', ($fokus ?? null) ? ['fokus' => $fokus] : []) }}"
                class="mt-7 flex w-full items-center justify-center gap-3 rounded-xl border border-[#C9D8EE] bg-[#FCFBF8] py-3.5 text-[15px] font-semibold text-slate-900 shadow-xs transition hover:bg-[#EEF3FB] dark:border-transparent dark:bg-white dark:hover:bg-slate-100">
                <svg class="h-5 w-5" viewBox="0 0 24 24" aria-hidden="true">
                    <path fill="#4285F4" d="M23.745 12.27c0-.7-.06-1.4-.19-2.07H12v4.51h6.6c-.29 1.52-1.14 2.82-2.4 3.68v3.05h3.88c2.27-2.09 3.665-5.17 3.665-9.17z"/>
                    <path fill="#34A853" d="M12 24c3.24 0 5.95-1.08 7.93-2.91l-3.88-3.05c-1.08.72-2.45 1.16-4.05 1.16-3.12 0-5.77-2.11-6.72-4.96H1.29v3.14C3.26 21.3 7.31 24 12 24z"/>
                    <path fill="#FBBC05" d="M5.28 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.62H1.29C.47 8.24 0 10.06 0 12s.47 3.76 1.29 5.38l3.99-3.14z"/>
                    <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.42-3.42C17.95 1.19 15.24 0 12 0 7.31 0 3.26 2.7 1.29 6.62l3.99 3.14c.95-2.85 3.6-4.96 6.72-4.96z"/>
                </svg>
                <span>Daftar dengan Google</span>
            </a>

            <div class="my-6 flex items-center gap-3 text-xs font-medium text-slate-500 dark:text-slate-400">
                <span class="h-px flex-1 bg-[#E6E1D6] dark:bg-white/10"></span>
                <span>atau daftar dengan email</span>
                <span class="h-px flex-1 bg-[#E6E1D6] dark:bg-white/10"></span>
            </div>

            <form method="POST" action="{{ route('daftar.proses') }}" class="space-y-4">
                @csrf
                @if ($fokus ?? null)
                    <input type="hidden" name="fokus" value="{{ $fokus }}">
                @endif
                <div>
                    <label for="name" class="block text-sm font-semibold text-[#0B1F42] dark:text-slate-200">Nama lengkap</label>
                    <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus placeholder="Sesuai nama panggilan / resmi"
                        class="mt-1.5 w-full rounded-xl border border-[#C9D8EE] bg-[#F4F2EC]/60 px-4 py-3.5 text-[15px] text-[#0B1F42] placeholder-slate-400 focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none dark:border-white/15 dark:bg-[#071126] dark:text-white dark:placeholder-slate-500 dark:focus:border-sky-400">
                    @error('name') <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="email" class="block text-sm font-semibold text-[#0B1F42] dark:text-slate-200">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required placeholder="nama@email.com"
                        class="mt-1.5 w-full rounded-xl border border-[#C9D8EE] bg-[#F4F2EC]/60 px-4 py-3.5 text-[15px] text-[#0B1F42] placeholder-slate-400 focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none dark:border-white/15 dark:bg-[#071126] dark:text-white dark:placeholder-slate-500 dark:focus:border-sky-400">
                    @error('email') <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="password" class="block text-sm font-semibold text-[#0B1F42] dark:text-slate-200">Kata sandi</label>
                        <input id="password" name="password" type="password" required placeholder="Minimal 8 karakter"
                            class="mt-1.5 w-full rounded-xl border border-[#C9D8EE] bg-[#F4F2EC]/60 px-4 py-3.5 text-[15px] text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none dark:border-white/15 dark:bg-[#071126] dark:text-white dark:focus:border-sky-400">
                        @error('password') <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="block text-sm font-semibold text-[#0B1F42] dark:text-slate-200">Ulangi sandi</label>
                        <input id="password_confirmation" name="password_confirmation" type="password" required placeholder="Ketik ulang sandi"
                            class="mt-1.5 w-full rounded-xl border border-[#C9D8EE] bg-[#F4F2EC]/60 px-4 py-3.5 text-[15px] text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none dark:border-white/15 dark:bg-[#071126] dark:text-white dark:focus:border-sky-400">
                    </div>
                </div>

                <div>
                    <label for="kode_referral_pengundang" class="block text-xs font-semibold text-slate-600 dark:text-slate-300">Kode referral teman (opsional)</label>
                    <input id="kode_referral_pengundang" name="kode_referral_pengundang" type="text" maxlength="20"
                        value="{{ old('kode_referral_pengundang', $ref ?? '') }}" placeholder="Contoh: AB12CD34"
                        class="mt-1 w-full rounded-xl border border-[#C9D8EE] bg-[#F4F2EC]/60 px-4 py-2.5 text-sm uppercase tracking-wider text-[#0B1F42] placeholder-slate-400 focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none dark:border-white/15 dark:bg-[#071126] dark:text-white dark:placeholder-slate-500 dark:focus:border-sky-400">
                </div>

                <button type="submit" class="mt-2 w-full rounded-xl bg-[#0B1F42] py-3.5 text-[15px] font-semibold text-white shadow-sm transition hover:bg-[#1D4ED8] dark:bg-sky-400 dark:text-slate-950 dark:hover:bg-sky-300">
                    Daftar &amp; Akses 3 Paket Gratis
                </button>
            </form>

            <p class="mt-7 text-center text-sm text-slate-600 dark:text-slate-400">
                Sudah punya akun?
                <a href="{{ route('login', ($fokus ?? null) ? ['fokus' => $fokus] : []) }}" class="font-semibold text-[#1D4ED8] underline underline-offset-4 dark:text-sky-300">Masuk di sini</a>
            </p>
        </div>
    </div>
</main>
@endsection
