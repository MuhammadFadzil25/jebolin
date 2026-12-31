@extends('layouts.utama')

@section('judul', 'Verifikasi Rapor '.$kode.' — jebolin.com')

@section('konten')
@include('partials.navbar-utama')

<main class="mx-auto max-w-xl px-4 py-16 sm:px-6">
    <div class="overflow-hidden rounded-3xl border border-[#E6E1D6] bg-[#FCFBF8] shadow-lg dark:border-white/10 dark:bg-[#0D1A33]">
        <div class="bg-[#0B1F42] px-6 py-5 text-white">
            <div class="font-display text-lg font-bold">Verifikasi Keaslian Rapor</div>
            <div class="mt-0.5 font-mono-tech text-xs text-amber-300">{{ $kode }}</div>
        </div>

        <div class="p-6 text-sm text-[#0B1F42] dark:text-slate-100">
            @if ($sesi)
                <div class="mb-5 flex items-center gap-3 rounded-2xl border {{ $sesi->integritas_bersih ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-amber-300 bg-[#FEF9EC] text-[#78350F]' }} p-4">
                    <i data-lucide="{{ $sesi->integritas_bersih ? 'shield-check' : 'alert-triangle' }}" class="h-6 w-6 shrink-0"></i>
                    <div class="text-xs font-semibold">
                        {{ $sesi->integritas_bersih ? 'TERVERIFIKASI ASLI · Integritas Bersih (0 Pelanggaran)' : 'TERCATAT DENGAN '.$sesi->jumlah_pelanggaran.' PELANGGARAN' }}
                    </div>
                </div>

                <dl class="space-y-3 text-xs">
                    <div class="flex justify-between gap-2 border-b border-[#E6E1D6] pb-2 dark:border-white/10">
                        <dt class="text-slate-500">Peserta</dt>
                        <dd class="font-semibold">{{ $namaDisensor }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 border-b border-[#E6E1D6] pb-2 dark:border-white/10">
                        <dt class="text-slate-500">Paket Ujian</dt>
                        <dd class="text-right font-semibold">{{ $sesi->paketTryout?->judul ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2 border-b border-[#E6E1D6] pb-2 dark:border-white/10">
                        <dt class="text-slate-500">Skor Akhir</dt>
                        <dd class="font-display text-base font-bold tabular text-[#1D4ED8] dark:text-sky-300">
                            {{ rtrim(rtrim(number_format($sesi->total_skor, 1, '.', ''), '0'), '.') }} / {{ rtrim(rtrim(number_format($sesi->skor_maksimal, 1, '.', ''), '0'), '.') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2 border-b border-[#E6E1D6] pb-2 dark:border-white/10">
                        <dt class="text-slate-500">Ambang Batas</dt>
                        <dd class="font-semibold {{ $sesi->lulus_ambang_batas ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-700 dark:text-rose-400' }}">
                            {{ $sesi->lulus_ambang_batas ? 'Lulus Passing Grade' : 'Belum Lulus PG' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Waktu Selesai</dt>
                        <dd class="font-semibold">{{ $sesi->selesai_pada?->translatedFormat('d M Y, H:i') }} WIB</dd>
                    </div>
                </dl>
            @else
                <div class="py-6 text-center">
                    <h2 class="font-display text-lg font-bold text-rose-700 dark:text-rose-400">Kode Verifikasi Tidak Ditemukan</h2>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">Pastikan kode yang dipindai berasal dari Kartu Rapor resmi jebolin.com.</p>
                </div>
            @endif
        </div>
    </div>
</main>

@include('partials.footer-utama')
@endsection
