@extends('layouts.utama')

@section('judul', 'Produk & Paket — jebolin.com')

@section('konten')
@include('partials.navbar-utama')

<section class="bg-gradient-to-br from-[#060C1A] via-[#0E1E42] to-[#0A303B] py-14 text-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h1 class="font-display text-3xl font-bold tracking-tight sm:text-4xl">Produk &amp; Skema Biaya</h1>
        <p class="mt-2 max-w-2xl text-base text-blue-100/90">3 paket gratis (1× ikut) di setiap jalur, lalu Rp5.000 per paket pendalaman.</p>
    </div>
</section>

<main class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
    <div class="grid gap-6 md:grid-cols-2">
        <div class="rounded-2xl border border-emerald-500/30 bg-[#0C2926] p-7 text-white">
            <h2 class="font-display text-2xl font-bold">3 Paket Gratis</h2>
            <div class="mt-2 font-display text-3xl font-bold tabular text-emerald-300">Rp0</div>
            <ul class="mt-5 space-y-2.5 text-sm text-emerald-50/90">
                <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-emerald-300"></i> 1× ikut gratis per akun untuk tiap paket</li>
                <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-emerald-300"></i> Masuk Leaderboard Formasi pilihan</li>
                <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-emerald-300"></i> Rapor analitik Top 1% &amp; Buku Salah</li>
            </ul>
        </div>

        <div class="rounded-2xl border border-sky-500/30 bg-[#0B233E] p-7 text-white">
            <h2 class="font-display text-2xl font-bold">Paket Pendalaman HOTS</h2>
            <div class="mt-2 font-display text-3xl font-bold tabular text-sky-300">Rp5.000 <span class="text-sm font-medium text-sky-200/80">/ paket</span></div>
            <ul class="mt-5 space-y-2.5 text-sm text-sky-50/90">
                <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-sky-300"></i> Bayar satuan QRIS tanpa langganan</li>
                <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-sky-300"></i> Mode ujian layar penuh + Badge Integritas</li>
                <li class="flex items-center gap-2"><i data-lucide="check-circle-2" class="h-4 w-4 text-sky-300"></i> Pembahasan lengkap &amp; Auto-Drill gratis</li>
            </ul>
        </div>
    </div>

    <div class="mt-12 space-y-6">
        @foreach ($daftarJalur as $jalur)
            <section class="rounded-2xl border border-slate-300 bg-white p-6 dark:border-slate-800 dark:bg-[#0D1A33]">
                <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 pb-4 dark:border-white/10">
                    <div class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl font-space text-xs font-bold text-white" style="background-color: {{ $jalur->warna_primer }}">
                            {{ strtoupper(substr($jalur->slug, 0, 3)) }}
                        </span>
                        <div>
                            <h2 class="font-display text-xl font-bold text-slate-900 dark:text-white">{{ $jalur->nama_sub_brand }}</h2>
                            <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $jalur->formasi_seleksi_count }} formasi · {{ $jalur->paketTryout->count() }} paket</p>
                        </div>
                    </div>
                    <a href="{{ route('beranda.jalur', ['slug' => $jalur->slug]) }}"
                        class="rounded-xl px-4 py-2 text-sm font-semibold text-white transition hover:opacity-95"
                        style="background-color: {{ $jalur->warna_primer }}">
                        Buka {{ $jalur->nama_sub_brand }}
                    </a>
                </div>

                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($jalur->paketTryout as $paket)
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-white/10 dark:bg-[#071126]">
                            <div class="flex items-start justify-between gap-2">
                                <div class="text-sm font-semibold text-slate-900 dark:text-white">{{ $paket->judul }}</div>
                                <span class="whitespace-nowrap rounded-md px-2 py-0.5 text-xs font-semibold tabular {{ $paket->is_gratis ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-300' : 'bg-sky-500/20 text-sky-700 dark:text-sky-300' }}">
                                    {{ $paket->is_gratis ? 'Gratis 1×' : 'Rp'.number_format($paket->harga_rupiah, 0, ',', '.') }}
                                </span>
                            </div>
                            <div class="mt-1.5 text-xs font-medium text-slate-500 dark:text-slate-400">{{ $paket->ringkasan }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
</main>
@include('partials.footer-utama')
@endsection
