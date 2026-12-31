@extends('layouts.utama')

@section('judul', 'Aksi Nyata — jebolin.com')

@section('konten')
@include('partials.navbar-utama')

<section class="bg-gradient-to-br from-[#060C1A] via-[#0E1E42] to-[#0A303B] py-14 text-white">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <h1 class="font-display text-3xl font-bold tracking-tight sm:text-4xl">Aksi Nyata Jebolin</h1>
        <p class="mt-2 max-w-2xl text-base text-blue-100/90">Kegiatan terbuka, riset kisi-kisi, dan pendampingan langsung bersama pejuang seleksi.</p>
    </div>
</section>

<main class="bg-[#F4F2EC] dark:bg-transparent">
<div class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
    @if ($daftarAksi->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white/80 p-10 text-center dark:border-white/15 dark:bg-[#0D1A33]">
            <h2 class="font-display text-lg font-bold text-slate-900 dark:text-white">Belum ada catatan kegiatan publik</h2>
            <p class="mx-auto mt-2 max-w-xl text-sm text-slate-600 dark:text-slate-300">
                Dokumentasi resmi Tryout Akbar, sesi bedah kisi-kisi, dan kegiatan komunitas akan diterbitkan langsung melalui panel pengelola setelah pelaksanaan.
            </p>
        </div>
    @else
        <div class="grid gap-6 md:grid-cols-2">
            @foreach ($daftarAksi as $aksi)
                <article class="flex flex-col justify-between rounded-2xl border border-slate-300 bg-white p-6 dark:border-white/10 dark:bg-[#0D1A33]">
                    <div>
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <span class="rounded-lg bg-emerald-500/15 px-2.5 py-1 text-xs font-semibold text-emerald-700 dark:text-emerald-300">{{ $aksi->kategori }}</span>
                            <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $aksi->tanggal_kegiatan->translatedFormat('d M Y') }} · {{ $aksi->lokasi }}</span>
                        </div>
                        <h2 class="mt-4 font-display text-xl font-bold text-slate-900 dark:text-white">{{ $aksi->judul }}</h2>
                        <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $aksi->ringkasan }}</p>
                    </div>

                    <div class="mt-6 flex items-center justify-between border-t border-slate-200 pt-4 dark:border-white/10">
                        <span class="font-display text-lg font-bold text-amber-600 dark:text-amber-300">{{ $aksi->dampak_angka }}</span>
                        <a href="{{ route('beranda.jalur', ['slug' => 'cpns']) }}" class="text-sm font-semibold text-emerald-700 underline underline-offset-4 dark:text-emerald-300">Buka jebolinASN</a>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</div>
</main>

@include('partials.footer-utama')
@endsection
