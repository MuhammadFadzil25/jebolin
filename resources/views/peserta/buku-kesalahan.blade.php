@extends('layouts.dashboard')

@section('judul', 'Klinik Evaluasi — jebolin.com')
@section('judul_halaman', 'Klinik Evaluasi')

@section('konten')
@php
    $totalSemua = max(1, $ringkasan['total_belum_dikuasai'] + $ringkasan['total_sudah_dikuasai']);
    $persenKuasai = (int) round(($ringkasan['total_sudah_dikuasai'] / $totalSemua) * 100);
@endphp

<div x-data="{ filterAlasan: 'semua' }" class="space-y-6">
    {{-- HERO SERAGAM DASHBOARD --}}
    <section class="relative overflow-hidden rounded-[26px] border border-[#0B1F42]/20 bg-gradient-to-br from-[#081733] via-[#0E2759] to-[#133A85] text-white shadow-[0_22px_52px_-26px_rgba(8,23,51,0.55)]">
        <div class="flex h-[4px] w-full" aria-hidden="true">
            <span class="w-[56%] bg-[#1D4ED8]"></span>
            <span class="w-[26%] bg-[#38BDF8]"></span>
            <span class="w-[18%] bg-[#D97706]"></span>
        </div>

        <div class="relative px-6 py-7 sm:px-8 sm:py-8">
            <div class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-sky-400/15 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 right-1/3 h-40 w-40 rounded-full bg-amber-400/10 blur-2xl" aria-hidden="true"></div>

            <div class="relative flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                <div class="min-w-0 max-w-2xl">
                    <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-white sm:text-[2rem]">
                        Klinik Evaluasi &amp; Pemulihan Skor
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-sky-100/90">
                        Diagnosa otomatis seluruh soal yang salah, ceroboh, atau ragu. Ulangi gratis sampai pola kesalahan benar-benar hilang.
                    </p>
                </div>
                <form method="POST" action="{{ route('buku-kesalahan.rombak') }}" class="relative shrink-0"
                    @submit.prevent="window.JebolinModal.konfirmasiRombak($el, {{ (int) $ringkasan['total_belum_dikuasai'] }})">
                    @csrf
                    <button type="submit" {{ $ringkasan['total_belum_dikuasai'] === 0 ? 'disabled' : '' }}
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#D97706] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#B45309] disabled:cursor-not-allowed disabled:opacity-50">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        <span>Mulai Perbaikan Gratis ({{ min(15, $ringkasan['total_belum_dikuasai']) }} Soal)</span>
                    </button>
                </form>
            </div>

            <div class="relative mt-6 grid grid-cols-2 gap-3 border-t border-white/15 pt-5 lg:grid-cols-4">
                <div class="rounded-2xl border border-amber-300/35 bg-amber-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-amber-200">Perlu Diperbaiki</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $ringkasan['total_belum_dikuasai'] }}</div>
                </div>
                <div class="rounded-2xl border border-emerald-300/35 bg-emerald-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-emerald-200">Sudah Dikuasai</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $ringkasan['total_sudah_dikuasai'] }}</div>
                </div>
                <div class="rounded-2xl border border-sky-300/35 bg-sky-500/15 px-4 py-3.5">
                    <div class="flex items-center justify-between text-[11px] font-medium text-sky-200">
                        <span>Tingkat Pemulihan</span>
                        <span class="font-bold tabular text-white">{{ $persenKuasai }}%</span>
                    </div>
                    <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-white/15">
                        <div class="h-full rounded-full bg-[#38BDF8]" style="width: {{ $persenKuasai }}%"></div>
                    </div>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3.5">
                    <div class="text-[11px] font-medium text-sky-200">Biaya Latihan</div>
                    <div class="mt-1 font-display text-2xl font-bold text-amber-300">Gratis</div>
                </div>
            </div>
        </div>
    </section>

    <div class="flex flex-wrap gap-2">
        @foreach (['semua' => 'Semua Diagnosa', 'salah' => 'Salah Konsep', 'ceroboh' => 'Ceroboh', 'ragu' => 'Ragu-Ragu'] as $val => $label)
            <button type="button" @click="filterAlasan = '{{ $val }}'"
                class="rounded-xl px-4 py-2 text-xs font-semibold transition"
                :class="filterAlasan === '{{ $val }}' ? 'bg-[#0B1F42] text-white' : 'border border-[#E6E1D6] bg-[#FCFBF8] text-slate-700 hover:bg-[#ECE8DE]'">
                {{ $label }}
            </button>
        @endforeach
    </div>

    <div class="space-y-5">
        @forelse ($ringkasan['kelompok'] as $grup)
            <section class="overflow-hidden rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#E6E1D6] bg-[#F4F2EC] px-6 py-4">
                    <h3 class="font-display text-base font-bold text-[#0B1F42]">{{ $grup['judul'] }}</h3>
                    <div class="flex items-center gap-2">
                        @if (! empty($grup['video_mr_bayu']))
                            <a href="{{ $grup['video_mr_bayu']['url'] }}" target="_blank" rel="noopener"
                                class="inline-flex items-center gap-1 rounded-lg bg-[#0B1F42] px-2.5 py-1 text-[11px] font-semibold text-amber-300 hover:bg-[#1D4ED8]">
                                <i data-lucide="play" class="h-3 w-3"></i>
                                <span>Video Mr. Bayu</span>
                            </a>
                        @endif
                        <span class="rounded-lg bg-amber-100 px-2.5 py-1 text-xs font-semibold tabular text-[#8B5E15]">{{ $grup['jumlah'] }} soal</span>
                    </div>
                </div>
                <div class="divide-y divide-[#EDE8DC] p-6">
                    @foreach ($grup['daftar'] as $item)
                        <div x-show="filterAlasan === 'semua' || filterAlasan === '{{ $item['alasan_masuk'] }}'" class="py-4 first:pt-0 last:pb-0">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-semibold {{ $item['alasan_masuk'] === 'ceroboh' ? 'text-[#C27803]' : 'text-rose-700' }}">
                                        Diagnosa: {{ ucfirst($item['alasan_masuk']) }} · Salah {{ $item['jumlah_salah'] }}×
                                    </span>
                                    <span class="rounded bg-[#EEF3FB] px-2 py-0.5 text-[10px] font-semibold text-[#1D4ED8]">
                                        {{ $item['tahap_label'] }} · Ulang {{ $item['jadwal_ulang'] }}
                                    </span>
                                </div>
                                <span class="rounded bg-[#E8EFFA] px-2 py-0.5 text-xs font-bold text-[#1D4ED8]">Kunci {{ $item['kunci_label'] }}</span>
                            </div>
                            <p class="mt-1.5 text-sm font-semibold text-[#0B1F42]">{{ $item['pertanyaan'] }}</p>
                            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">{{ $item['pembahasan'] }}</p>
                        </div>
                    @endforeach
                </div>
            </section>
        @empty
            <div class="rounded-[22px] border border-emerald-200 bg-emerald-50/60 p-10 text-center">
                <h3 class="font-display text-xl font-bold text-[#0B1F42]">Tidak ada soal tertunda</h3>
                <p class="mt-2 text-sm text-slate-600">Semua soal yang pernah salah sudah dikuasai, atau Anda belum mengerjakan tryout.</p>
                <a href="{{ route('dashboard') }}" class="mt-5 inline-flex rounded-xl bg-[#0B1F42] px-5 py-2.5 text-sm font-semibold text-white">Kembali ke Dashboard</a>
            </div>
        @endforelse
    </div>
</div>
@endsection
