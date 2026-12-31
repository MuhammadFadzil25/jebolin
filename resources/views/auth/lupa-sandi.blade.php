@extends('layouts.utama')

@section('judul', 'Lupa Kata Sandi — jebolin.com')

@section('konten')
<main class="relative flex min-h-screen items-center justify-center bg-[#F4F2EC] px-4 py-10 text-[#0B1F42] dark:bg-[#050B18] dark:text-white">
    <div class="relative w-full max-w-md overflow-hidden rounded-[26px] border border-[#E6E1D6] bg-[#FCFBF8] p-8 shadow-xl dark:border-white/15 dark:bg-[#0D1A33]/95 sm:p-9">
        <div class="mb-7 flex items-center justify-between gap-4 border-b border-[#E6E1D6] pb-5 dark:border-white/10">
            <a href="{{ route('beranda') }}" class="inline-flex items-center" aria-label="jebolin.com">
                <x-logo-jebolin suffix=".com" warnaAksen="#34D399" warnaAksenTerang="#1D4ED8" ukuran="lg" :modeGelap="false" />
            </a>
            <a href="{{ route('login') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs font-semibold text-[#0B1F42] transition hover:bg-[#ECE8DE] dark:border-white/15 dark:bg-white/[0.06] dark:text-slate-200 dark:hover:bg-white/[0.12]">
                <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                <span>Masuk</span>
            </a>
        </div>

        <h1 class="font-display text-2xl font-bold tracking-tight text-[#0B1F42] dark:text-white">Lupa kata sandi</h1>
        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Masukkan email terdaftar untuk menerima tautan pengaturan ulang sandi.</p>

        <form method="POST" action="{{ route('password.email') }}" class="mt-6 space-y-4">
            @csrf
            <div>
                <label for="email" class="block text-sm font-medium text-[#0B1F42] dark:text-slate-200">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                    class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-4 py-3 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none dark:border-white/15 dark:bg-[#071126] dark:text-white dark:focus:border-emerald-400">
                @error('email') <p class="mt-1 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>

            <button type="submit" class="w-full rounded-xl bg-[#0B1F42] py-3 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] dark:bg-emerald-400 dark:text-slate-950 dark:hover:bg-emerald-300">
                Kirim Tautan Reset Sandi
            </button>
        </form>
    </div>
</main>
@endsection
