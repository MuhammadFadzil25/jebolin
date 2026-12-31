@extends('layouts.utama')

@section('judul', $halaman['nama_halaman'].' — Segera Hadir · jebolin')
@section('robots', 'noindex, nofollow')

@section('konten')
@include('partials.navbar-utama')

<main class="flex min-h-[70vh] items-center justify-center bg-[#F4F2EC] px-4 py-16 text-[#0B1F42] dark:bg-[#060C1A] dark:text-white sm:px-6">
    <section class="w-full max-w-lg overflow-hidden rounded-[26px] border border-[#DDD6C7] bg-[#FCFBF8] text-center shadow-[0_24px_60px_-28px_rgba(11,31,66,0.22)] dark:border-white/15 dark:bg-[#0D1A33]">
        <div class="flex h-[4px] w-full" aria-hidden="true">
            <span class="w-[56%] bg-[#1D4ED8]"></span>
            <span class="w-[26%] bg-[#38BDF8]"></span>
            <span class="w-[18%] bg-[#D97706]"></span>
        </div>

        <div class="p-8 sm:p-10">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-[#EEF3FB] text-[#1D4ED8] ring-1 ring-[#C9D8EE] dark:bg-sky-500/15 dark:text-sky-300 dark:ring-sky-400/30">
                <i data-lucide="lock" class="h-8 w-8"></i>
            </div>

            <h1 class="mt-6 font-display text-2xl font-bold tracking-tight text-[#0B1F42] dark:text-white">
                {{ $halaman['nama_halaman'] }}
            </h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">
                {{ $halaman['pesan_kunci'] ?: 'Akses halaman ini sedang dikunci sementara oleh pengelola.' }}
            </p>

            <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
                <a href="{{ route('beranda') }}"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#0B1F42] px-5 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] dark:bg-sky-400 dark:text-slate-950 dark:hover:bg-sky-300">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    <span>Kembali ke Beranda</span>
                </a>
                <a href="{{ route('login') }}"
                    class="inline-flex h-11 items-center justify-center rounded-xl border border-[#DDD6C7] bg-[#F4F2EC] px-5 text-sm font-semibold text-[#0B1F42] transition hover:border-[#1D4ED8]/50 hover:bg-[#EEF3FB] dark:border-white/15 dark:bg-white/[0.06] dark:text-white dark:hover:bg-white/[0.12]">
                    Masuk
                </a>
            </div>
        </div>
    </section>
</main>

@include('partials.footer-utama')
@endsection
