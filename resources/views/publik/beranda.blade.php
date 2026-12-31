@extends('layouts.utama')

@section('judul', $jalurAktif->nama_sub_brand.' — '.$judulRingkas)

@section('konten')
@include('partials.navbar-utama')

@php
    $paketGratis = $jalurAktif->paketTryout->where('is_gratis', true)->values()->take(3);
    $paketBerbayar = $jalurAktif->paketTryout->where('is_gratis', false)->values();
    $kodeSubtesList = $materiPerSubtes->keys()->values()->all();
    $subtesAwal = $kodeSubtesList[0] ?? '';
@endphp

<!-- 1. HERO CLEAN & PROFESIONAL (Adaptif Terang / Gelap) + FOTO INTERAKTIF PEGANG HP -->
<section class="relative overflow-hidden bg-gradient-to-br from-[#EDF4FF] via-[#F7FAFF] to-[#E4F1FF] text-slate-900 dark:from-[#050B18] dark:via-[#0A1A3A] dark:to-[#082433] dark:text-white"
    x-data="{
        qFormasi: '',
        hasilFormasi: [],
        sedangCari: false,
        rx: 0,
        ry: 0,
        sheenX: 50,
        sheenY: 50,
        aktifHover: false,
        gerak(e) {
            const rect = e.currentTarget.getBoundingClientRect();
            const px = (e.clientX - rect.left) / rect.width;
            const py = (e.clientY - rect.top) / rect.height;
            this.ry = ((px - 0.5) * 7).toFixed(2);
            this.rx = ((0.5 - py) * 7).toFixed(2);
            this.sheenX = (px * 100).toFixed(1);
            this.sheenY = (py * 100).toFixed(1);
            this.aktifHover = true;
        },
        reset() {
            this.rx = 0;
            this.ry = 0;
            this.aktifHover = false;
        },
        async cariFormasi() {
            this.sedangCari = true;
            try {
                const params = new URLSearchParams({ jalur: '{{ $jalurAktif->slug }}', limit: '6' });
                if (this.qFormasi.trim()) params.set('q', this.qFormasi.trim());
                const resp = await fetch('{{ route('api.v1.formasi.index') }}?' + params.toString(), { headers: { 'Accept': 'application/json' } });
                const json = await resp.json();
                this.hasilFormasi = json.data || [];
            } catch (e) {
                this.hasilFormasi = [];
            } finally {
                this.sedangCari = false;
            }
        }
    }" x-init="cariFormasi()">
    <div class="pointer-events-none absolute -left-24 top-0 h-96 w-96 rounded-full bg-emerald-500/15 blur-3xl"></div>
    <div class="pointer-events-none absolute right-0 top-12 h-96 w-96 rounded-full bg-sky-500/15 blur-3xl"></div>

    <div class="relative mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 sm:py-18 lg:grid-cols-12 lg:items-center lg:gap-14 lg:px-8">
        <div class="lg:col-span-5">
            <x-logo-jebolin :suffix="$suffixLogo" :warnaAksen="$jalurAktif->slug === 'bumn' ? '#38BDF8' : ($jalurAktif->slug === 'pppk' ? '#FBBF24' : ($jalurAktif->slug === 'kedinasan' ? '#FB7185' : ($jalurAktif->slug === 'utbk' ? '#C084FC' : '#34D399')))" :warnaAksenTerang="$jalurAktif->slug === 'bumn' ? '#0284C7' : ($jalurAktif->slug === 'pppk' ? '#B45309' : ($jalurAktif->slug === 'kedinasan' ? '#BE123C' : ($jalurAktif->slug === 'utbk' ? '#7E22CE' : '#059669')))" ukuran="xl" :modeGelap="false" />

            <h1 class="mt-6 font-hero text-4xl font-bold leading-[1.08] tracking-[-0.03em] text-slate-900 dark:text-white sm:text-5xl">
                {{ $judulRingkas }}
            </h1>

            <p class="mt-4 max-w-md text-base leading-relaxed text-slate-600 dark:text-slate-300">
                {{ $jalurAktif->metadata_hero }}
            </p>

            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('daftar', ['fokus' => $jalurAktif->slug]) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3.5 text-sm font-semibold text-white transition hover:bg-blue-700 dark:bg-sky-400 dark:text-slate-950 dark:hover:bg-sky-300">
                    <span>Mulai 3 Paket Gratis</span>
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
                <a href="#perbandingan-materi"
                    class="rounded-xl border border-blue-200 bg-white px-5 py-3.5 text-sm font-semibold text-blue-900 transition hover:bg-blue-50 dark:border-white/15 dark:bg-white/[0.06] dark:text-white dark:hover:bg-white/[0.12]">
                    Materi 2024 vs 2026
                </a>
            </div>
        </div>

        <!-- Foto Editorial Pegang HP Bersih (Tanpa Konten Menumpuk) + Interaktif 3D Tilt -->
        <div class="lg:col-span-7" style="perspective: 1100px;">
            <div @mousemove="gerak($event)" @mouseleave="reset()"
                class="relative aspect-[4/3] w-full overflow-hidden rounded-[26px] ring-1 ring-white/15 shadow-[0_32px_80px_-24px_rgba(0,0,0,0.75)] transition-transform duration-200 ease-out"
                :style="`transform: rotateX(${rx}deg) rotateY(${ry}deg);`">
                <img src="{{ $heroFoto }}"
                    alt="Peserta {{ $jalurAktif->nama_sub_brand }} membuka aplikasi jebolin.com di ponsel"
                    class="h-full w-full object-cover object-top">
                <div class="pointer-events-none absolute inset-0 transition-opacity duration-300"
                    :class="aktifHover ? 'opacity-100' : 'opacity-0'"
                    :style="`background: radial-gradient(circle at ${sheenX}% ${sheenY}%, rgba(255,255,255,0.14), transparent 52%);`"></div>
            </div>
        </div>
    </div>

    <!-- Bar Pilih Formasi Unggulan tepat di bawah Hero -->
    <div class="relative mx-auto max-w-7xl px-4 pb-12 sm:px-6 lg:px-8">
        <div class="rounded-2xl border border-white/10 bg-[#0B162C]/90 p-5 shadow-2xl backdrop-blur sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="font-display text-lg font-bold text-white">Pilih formasi targetmu</h2>
                    <p class="text-xs text-slate-300">Ranking hanya membandingkan sesama pemilih formasi yang sama.</p>
                </div>
                <div class="relative w-full sm:w-80">
                    <input x-model="qFormasi" @input.debounce.250ms="cariFormasi()" type="text"
                        placeholder="Cari instansi atau jabatan..."
                        class="w-full rounded-xl border border-white/15 bg-[#071126] py-2.5 pl-3.5 pr-10 text-sm text-white placeholder-slate-400 focus:border-emerald-400 focus:outline-none">
                    <i data-lucide="search" class="pointer-events-none absolute right-3 top-3 h-4 w-4 text-slate-400"></i>
                </div>
            </div>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                <template x-for="f in hasilFormasi.slice(0, 3)" :key="f.id">
                    <div class="flex flex-col justify-between rounded-xl border border-white/10 bg-[#08132A] p-4 transition hover:border-emerald-400/40">
                        <div>
                            <div class="text-sm font-semibold text-white" x-text="f.ins_nm"></div>
                            <div class="mt-0.5 text-xs font-semibold text-sky-300" x-text="f.jp_nama"></div>
                            <div class="mt-1.5 text-xs text-slate-400">
                                Kuota <span class="font-semibold tabular text-slate-200" x-text="f.jml_formasi"></span> · <span x-text="f.gaji_label"></span>
                            </div>
                        </div>
                        <a href="{{ route('daftar', ['fokus' => $jalurAktif->slug]) }}"
                            class="mt-3 inline-flex items-center gap-1 text-xs font-semibold text-emerald-300 hover:text-emerald-200">
                            <span>Cek pesaing formasi ini</span>
                            <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                        </a>
                    </div>
                </template>
            </div>
        </div>
    </div>
