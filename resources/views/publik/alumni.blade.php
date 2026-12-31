@extends('layouts.utama')

@section('judul', 'Alumni & Penilaian — jebolin.com')

@section('konten')
@include('partials.navbar-utama')

<section class="bg-gradient-to-br from-[#060C1A] via-[#0E1E42] to-[#0A303B] py-14 text-white">
    <div class="mx-auto grid max-w-7xl gap-8 px-4 sm:px-6 lg:grid-cols-12 lg:items-center lg:px-8">
        <div class="lg:col-span-7">
            <h1 class="font-display text-3xl font-bold tracking-tight sm:text-4xl">Alumni &amp; Penilaian</h1>
            <p class="mt-2 text-base text-blue-100/90">Rekam skor dan cerita peserta langsung dari ruang simulasi.</p>
        </div>

        <div class="rounded-2xl border border-white/15 bg-[#0D1A33] p-6 text-white shadow-xl lg:col-span-5">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <div class="font-display text-4xl font-bold tabular text-amber-300">{{ number_format($rataRating, 1) }}</div>
                    <div class="mt-1 flex items-center gap-0.5 text-amber-400">
                        @for ($i = 1; $i <= 5; $i++)
                            <i data-lucide="star" class="h-4 w-4 {{ $i <= round($rataRating) ? 'fill-amber-400 text-amber-400' : 'text-slate-600' }}"></i>
                        @endfor
                    </div>
                </div>
                <div class="text-right text-sm text-slate-300">{{ $totalUlasan }} ulasan</div>
            </div>

            <div class="mt-5 space-y-2">
                @foreach ($distribusi as $bintang => $info)
                    <div class="flex items-center gap-3 text-xs font-medium">
                        <span class="w-10 tabular text-slate-300">{{ $bintang }} ★</span>
                        <div class="h-2 flex-1 overflow-hidden rounded-full bg-white/10">
                            <div class="h-full rounded-full bg-amber-400" style="width: {{ $info['persen'] }}%"></div>
                        </div>
                        <span class="w-10 text-right tabular text-slate-400">{{ $info['persen'] }}%</span>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<main class="bg-[#F4F2EC] dark:bg-transparent">
<div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
    <div class="flex flex-wrap items-center gap-2">
        <a href="{{ route('alumni') }}"
            class="rounded-full px-4 py-2 text-xs font-semibold {{ ! $jalurFilter ? 'bg-emerald-400 text-slate-950' : 'border border-slate-300 bg-white text-slate-700 dark:border-slate-700 dark:bg-[#0D1A33] dark:text-slate-200' }}">
            Semua Jalur
        </a>
        @foreach ($daftarJalur as $jalur)
            <a href="{{ route('alumni', ['jalur' => $jalur->slug]) }}"
                class="rounded-full px-4 py-2 text-xs font-semibold {{ $jalurFilter === $jalur->slug ? 'text-white' : 'border border-slate-300 bg-white text-slate-700 dark:border-slate-700 dark:bg-[#0D1A33] dark:text-slate-200' }}"
                @if ($jalurFilter === $jalur->slug) style="background-color: {{ $jalur->warna_primer }}" @endif>
                {{ $jalur->nama_sub_brand }}
            </a>
        @endforeach
    </div>

    @php
        $cutoutList = $daftarUlasan->whereNotNull('foto_cutout_path')->values();
        $biasaList = $daftarUlasan->whereNull('foto_cutout_path')->values();
    @endphp

    @if ($cutoutList->isNotEmpty())
        <div class="mt-10">
            @include('partials.alumni-cutout-grid', ['daftarAlumni' => $cutoutList])
        </div>
    @endif

    @if ($cutoutList->isEmpty() && $biasaList->isEmpty())
        <div class="mt-10 rounded-2xl border border-dashed border-slate-300 bg-white/80 p-10 text-center dark:border-white/15 dark:bg-[#0D1A33]">
            <h2 class="font-display text-lg font-bold text-slate-900 dark:text-white">Ulasan peserta sedang dikumpulkan</h2>
            <p class="mx-auto mt-2 max-w-xl text-sm text-slate-600 dark:text-slate-300">
                Setiap ulasan dan peningkatan skor yang tampil di halaman ini berasal langsung dari peserta terverifikasi yang telah menyelesaikan tryout di jebolin.com.
            </p>
            <a href="{{ route('daftar') }}" class="mt-5 inline-flex items-center gap-2 rounded-xl bg-[#0B1F42] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] dark:bg-emerald-400 dark:text-slate-950 dark:hover:bg-emerald-300">
                Daftar &amp; Ikuti Tryout Gratis
            </a>
        </div>
    @endif

    @if ($biasaList->isNotEmpty())
        <div class="mt-12 grid gap-5 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($biasaList as $ulasan)
                <article class="flex flex-col justify-between rounded-2xl border border-slate-300 bg-white p-6 dark:border-white/10 dark:bg-[#0F1F40]">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-0.5 text-amber-400">
                                @for ($i = 1; $i <= 5; $i++)
                                    <i data-lucide="star" class="h-4 w-4 {{ $i <= $ulasan->rating ? 'fill-amber-400 text-amber-400' : 'text-slate-400 dark:text-slate-600' }}"></i>
                                @endfor
                            </div>
                            <span class="rounded-md px-2 py-0.5 text-xs font-semibold text-white" style="background-color: {{ $ulasan->jalurUjian?->warna_primer ?? '#1E3A8A' }}">
                                {{ $ulasan->jalurUjian?->nama_sub_brand }}
                            </span>
                        </div>
                        <p class="mt-4 text-sm leading-relaxed text-slate-700 dark:text-blue-50">"{{ $ulasan->komentar }}"</p>
                    </div>
                    <div class="mt-5 flex items-end justify-between border-t border-slate-200 pt-4 dark:border-white/10">
                        <div>
                            <div class="text-sm font-semibold text-slate-900 dark:text-white">{{ $ulasan->nama_tampil }}</div>
                            <div class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $ulasan->instansi_tujuan }}{{ $ulasan->tahun_lulus ? ' · '.$ulasan->tahun_lulus : '' }}</div>
                        </div>
                        @if ($ulasan->skor_awal && $ulasan->skor_akhir)
                            <div class="text-xs font-bold tabular text-emerald-700 dark:text-emerald-300">{{ $ulasan->skor_awal }} → {{ $ulasan->skor_akhir }}</div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
</main>

@include('partials.footer-utama')
@endsection
