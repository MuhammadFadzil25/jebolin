@extends('layouts.dashboard')

@section('judul', 'Paket Tryout — jebolin.com')
@section('judul_halaman', 'Paket Tryout')

@section('konten')
@php
    $suffixAktif = match ($jalurAktif->slug) {
        'bumn' => 'BUMN',
        'pppk' => 'PPPK',
        'kedinasan' => 'Kedinasan',
        'utbk' => 'PTN',
        default => 'ASN',
    };
    $totalHargaBundle = (int) config('jebolin.harga_bundle_default', 12000);
@endphp

<div x-data="{
    tab: 'semua',
    modalBayar: false,
    modeBeli: 'satuan',
    hargaBundle: {{ $totalHargaBundle }},
    metodeBayar: 'qris',
    paketBayarSlug: '',
    paketBayarJudul: '',
    paketBayarHarga: 5000,
    memuatInvoice: false,
    invoiceAktif: null,
    qrisImageDataUrl: '',
    statusPollingTimer: null,
    countdownTimer: null,
    sisaDetikQr: 900,
    statusLunasLive: false,
    get labelCountdownQr() {
        const m = String(Math.floor(this.sisaDetikQr / 60)).padStart(2, '0');
        const d = String(this.sisaDetikQr % 60).padStart(2, '0');
        return m + ':' + d;
    },
    hentikanTimerBayar() {
        if (this.statusPollingTimer) { clearInterval(this.statusPollingTimer); this.statusPollingTimer = null; }
        if (this.countdownTimer) { clearInterval(this.countdownTimer); this.countdownTimer = null; }
    },
    mulaiPollingStatus(invoiceId) {
        this.hentikanTimerBayar();
        this.sisaDetikQr = 900;
        this.statusLunasLive = false;
        this.countdownTimer = setInterval(() => {
            if (this.sisaDetikQr > 0) this.sisaDetikQr--;
            else this.hentikanTimerBayar();
        }, 1000);
        this.statusPollingTimer = setInterval(async () => {
            if (!this.modalBayar || !invoiceId) { this.hentikanTimerBayar(); return; }
            try {
                const r = await fetch('{{ url('/pembayaran') }}/' + invoiceId + '/status', { headers: { 'Accept': 'application/json' } });
                const j = await r.json();
                if (r.ok && j.data && j.data.is_lunas) {
                    this.statusLunasLive = true;
                    this.hentikanTimerBayar();
                    if (window.JebolinModal) window.JebolinModal.toastSukses('Pembayaran terverifikasi! Paket aktif.');
                    setTimeout(() => window.location.reload(), 1600);
                }
            } catch (e) {}
        }, 5000);
    },
    get totalBayarAktif() {
        return this.modeBeli === 'semua' ? this.hargaBundle : this.paketBayarHarga;
    },
    formatRupiah(angka) {
        return 'Rp' + new Intl.NumberFormat('id-ID').format(angka || 0);
    },
    async bukaModalBayar(slug, judul, harga, mode = 'satuan') {
        this.paketBayarSlug = slug;
        this.paketBayarJudul = judul;
        this.paketBayarHarga = harga;
        this.modeBeli = mode;
        this.metodeBayar = 'qris';
        this.modalBayar = true;
        await this.buatInvoiceReal();
    },
    async gantiModeBeli(mode) {
        if (this.modeBeli === mode) return;
        this.modeBeli = mode;
        await this.buatInvoiceReal();
    },
    async buatInvoiceReal() {
        this.memuatInvoice = true;
        this.invoiceAktif = null;
        this.qrisImageDataUrl = '';
        try {
            const resp = await fetch('{{ route('pembayaran.buat-invoice') }}', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                },
                body: JSON.stringify({
                    mode: this.modeBeli,
                    paket_slug: this.paketBayarSlug,
                    metode: this.metodeBayar,
                }),
            });
            const json = await resp.json();
            if (resp.ok && json.success && json.data) {
                this.invoiceAktif = json.data;
                if (window.JebolinQr && json.data.payload_qris) {
                    this.qrisImageDataUrl = await window.JebolinQr.renderDataUrl(json.data.payload_qris, { width: 220, dark: '#0B1F42', light: '#FFFFFF' });
                }
                this.mulaiPollingStatus(json.data.id);
            }
        } finally {
            this.memuatInvoice = false;
        }
    },
    salinTeks(teks, pesan) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(teks).then(() => {
                if (window.JebolinModal) window.JebolinModal.toastSukses(pesan);
            });
        }
    },
    async konfirmasiBayar() {
        if (!this.invoiceAktif) return;
        const resp = await fetch('{{ url('/pembayaran') }}/' + this.invoiceAktif.id + '/konfirmasi', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
            },
        });
        const json = await resp.json();
        this.modalBayar = false;
        if (window.Swal) {
            window.Swal.fire({
                icon: resp.ok ? 'success' : 'error',
                title: resp.ok ? 'Menunggu verifikasi mutasi' : 'Konfirmasi gagal',
                text: json.message || 'Terjadi kendala saat menyimpan konfirmasi.',
                confirmButtonColor: '#0B1F42',
            });
        }
    }
}" class="space-y-6">

    {{-- Header Seragam Dashboard (Navy Blue + Warm Amber) --}}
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
                        Katalog <x-brand-text :suffix="$suffixAktif" />
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-sky-100/90">
                        @if ($formasiPilihan)
                            Target formasi: <strong class="text-white">{{ $formasiPilihan->nama_instansi }}</strong> — {{ $formasiPilihan->nama_jabatan }}
                        @else
                            Pilih paket gratis 1× ikut atau buka paket lanjutan sesuai kebutuhan belajar Anda.
                        @endif
                    </p>
                </div>
                <div class="relative flex shrink-0 flex-wrap items-center gap-2.5">
                    <a href="{{ route('dashboard') }}"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#D97706] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#B45309]">
                        <i data-lucide="compass" class="h-4 w-4"></i>
                        <span>Ubah Karier / Formasi</span>
                    </a>
                </div>
            </div>

            <div class="relative mt-6 grid grid-cols-2 gap-3 border-t border-white/15 pt-5 lg:grid-cols-4">
                <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3.5">
                    <div class="text-[11px] font-medium text-sky-200">Paket Gratis (1×)</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ count($paketGratis ?? []) }}</div>
                </div>
                <div class="rounded-2xl border border-amber-300/35 bg-amber-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-amber-200">Paket Pendalaman</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ count($paketBerbayar ?? []) }}</div>
                </div>
                <div class="rounded-2xl border border-emerald-300/35 bg-emerald-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-emerald-200">Tryout Selesai</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ count($sesiTerbaruPerPaket ?? []) }}</div>
                </div>
                <div class="rounded-2xl border border-sky-300/35 bg-sky-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-sky-200">Target Formasi</div>
                    <div class="mt-1 truncate font-display text-sm font-bold leading-tight text-white">
                        {{ $formasiPilihan ? $formasiPilihan->nama_instansi : 'Belum dipilih' }}
                    </div>
                </div>
            </div>
        </div>
    </section>

    @if ($sesiBerjalan)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-300 bg-[#FEF9EC] px-5 py-4">
            <div class="text-sm font-semibold text-[#78350F]">
                Ada sesi ujian sedang berlangsung: {{ $sesiBerjalan->paketTryout?->judul }}
            </div>
            <a href="{{ route('ujian.tampil', $sesiBerjalan) }}"
                class="rounded-xl bg-[#C27803] px-4 py-2 text-xs font-semibold text-white hover:bg-[#9A5B02]">
                Lanjutkan Ujian
            </a>
        </div>
    @endif

    {{-- Roadmap Musim Seleksi 2026–2027 (Jujur & Tanpa Klaim Palsu) --}}
    <section class="grid gap-3 md:grid-cols-4">
        <div class="rounded-2xl border border-[#C9D8EE] bg-[#EEF3FB] p-4 text-xs">
            <div class="font-bold text-[#1D4ED8]">Sprint Menuju SKD</div>
            <div class="mt-0.5 font-display text-sm font-bold text-[#0B1F42]">2 – 21 Feb 2027</div>
            <p class="mt-1 text-[11px] text-slate-600">Fokus simulasi penuh 110 soal, Klinik Evaluasi &amp; jaga stabilitas TIU.</p>
        </div>
        <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4 text-xs">
            <div class="font-bold text-[#0B1F42]">Tahap SKB 40% : 60%</div>
            <div class="mt-0.5 font-display text-sm font-bold text-[#0B1F42]">1 Mar – 12 Apr 2027</div>
            <p class="mt-1 text-[11px] text-slate-600">Kisi-kisi SKB resmi PANRB B/5457 sudah tersedia di menu Formasi.</p>
        </div>
        <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4 text-xs">
            <div class="font-bold text-[#8B5E15]">UTBK-SNBT 2027</div>
            <div class="mt-0.5 font-display text-sm font-bold text-[#0B1F42]">Batch Kolaborasi Mr.Bayu</div>
            <p class="mt-1 text-[11px] text-slate-600">Modul &amp; video pembahasan mikro terhubung langsung dari rapor.</p>
        </div>
        <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4 text-xs">
            <div class="font-bold text-slate-600">CPNS 2027 &amp; ProASN</div>
            <div class="mt-0.5 font-display text-sm font-bold text-[#0B1F42]">Mei 2027 dst.</div>
            <p class="mt-1 text-[11px] text-slate-600">Persiapan dini batch awal &amp; latihan daya tahan ProASN.</p>
        </div>
    </section>

    {{-- Filter Tabs --}}
    <div class="flex flex-wrap items-center gap-2">
        <button type="button" @click="tab = 'semua'"
            class="rounded-xl px-4 py-2 text-xs font-semibold transition"
            :class="tab === 'semua' ? 'bg-[#0B1F42] text-white' : 'border border-[#E6E1D6] bg-[#FCFBF8] text-slate-700 hover:bg-[#ECE8DE]'">
            Semua Paket (6)
        </button>
        <button type="button" @click="tab = 'gratis'"
            class="rounded-xl px-4 py-2 text-xs font-semibold transition"
            :class="tab === 'gratis' ? 'bg-[#1D4ED8] text-white' : 'border border-[#E6E1D6] bg-[#FCFBF8] text-slate-700 hover:bg-[#ECE8DE]'">
            Gratis 1×
        </button>
        <button type="button" @click="tab = 'berbayar'"
            class="rounded-xl px-4 py-2 text-xs font-semibold transition"
            :class="tab === 'berbayar' ? 'bg-[#C27803] text-white' : 'border border-[#E6E1D6] bg-[#FCFBF8] text-slate-700 hover:bg-[#ECE8DE]'">
            Tryout Rp5.000
        </button>
        <button type="button" @click="tab = 'event'"
            class="rounded-xl px-4 py-2 text-xs font-semibold transition"
            :class="tab === 'event' ? 'bg-[#0B1F42] text-amber-300' : 'border border-[#E6E1D6] bg-[#FCFBF8] text-slate-700 hover:bg-[#ECE8DE]'">
            Tryout Akbar &amp; Bank Soal
        </button>
    </div>

    {{-- Event Tryout Akbar Rp15.000 --}}
    @if (isset($paketTryoutAkbar) && $paketTryoutAkbar->isNotEmpty())
        <section x-show="tab === 'semua' || tab === 'event'" class="space-y-4">
            @foreach ($paketTryoutAkbar as $akbar)
                @php
                    $sudahAksesAkbar = in_array($akbar->id, $aksesPaketIds ?? [], true);
                    $hasilAkbar = $sesiTerbaruPerPaket[$akbar->id] ?? null;
                @endphp
                <article class="overflow-hidden rounded-[24px] border border-amber-300/80 bg-gradient-to-br from-[#0B1F42] via-[#102A61] to-[#1E3A8A] p-6 text-white shadow-sm">
                    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                <span class="rounded-lg bg-[#D97706] px-2.5 py-1 text-white">Event Tryout Akbar</span>
                                <span class="rounded-lg bg-white/15 px-2.5 py-1 text-sky-100">1× Ikut · Peringkat Live-Updating</span>
                                @if ($akbar->event_selesai_pada)
                                    <span class="rounded-lg bg-white/10 px-2.5 py-1 text-amber-200">
                                        s/d {{ $akbar->event_selesai_pada->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                @endif
                            </div>
                            <h3 class="mt-3 font-display text-xl font-bold text-white">{{ $akbar->judul }}</h3>
                            <p class="mt-1 max-w-2xl text-xs text-sky-100/90 sm:text-sm">{{ $akbar->ringkasan }}</p>
                        </div>
                        <div class="shrink-0">
                            @if ($hasilAkbar)
                                <a href="{{ route('rapor.tampil', $hasilAkbar['sesi']) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-5 py-3 text-xs font-semibold text-white hover:bg-emerald-700">
                                    <span>Lihat Rapor &amp; Peringkat Live</span>
                                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                                </a>
                            @elseif ($sudahAksesAkbar)
                                <form method="POST" action="{{ route('ujian.mulai', $akbar->slug) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#D97706] px-5 py-3 text-xs font-semibold text-white hover:bg-[#B45309]">
                                        <i data-lucide="play" class="h-3.5 w-3.5"></i>
                                        <span>Mulai Tryout Akbar (Sudah Aktif)</span>
                                    </button>
                                </form>
                            @else
                                <button type="button" @click="bukaModalBayar(@js($akbar->slug), @js($akbar->judul), {{ (int) $akbar->harga_rupiah }}, 'tryout_akbar')"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#D97706] px-5 py-3 text-xs font-semibold text-white hover:bg-[#B45309]">
                                    <i data-lucide="qr-code" class="h-3.5 w-3.5"></i>
                                    <span>Daftar Akbar · Rp{{ number_format($akbar->harga_rupiah, 0, ',', '.') }}</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    {{-- Grid 2 Baris × 3 Kolom --}}
    <section class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($paketGratis as $idx => $item)
            @php
                $paket = $item['paket'];
                $meta = $item['meta'];
                $hasil = $sesiTerbaruPerPaket[$paket->id] ?? null;
                $headerGratis = match ($idx) {
                    1 => 'from-[#102A61] to-[#1D4ED8]',
                    2 => 'from-[#0B1F42] to-[#1E3A8A]',
                    default => 'from-[#081733] to-[#173B7A]',
                };
                $ikon = match ($idx) {
                    1 => 'bar-chart-3',
                    2 => 'flame',
                    default => 'target',
                };
            @endphp
            <article x-show="tab === 'semua' || tab === 'gratis'"
                class="flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-[#1D4ED8]/60 hover:shadow-md">
                <div>
                    <div class="relative bg-gradient-to-br {{ $headerGratis }} px-5 pb-5 pt-4 text-white">
                        <div class="flex items-start justify-between gap-2">
                            <span class="inline-flex rounded-lg bg-white/15 px-2.5 py-1 text-xs font-semibold text-sky-100 ring-1 ring-white/25">
                                {{ $meta['level'] }} · {{ $meta['tier'] }}
                            </span>
                            @if ($hasil)
                                <span class="inline-flex rounded-xl bg-[#FCFBF8] px-3 py-1.5 text-xs font-extrabold text-emerald-800 shadow-xs">SELESAI</span>
                            @else
                                <span class="inline-flex rounded-xl bg-[#D97706] px-3.5 py-1.5 text-xs font-extrabold tracking-wide text-white shadow-xs">GRATIS 1×</span>
                            @endif
                        </div>
                        <div class="mt-4 flex items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15">
                                <i data-lucide="{{ $ikon }}" class="h-5 w-5 text-amber-300"></i>
                            </span>
                            <div class="min-w-0">
                                <h3 class="truncate font-display text-base font-bold text-white">{{ $paket->judul }}</h3>
                                <p class="text-[11px] font-medium text-sky-100">{{ $paket->jumlah_soal }} soal · {{ $paket->durasi_menit }} menit</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-5">
                        <p class="text-xs leading-relaxed text-slate-600">{{ $meta['deskripsi'] }}</p>

                        @if ($hasil)
                            @php $p = $hasil['peringkat']; @endphp
                            <div class="mt-4 grid grid-cols-2 gap-2.5">
                                <div class="rounded-xl border border-[#D9E4F5] bg-[#EEF3FB] p-3">
                                    <div class="text-[10px] font-semibold text-[#1D4ED8]">Peringkat Indonesia</div>
                                    <div class="mt-0.5 font-display text-sm font-bold tabular text-[#0B1F42]">
                                        {{ $p['peringkat_indonesia'] ? '#'.$p['peringkat_indonesia'].' / '.$p['total_indonesia'] : '-' }}
                                    </div>
                                </div>
                                <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
                                    <div class="text-[10px] font-semibold text-[#8B5E15]">Peringkat Formasi</div>
                                    <div class="mt-0.5 font-display text-sm font-bold tabular text-[#0B1F42]">
                                        {{ $p['peringkat_formasi'] ? '#'.$p['peringkat_formasi'].' / '.$p['total_formasi'] : '-' }}
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>

                <div class="px-5 pb-5">
                    @if ($hasil)
                        <a href="{{ route('rapor.tampil', $hasil['sesi']) }}"
                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#0B1F42] py-2.5 text-xs font-semibold text-white transition hover:bg-[#1D4ED8]">
                            <span>Ngulik Soal &amp; Pembahasan</span>
                            <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                        </a>
                    @else
                        <form method="POST" action="{{ route('ujian.mulai', $paket->slug) }}"
                            @submit.prevent="window.JebolinModal.konfirmasiMulaiUjian($el, { judul: @js($paket->judul.' ('.$meta['level'].' · '.$meta['tier'].')'), durasi: {{ (int) $paket->durasi_menit }}, biayaLabel: 'Gratis (1× ikut)', isGratis: true })">
                            @csrf
                            <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#1D4ED8] py-2.5 text-xs font-semibold text-white transition hover:bg-[#0B1F42]">
                                <i data-lucide="play" class="h-3.5 w-3.5"></i>
                                <span>Mulai Ujian Gratis</span>
                            </button>
                        </form>
                    @endif
                </div>
            </article>
        @endforeach

        @foreach ($paketBerbayar as $idx => $paket)
            @php $sudahPunyaPaket = in_array($paket->id, $aksesPaketIds ?? [], true); @endphp
            <article x-show="tab === 'semua' || tab === 'berbayar'"
                class="flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#D9C7A3] bg-[#FCFBF8] shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-[#C27803] hover:shadow-md">
                <div>
                    <div class="relative bg-gradient-to-br from-[#1C2A44] via-[#0B1F42] to-[#3B2E1E] px-5 pb-5 pt-4 text-white">
                        <div class="flex items-start justify-between gap-2">
                            <span class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-2.5 py-1 text-xs font-semibold text-amber-200 ring-1 ring-white/20">
                                <i data-lucide="sparkles" class="h-3 w-3 text-amber-300"></i>
                                <span>Pro Set {{ $idx + 1 }}</span>
                            </span>
                            @if ($sudahPunyaPaket)
                                <span class="inline-flex rounded-xl bg-emerald-100 px-3 py-1.5 text-xs font-extrabold text-emerald-900 shadow-xs">SUDAH AKTIF</span>
                            @else
                                <span class="inline-flex rounded-xl bg-[#FEF3C7] px-3 py-1.5 text-xs font-extrabold tabular text-[#78350F] shadow-xs">
                                    Rp{{ number_format($paket->harga_rupiah, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                        <div class="mt-4 flex items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15">
                                <i data-lucide="{{ $sudahPunyaPaket ? 'unlock' : 'lock-keyhole' }}" class="h-5 w-5 text-amber-300"></i>
                            </span>
                            <div class="min-w-0">
                                <h3 class="truncate font-display text-base font-bold text-white">{{ $paket->judul }}</h3>
                                <p class="text-[11px] font-medium text-sky-100">{{ $paket->jumlah_soal }} soal · {{ $paket->durasi_menit }} menit</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-5">
                        <p class="text-xs leading-relaxed text-slate-600">{{ $paket->ringkasan }}</p>
                    </div>
                </div>

                <div class="px-5 pb-5">
                    @if ($sudahPunyaPaket)
                        <form method="POST" action="{{ route('ujian.mulai', $paket->slug) }}">
                            @csrf
                            <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#1D4ED8] py-2.5 text-xs font-semibold text-white transition hover:bg-[#0B1F42]">
                                <i data-lucide="play" class="h-3.5 w-3.5"></i>
                                <span>Mulai Paket Sekarang</span>
                            </button>
                        </form>
                    @else
                        <button type="button"
                            @click="bukaModalBayar(@js($paket->slug), @js($paket->judul), {{ (int) $paket->harga_rupiah }})"
                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#0B1F42] py-2.5 text-xs font-semibold text-white transition hover:bg-[#C27803]">
                            <i data-lucide="qr-code" class="h-3.5 w-3.5"></i>
                            <span>Buka Paket · Rp{{ number_format($paket->harga_rupiah, 0, ',', '.') }}</span>
                        </button>
                    @endif
                </div>
            </article>
        @endforeach

        @foreach ($paketBankSoal ?? [] as $modul)
            @php $sudahPunyaModul = in_array($modul->id, $aksesPaketIds ?? [], true); @endphp
            <article x-show="tab === 'semua' || tab === 'event'"
                class="flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#C9D8EE] bg-[#FCFBF8] shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-[#1D4ED8]">
                <div>
                    <div class="relative bg-gradient-to-br from-[#0E2759] to-[#1D4ED8] px-5 pb-5 pt-4 text-white">
                        <div class="flex items-start justify-between gap-2">
                            <span class="rounded-lg bg-white/15 px-2.5 py-1 text-xs font-semibold text-sky-100">Bank Soal</span>
                            <span class="rounded-xl {{ $sudahPunyaModul ? 'bg-emerald-100 text-emerald-900' : 'bg-[#FEF3C7] text-[#78350F]' }} px-3 py-1.5 text-xs font-extrabold tabular">
                                {{ $sudahPunyaModul ? 'SUDAH AKTIF' : 'Rp'.number_format($modul->harga_rupiah, 0, ',', '.') }}
                            </span>
                        </div>
                        <h3 class="mt-4 font-display text-base font-bold text-white">{{ $modul->judul }}</h3>
                        <p class="mt-0.5 text-[11px] text-sky-100">Kunci jawaban &amp; pembahasan per opsi A–E</p>
                    </div>
                    <div class="p-5">
                        <p class="text-xs leading-relaxed text-slate-600">{{ $modul->ringkasan }}</p>
                    </div>
                </div>
                <div class="px-5 pb-5">
                    @if ($sudahPunyaModul)
                        <form method="POST" action="{{ route('ujian.mulai', $modul->slug) }}">
                            @csrf
                            <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#1D4ED8] py-2.5 text-xs font-semibold text-white hover:bg-[#0B1F42]">
                                <i data-lucide="play" class="h-3.5 w-3.5"></i>
                                <span>Mulai Bank Soal</span>
                            </button>
                        </form>
                    @else
                        <button type="button" @click="bukaModalBayar(@js($modul->slug), @js($modul->judul), {{ (int) $modul->harga_rupiah }}, 'bank_soal')"
                            class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#0B1F42] py-2.5 text-xs font-semibold text-white hover:bg-[#C27803]">
                            <i data-lucide="qr-code" class="h-3.5 w-3.5"></i>
                            <span>Buka Bank Soal · Rp{{ number_format($modul->harga_rupiah, 0, ',', '.') }}</span>
                        </button>
                    @endif
                </div>
            </article>
        @endforeach
    </section>

    {{-- Sweet Modal Pembayaran REAL QRIS EMVCo --}}
    <div x-show="modalBayar" x-cloak x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        @click.self="modalBayar = false">
        <div x-show="modalBayar" x-transition
            class="w-full max-w-md overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-2xl">
            <div class="flex items-center justify-between bg-[#0B1F42] px-6 py-4 text-white">
                <div>
                    <h2 class="font-display text-lg font-bold">Pembayaran Paket</h2>
                    <p class="text-xs text-sky-100" x-text="modeBeli === 'semua' ? 'Bundling Sekaligus 3 Paket' : paketBayarJudul"></p>
                </div>
                <button type="button" @click="modalBayar = false" class="rounded-lg bg-white/15 p-1.5 text-white hover:bg-white/25" aria-label="Tutup">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <div class="p-6">
                <div class="mb-4 grid grid-cols-2 gap-2 text-xs">
                    <button type="button" @click="gantiModeBeli('satuan')"
                        class="rounded-xl border p-3 text-left transition"
                        :class="modeBeli === 'satuan' ? 'border-[#1D4ED8] bg-[#E8EFFA] ring-2 ring-[#1D4ED8]/15' : 'border-[#E6E1D6] bg-[#FCFBF8]'">
                        <div class="font-bold text-[#0B1F42]">1 Paket Ini</div>
                        <div class="mt-0.5 font-display text-sm font-bold tabular text-[#1D4ED8]" x-text="formatRupiah(paketBayarHarga)"></div>
                    </button>
                    <button type="button" @click="gantiModeBeli('semua')"
                        class="rounded-xl border p-3 text-left transition"
                        :class="modeBeli === 'semua' ? 'border-[#1D4ED8] bg-[#E8EFFA] ring-2 ring-[#1D4ED8]/15' : 'border-[#E6E1D6] bg-[#FCFBF8]'">
                        <div class="flex items-center justify-between gap-1">
                            <span class="font-bold text-[#0B1F42]">Beli Sekaligus</span>
                            <span class="rounded bg-[#D97706] px-1.5 py-0.5 text-[9px] font-extrabold text-white">HEMAT</span>
                        </div>
                        <div class="mt-0.5 font-display text-sm font-bold tabular text-[#1D4ED8]" x-text="formatRupiah(hargaBundle)"></div>
                    </button>
                </div>

                <div class="grid grid-cols-2 gap-1 rounded-xl bg-[#ECE8DE] p-1 text-xs font-semibold">
                    <button type="button" @click="metodeBayar = 'qris'"
                        class="rounded-lg py-2 transition"
                        :class="metodeBayar === 'qris' ? 'bg-[#FCFBF8] text-[#0B1F42] shadow-xs' : 'text-slate-600'">
                        QRIS Dinamis
                    </button>
                    <button type="button" @click="metodeBayar = 'transfer'"
                        class="rounded-lg py-2 transition"
                        :class="metodeBayar === 'transfer' ? 'bg-[#FCFBF8] text-[#0B1F42] shadow-xs' : 'text-slate-600'">
                        Transfer Bank
                    </button>
                </div>

                <div x-show="memuatInvoice" class="mt-4 flex flex-col items-center justify-center gap-2 rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-8 text-xs text-slate-600">
                    <span class="h-6 w-6 animate-spin rounded-full border-2 border-[#1D4ED8] border-t-transparent"></span>
                    <span>Membuat QRIS EMVCo dinamis...</span>
                </div>

                <div x-show="!memuatInvoice && metodeBayar === 'qris'" class="mt-4 flex flex-col items-center rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-5">
                    <template x-if="qrisImageDataUrl">
                        <img :src="qrisImageDataUrl" alt="QRIS Dinamis Jebolin" class="h-44 w-44 rounded-xl border border-[#E6E1D6] p-1.5">
                    </template>
                    <template x-if="!qrisImageDataUrl">
                        <div class="w-full rounded-xl border border-amber-200 bg-amber-50/80 p-4 text-center text-xs leading-relaxed text-[#78350F]">
                            QRIS dinamis belum aktif pada konfigurasi server. Silakan pilih tab <strong>Transfer Bank</strong> atau hubungi CS.
                        </div>
                    </template>
                    <div class="mt-3 font-display text-lg font-bold tabular text-[#0B1F42]" x-text="formatRupiah(invoiceAktif?.nominal_rupiah || totalBayarAktif)"></div>
                    <div class="text-[11px] text-slate-500">Invoice: <span class="font-mono-tech font-semibold text-[#1D4ED8]" x-text="invoiceAktif?.nomor_invoice || '-'"></span></div>
                    <div class="mt-2 inline-flex items-center gap-1.5 rounded-full bg-[#EEF3FB] px-3 py-1 text-[11px] font-semibold text-[#0B1F42]" x-show="!statusLunasLive && invoiceAktif">
                        <span class="h-2 w-2 animate-pulse rounded-full bg-[#1D4ED8]"></span>
                        <span>Menunggu pembayaran · Cek otomatis (<span class="tabular" x-text="labelCountdownQr"></span>)</span>
                    </div>
                    <div class="mt-2 rounded-xl bg-emerald-50 px-3 py-2 text-xs font-bold text-emerald-800 ring-1 ring-emerald-200" x-show="statusLunasLive" x-cloak>
                        Lunas! Paket sedang diaktifkan...
                    </div>
                </div>

                <div x-show="!memuatInvoice && metodeBayar === 'transfer'" x-cloak class="mt-4 space-y-2.5 rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4">
                    <template x-if="!(invoiceAktif?.rekening || []).length">
                        <div class="rounded-xl border border-amber-200 bg-amber-50/80 p-4 text-center text-xs leading-relaxed text-[#78350F]">
                            Nomor rekening resmi belum dikonfigurasi pada server.
                        </div>
                    </template>
                    <template x-for="rek in (invoiceAktif?.rekening || [])" :key="rek.bank">
                        <div class="flex items-center justify-between gap-2 rounded-xl border border-[#EDE8DC] bg-[#FCFBF8] p-3">
                            <div>
                                <div class="text-[11px] font-semibold text-slate-500" x-text="rek.bank + ' · ' + rek.atas_nama"></div>
                                <div class="mt-0.5 font-mono-tech text-sm font-bold text-[#0B1F42]" x-text="rek.nomor"></div>
                            </div>
                            <button type="button" @click="salinTeks(rek.nomor, 'Nomor rekening ' + rek.bank + ' disalin.')"
                                class="rounded-lg border border-[#D8D1C2] bg-[#FCFBF8] px-2.5 py-1.5 text-xs font-semibold text-[#0B1F42]">Salin</button>
                        </div>
                    </template>
                </div>

                <p class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50/80 p-3 text-[11px] leading-relaxed text-emerald-900">
                    {{ config('jebolin.kontak.garansi') }}
                </p>

                <div class="mt-4 flex flex-col gap-2">
                    <button type="button" @click="konfirmasiBayar()" :disabled="memuatInvoice || !invoiceAktif"
                        class="w-full rounded-xl bg-[#0B1F42] py-2.5 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] disabled:opacity-60">
                        Saya Sudah Bayar (Konfirmasi Invoice)
                    </button>
                    <a x-show="invoiceAktif?.whatsapp_url" :href="invoiceAktif?.whatsapp_url" target="_blank" rel="noopener"
                        class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                        <i data-lucide="message-circle" class="h-3.5 w-3.5"></i>
                        <span>Butuh Aktivasi Cepat? Chat CS WhatsApp</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Riwayat Transaksi Peserta --}}
    @if (isset($riwayatTransaksi) && $riwayatTransaksi->isNotEmpty())
        <section class="overflow-hidden rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs">
            <div class="border-b border-[#E6E1D6] bg-[#F4F2EC] px-6 py-4">
                <h3 class="font-display text-base font-bold text-[#0B1F42]">Riwayat Transaksi Anda</h3>
            </div>
            <div class="overflow-x-auto px-6 py-4">
                <table class="w-full min-w-[540px] text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#E6E1D6] font-semibold text-slate-500">
                            <th class="pb-2.5 pr-3">Invoice</th>
                            <th class="pb-2.5 pr-3">Paket</th>
                            <th class="pb-2.5 pr-3">Nominal</th>
                            <th class="pb-2.5 pr-3">Status</th>
                            <th class="pb-2.5 text-right">Waktu (WIB)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EDE8DC]">
                        @foreach ($riwayatTransaksi as $trx)
                            <tr>
                                <td class="py-2.5 pr-3 font-mono-tech font-semibold text-[#1D4ED8]">{{ $trx->nomor_invoice }}</td>
                                <td class="py-2.5 pr-3 font-semibold text-[#0B1F42]">{{ $trx->paketTryout?->judul ?? ($trx->meta_json['judul_item'] ?? 'Paket Tryout') }}</td>
                                <td class="py-2.5 pr-3 font-bold tabular text-[#0B1F42]">Rp{{ number_format($trx->nominal_rupiah, 0, ',', '.') }}</td>
                                <td class="py-2.5 pr-3">
                                    @php
                                        $clsTrx = match ($trx->status) {
                                            'lunas' => 'bg-emerald-50 text-emerald-800 ring-emerald-200',
                                            'menunggu_verifikasi' => 'bg-amber-50 text-[#8B5E15] ring-amber-300',
                                            'ditolak', 'kadaluarsa' => 'bg-rose-50 text-rose-700 ring-rose-200',
                                            default => 'bg-[#EEF3FB] text-[#1D4ED8] ring-[#C9D8EE]',
                                        };
                                    @endphp
                                    <span class="rounded-full px-2.5 py-0.5 text-[10px] font-bold uppercase ring-1 {{ $clsTrx }}">
                                        {{ str_replace('_', ' ', $trx->status) }}
                                    </span>
                                </td>
                                <td class="py-2.5 text-right text-slate-600">{{ $trx->created_at?->translatedFormat('d M Y, H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