</section>

<!-- 2. ANGKA RINGKAS & INFORMATIF -->
<section class="border-b border-slate-200 bg-slate-200/60 py-10 dark:border-slate-800 dark:bg-[#081226]">
    <div class="mx-auto grid max-w-7xl grid-cols-2 gap-4 px-4 sm:px-6 lg:grid-cols-4 lg:px-8">
        <div class="rounded-2xl border border-emerald-500/25 bg-[#0C2926] p-5 text-white">
            <div class="font-display text-2xl font-bold tabular text-emerald-300">110 Soal</div>
            <div class="mt-1 text-xs text-emerald-100/80">Durasi 100 menit standar CAT</div>
        </div>
        <div class="rounded-2xl border border-sky-500/25 bg-[#0B233E] p-5 text-white">
            <div class="font-display text-2xl font-bold tabular text-sky-300">{{ $statistik['total_formasi'] }} Formasi</div>
            <div class="mt-1 text-xs text-sky-100/80">Leaderboard khusus tiap formasi</div>
        </div>
        <div class="rounded-2xl border border-amber-500/25 bg-[#2C1E0B] p-5 text-white">
            <div class="font-display text-2xl font-bold tabular text-amber-300">3 Gratis</div>
            <div class="mt-1 text-xs text-amber-100/80">Paket pembuka, lalu Rp5.000</div>
        </div>
        <div class="rounded-2xl border border-rose-500/25 bg-[#2C111E] p-5 text-white">
            <div class="font-display text-2xl font-bold tabular text-rose-300">3× Batas</div>
            <div class="mt-1 text-xs text-rose-100/80">Pindah tab → auto-submit</div>
        </div>
    </div>
</section>

<!-- 3. APA YANG KAMU DAPATI (Bento Berwarna) -->
<section class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8">
    <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">Yang kamu dapati di {{ $jalurAktif->nama_sub_brand }}</h2>

    <div class="mt-7 grid gap-5 lg:grid-cols-12">
        <div class="flex flex-col justify-between rounded-3xl border border-amber-400/30 bg-gradient-to-br from-[#5C240E] via-[#92400E] to-[#B45309] p-7 text-white lg:col-span-6">
            <div>
                <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-white/15">
                    <i data-lucide="award" class="h-6 w-6 text-amber-100"></i>
                </span>
                <h3 class="mt-4 font-display text-2xl font-bold">Rombak habis bagian yang salah</h3>
                <p class="mt-2 text-sm text-amber-50/90">Soal salah, ceroboh, dan ragu otomatis dikemas ulang menjadi sesi perbaikan gratis sampai dikuasai.</p>
            </div>
            <div class="mt-6">
                <a href="{{ route('daftar', ['fokus' => $jalurAktif->slug]) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-white px-4 py-2.5 text-sm font-semibold text-slate-900 hover:bg-amber-50">
                    <span>Buka Buku Kesalahan</span>
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2 lg:col-span-6">
            <div class="rounded-2xl border border-sky-500/25 bg-[#0B233E] p-5 text-white">
                <i data-lucide="trophy" class="h-5 w-5 text-sky-300"></i>
                <h3 class="mt-3 font-display text-base font-bold">Ranking Formasi</h3>
                <p class="mt-1 text-xs text-sky-100/80">Garis Zona Aman Kuota &amp; 3× SKB.</p>
            </div>
            <div class="rounded-2xl border border-emerald-500/25 bg-[#0C2926] p-5 text-white">
                <i data-lucide="lock" class="h-5 w-5 text-emerald-300"></i>
                <h3 class="mt-3 font-display text-base font-bold">Ujian Terkunci</h3>
                <p class="mt-1 text-xs text-emerald-100/80">Layar penuh tanpa tombol keluar.</p>
            </div>
            <div class="rounded-2xl border border-purple-500/25 bg-[#221640] p-5 text-white">
                <i data-lucide="clock" class="h-5 w-5 text-purple-300"></i>
                <h3 class="mt-3 font-display text-base font-bold">Waktu Top 1%</h3>
                <p class="mt-1 text-xs text-purple-100/80">Banding kecepatan tiap nomor soal.</p>
            </div>
            <div class="rounded-2xl border border-rose-500/25 bg-[#2C111E] p-5 text-white">
                <i data-lucide="strikethrough" class="h-5 w-5 text-rose-300"></i>
                <h3 class="mt-3 font-display text-base font-bold">Coret Opsi</h3>
                <p class="mt-1 text-xs text-rose-100/80">Eliminasi pengecoh langsung di layar.</p>
            </div>
        </div>
    </div>
</section>

<!-- 4. 3 CARD PAKET TRYOUT GRATIS (Gaya Baru Berwarna) -->
<section class="border-y border-slate-200 bg-slate-200/60 py-14 dark:border-slate-800 dark:bg-[#081226]">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">3 Paket Tryout Gratis</h2>
            <span class="text-sm font-medium text-slate-600 dark:text-slate-400">1× kesempatan gratis per akun</span>
        </div>

        @php
            $gayaGratis = [
                ['card' => 'bg-gradient-to-br from-[#064E3B] to-[#0C2926] border-emerald-400/30', 'no' => 'text-emerald-300/20', 'btn' => 'bg-emerald-400 text-slate-950 hover:bg-emerald-300'],
                ['card' => 'bg-gradient-to-br from-[#1E3A8A] to-[#0F1F40] border-amber-400/50 shadow-2xl', 'no' => 'text-amber-300/25', 'btn' => 'bg-amber-400 text-slate-950 hover:bg-amber-300'],
                ['card' => 'bg-gradient-to-br from-[#4C1D95] to-[#1E1B4B] border-purple-400/30', 'no' => 'text-purple-300/20', 'btn' => 'bg-purple-300 text-slate-950 hover:bg-purple-200'],
            ];
        @endphp

        <div class="mt-8 grid gap-6 md:grid-cols-3">
            @foreach ($paketGratis as $idx => $paket)
                @php $g = $gayaGratis[$idx] ?? $gayaGratis[0]; @endphp
                <article class="relative flex flex-col justify-between overflow-hidden rounded-3xl border p-7 text-white transition hover:-translate-y-1 {{ $g['card'] }}">
                    <span class="pointer-events-none absolute -right-1 -top-4 font-display text-7xl font-bold tabular {{ $g['no'] }}">0{{ $idx + 1 }}</span>
                    <div class="relative">
                        <span class="inline-flex rounded-full bg-white/15 px-3 py-1 text-xs font-semibold">Gratis 1×</span>
                        <h3 class="mt-4 font-display text-xl font-bold">{{ $paket->judul }}</h3>
                        <p class="mt-1 text-sm text-white/80">{{ $paket->ringkasan }}</p>
                        @if (is_array($paket->komposisi_json))
                            <div class="mt-5 space-y-2 border-t border-white/15 pt-4 text-sm">
                                @foreach ($paket->komposisi_json as $lbl => $val)
                                    <div class="flex items-center justify-between">
                                        <span class="text-white/75">{{ $lbl }}</span>
                                        <span class="font-semibold tabular text-white">{{ $val }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                    <div class="relative mt-7">
                        <a href="{{ route('daftar', ['fokus' => $jalurAktif->slug]) }}" class="block w-full rounded-xl py-3 text-center text-sm font-semibold transition {{ $g['btn'] }}">Ambil Gratis</a>
                    </div>
                </article>
            @endforeach
        </div>

        @if ($paketBerbayar->count() > 0)
            <div class="mt-7 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-white/10 bg-[#0D1A33] p-5 text-white">
                <div>
                    <div class="font-display text-lg font-bold">Paket Pendalaman Rp5.000</div>
                    <div class="text-xs text-slate-300">{{ $paketBerbayar->count() }} paket HOTS siap dikerjakan tanpa langganan.</div>
                </div>
                <a href="{{ route('daftar', ['fokus' => $jalurAktif->slug]) }}" class="rounded-xl bg-emerald-400 px-5 py-2.5 text-sm font-semibold text-slate-950 hover:bg-emerald-300">Daftar Gratis</a>
            </div>
        @endif
    </div>
</section>

<!-- 5. STANDAR BARU PERSIAPAN SELEKSI (Khusus jebolinASN) -->
@if ($jalurAktif->slug === 'cpns')
    <section class="mx-auto max-w-7xl px-4 pt-14 sm:px-6 lg:px-8">
        <div class="rounded-3xl border border-slate-200 bg-white p-6 shadow-xs dark:border-white/10 dark:bg-[#0D1A33] sm:p-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                    Standar baru persiapan seleksi
                </h2>
                <span class="rounded-lg bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">
                    <x-brand-text suffix="ASN" /> vs Tryout Biasa
                </span>
            </div>

            <div class="mt-6 overflow-x-auto">
                <table class="w-full min-w-[600px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 text-xs font-semibold text-slate-500 dark:border-white/10 dark:text-slate-400">
                            <th class="pb-3 pr-4">Aspek Evaluasi</th>
                            <th class="pb-3 pr-4 text-emerald-700 dark:text-emerald-300"><x-brand-text suffix="ASN" /></th>
                            <th class="pb-3">Tryout Biasa</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200/80 dark:divide-white/10">
                        <tr>
                            <td class="py-3.5 pr-4 font-medium text-slate-800 dark:text-slate-200">Mode Ujian Terkunci</td>
                            <td class="py-3.5 pr-4 font-semibold text-emerald-700 dark:text-emerald-300">Layar penuh · 3× batas pelanggaran</td>
                            <td class="py-3.5 text-slate-500">Bebas pindah tab</td>
                        </tr>
                        <tr>
                            <td class="py-3.5 pr-4 font-medium text-slate-800 dark:text-slate-200">Peringkat Formasi SSCASN</td>
                            <td class="py-3.5 pr-4 font-semibold text-emerald-700 dark:text-emerald-300">Nasional &amp; khusus formasi pilihan</td>
                            <td class="py-3.5 text-slate-500">Hanya ranking umum</td>
                        </tr>
                        <tr>
                            <td class="py-3.5 pr-4 font-medium text-slate-800 dark:text-slate-200">Paket Pembuka Gratis</td>
                            <td class="py-3.5 pr-4 font-semibold text-emerald-700 dark:text-emerald-300">3 level bertahap (Dasar → HOTS)</td>
                            <td class="py-3.5 text-slate-500">1 paket umum</td>
                        </tr>
                        <tr>
                            <td class="py-3.5 pr-4 font-medium text-slate-800 dark:text-slate-200">Rombak Soal Salah</td>
                            <td class="py-3.5 pr-4 font-semibold text-emerald-700 dark:text-emerald-300">Otomatis dikemas ulang &amp; gratis</td>
                            <td class="py-3.5 text-slate-500">Cari manual di PDF</td>
                        </tr>
                        <tr>
                            <td class="py-3.5 pr-4 font-medium text-slate-800 dark:text-slate-200">Skema Biaya</td>
                            <td class="py-3.5 pr-4 font-semibold text-emerald-700 dark:text-emerald-300">Rp5.000 per paket saat butuh</td>
                            <td class="py-3.5 text-slate-500">Langganan bulanan</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
@endif

<!-- 6. PERBANDINGAN MATERI 2024 vs 2026 -->
@if ($materiPerSubtes->isNotEmpty())
    <section id="perbandingan-materi" class="mx-auto max-w-7xl px-4 py-14 sm:px-6 lg:px-8"
        x-data="{ tabSubtes: '{{ $subtesAwal }}' }">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">Perbandingan Materi 2024 vs 2026</h2>
            <div class="flex flex-wrap items-center gap-2">
                @foreach ($kodeSubtesList as $kode)
                    <button @click="tabSubtes = '{{ $kode }}'"
                        class="rounded-xl px-4 py-2 text-sm font-semibold transition"
                        :class="tabSubtes === '{{ $kode }}' ? 'bg-emerald-400 text-slate-950' : 'border border-slate-300 bg-white text-slate-700 dark:border-slate-700 dark:bg-[#0D1A33] dark:text-slate-200'">
                        {{ $kode }}
                    </button>
                @endforeach
            </div>
        </div>

        @foreach ($materiPerSubtes as $kode => $barisMateri)
            <div x-show="tabSubtes === '{{ $kode }}'" x-cloak class="mt-6 overflow-x-auto rounded-2xl border border-slate-300 bg-white dark:border-slate-800 dark:bg-[#0D1A33]">
                <table class="w-full min-w-[780px] text-left text-sm">
                    <thead>
                        <tr class="border-b border-slate-200 bg-slate-100 text-xs font-semibold text-slate-600 dark:border-slate-800 dark:bg-[#071126] dark:text-slate-300">
                            <th class="px-5 py-3.5">Modul</th>
                            <th class="px-5 py-3.5">2024</th>
                            <th class="px-5 py-3.5">2026</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Fokus</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-200 dark:divide-slate-800">
                        @foreach ($barisMateri as $row)
                            @php
                                $badge = match ($row->status_perubahan) {
                                    'baru' => ['bg-emerald-500/20 text-emerald-700 dark:text-emerald-300', 'Baru 2026'],
                                    'diperluas' => ['bg-sky-500/20 text-sky-700 dark:text-sky-300', 'Diperluas'],
                                    'dihapus' => ['bg-rose-500/20 text-rose-700 dark:text-rose-300', 'Dihapus'],
                                    default => ['bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200', '✓ Tetap'],
                                };
                            @endphp
                            <tr class="{{ $row->status_perubahan === 'dihapus' ? 'bg-rose-500/5' : '' }}">
                                <td class="px-5 py-3.5 font-semibold text-slate-900 dark:text-white">{{ $row->nama_modul }}</td>
                                <td class="px-5 py-3.5 text-slate-600 dark:text-slate-400">{{ $row->materi_lama }}</td>
                                <td class="px-5 py-3.5 font-medium text-slate-900 dark:text-slate-100">{{ $row->materi_baru }}</td>
                                <td class="px-5 py-3.5"><span class="inline-flex whitespace-nowrap rounded-md px-2.5 py-1 text-xs font-semibold {{ $badge[0] }}">{{ $badge[1] }}</span></td>
                                <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300">{{ $row->catatan_analis }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </section>
@endif

<!-- 6. ALUMNI KAMI SUDAH DI MANA SAJA -->
@include('partials.sebaran-instansi', [
    'daftarInstansi' => $daftarInstansi,
    'subBrand' => $jalurAktif->nama_sub_brand,
    'warnaPrimer' => $jalurAktif->warna_primer,
])

<!-- 7. ALUMNI CUTOUT 3 KIRI 3 KANAN (TANPA BACKGROUND) -->
<section class="mx-auto max-w-7xl px-4 py-16 sm:px-6 lg:px-8">
    <div class="mb-10 flex flex-wrap items-end justify-between gap-4">
        <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">Alumni {{ $jalurAktif->nama_sub_brand }}</h2>
        <a href="{{ route('alumni') }}" class="text-sm font-semibold text-emerald-700 underline underline-offset-4 dark:text-emerald-300">Lihat semua</a>
    </div>

    @if ($ulasanCutout->isNotEmpty())
        @include('partials.alumni-cutout-grid', ['daftarAlumni' => $ulasanCutout])
    @else
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white/80 p-8 text-center text-sm text-slate-600 dark:border-white/15 dark:bg-[#0D1A33] dark:text-slate-300">
            Ulasan alumni {{ $jalurAktif->nama_sub_brand }} akan tampil otomatis dari peserta yang telah menyelesaikan tryout.
        </div>
    @endif
</section>

<!-- 8. AKSI NYATA -->
<section class="border-t border-slate-200 bg-slate-200/60 py-14 dark:border-slate-800 dark:bg-[#081226]">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">Aksi nyata</h2>
            <a href="{{ route('aksi-nyata') }}" class="text-sm font-semibold text-emerald-700 underline underline-offset-4 dark:text-emerald-300">Selengkapnya</a>
        </div>
        @if ($aksiNyata->isNotEmpty())
            <div class="mt-7 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($aksiNyata as $aksi)
                    <article class="flex flex-col justify-between rounded-2xl border border-slate-300 bg-white p-5 dark:border-white/10 dark:bg-[#0F1F40]">
                        <div>
                            <span class="rounded-md bg-emerald-500/15 px-2 py-0.5 text-xs font-semibold text-emerald-700 dark:text-emerald-300">{{ $aksi->kategori }}</span>
                            <h3 class="mt-3 font-display text-base font-bold text-slate-900 dark:text-white">{{ $aksi->judul }}</h3>
                        </div>
                        <div class="mt-4 border-t border-slate-200 pt-3 font-display text-sm font-bold text-amber-600 dark:text-amber-300">{{ $aksi->dampak_angka }}</div>
                    </article>
                @endforeach
            </div>
        @else
            <div class="mt-7 rounded-2xl border border-dashed border-slate-300 bg-white/80 p-8 text-center text-sm text-slate-600 dark:border-white/15 dark:bg-[#0F1F40] dark:text-slate-300">
                Dokumentasi resmi kegiatan terbuka akan diterbitkan setelah pelaksanaan.
            </div>
        @endif
    </div>
</section>

@include('partials.footer-utama')
@endsection
