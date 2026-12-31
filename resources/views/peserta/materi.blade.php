@extends('layouts.dashboard')

@section('judul', 'Materi & Video — jebolin.com')
@section('judul_halaman', 'Materi & Video')

@section('konten')
@php
    $namaPartner = $mrBayuMeta['nama'] ?? 'Mr. Bayu Edutech';
    $urlPartner = $mrBayuMeta['base_url'] ?? 'https://mrbayuedutech.com';
    $ytPartner = $mrBayuMeta['youtube_url'] ?? 'https://www.youtube.com/@MrBayuEdutech';
@endphp

<div x-data="{
    filterSubtes: 'semua',
    modalBayar: false,
    paketBayarSlug: '',
    paketBayarJudul: '',
    paketBayarHarga: 15000,
    metodeBayar: 'qris',
    memuatInvoice: false,
    invoiceAktif: null,
    qrisImageDataUrl: '',
    formatRupiah(angka) {
        return 'Rp' + new Intl.NumberFormat('id-ID').format(angka || 0);
    },
    async bukaBayarBankSoal(slug, judul, harga) {
        this.paketBayarSlug = slug;
        this.paketBayarJudul = judul;
        this.paketBayarHarga = harga;
        this.metodeBayar = 'qris';
        this.modalBayar = true;
        await this.buatInvoice();
    },
    async buatInvoice() {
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
                    mode: 'bank_soal',
                    paket_slug: this.paketBayarSlug,
                    metode: this.metodeBayar,
                }),
            });
            const json = await resp.json();
            if (resp.ok && json.success && json.data) {
                this.invoiceAktif = json.data;
                if (window.JebolinQr && json.data.payload_qris) {
                    this.qrisImageDataUrl = await window.JebolinQr.renderDataUrl(json.data.payload_qris, { width: 210, dark: '#0B1F42', light: '#FFFFFF' });
                }
            }
        } finally {
            this.memuatInvoice = false;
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
                title: resp.ok ? 'Konfirmasi diterima' : 'Konfirmasi gagal',
                text: json.message || 'Silakan hubungi CS WhatsApp jika butuh bantuan.',
                confirmButtonColor: '#0B1F42',
            });
        }
    }
}" class="space-y-6">

    {{-- SECTION 1: HERO GAYA DASHBOARD --}}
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
                        Materi &amp; Pembahasan Tryout
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-sky-100/90">
                        {{ $salamWaktu ?? 'Halo' }}, <strong class="text-white">{{ $namaPanggilan ?? $user->name }}</strong>!
                        Ngulik soal tryout yang sudah diikuti per nomor, pahami modul per sub-materi, dan tonton video pembahasan bersama <strong class="text-amber-300">{{ $namaPartner }}</strong>.
                    </p>
                </div>
                <div class="relative flex shrink-0 flex-wrap items-center gap-2.5">
                    <a href="{{ route('buku-kesalahan.index') }}"
                        class="inline-flex h-11 items-center gap-2 rounded-xl bg-[#D97706] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#B45309]">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        <span>Klinik Evaluasi</span>
                    </a>
                    <a href="{{ $urlPartner }}" target="_blank" rel="noopener"
                        class="inline-flex h-11 items-center gap-2 rounded-xl bg-[#FCFBF8] px-5 text-sm font-semibold text-[#0B1F42] shadow-sm transition hover:bg-[#F4F2EC]">
                        <i data-lucide="external-link" class="h-4 w-4 text-[#1D4ED8]"></i>
                        <span>{{ $namaPartner }}</span>
                    </a>
                    <a href="{{ $ytPartner }}" target="_blank" rel="noopener"
                        class="inline-flex h-11 items-center gap-2 rounded-xl border border-white/25 bg-white/12 px-4 text-sm font-semibold text-white transition hover:bg-white/20">
                        <i data-lucide="play-circle" class="h-4 w-4 text-amber-300"></i>
                        <span>Kanal Video</span>
                    </a>
                </div>
            </div>

            <div class="relative mt-6 grid grid-cols-2 gap-3 border-t border-white/15 pt-5 lg:grid-cols-4">
                <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3.5">
                    <div class="text-[11px] font-medium text-sky-200">Tryout Siap Diulik</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ isset($tryoutSelesai) ? $tryoutSelesai->count() : 0 }}</div>
                </div>
                <div class="rounded-2xl border border-sky-300/35 bg-sky-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-sky-200">Subtes / Modul LMS</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ count($modulSubtes ?? []) }}</div>
                </div>
                <div class="rounded-2xl border border-amber-300/35 bg-amber-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-amber-200">Video Pembelajaran</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ count($semuaVideo ?? []) }}</div>
                </div>
                <div class="rounded-2xl border border-emerald-300/35 bg-emerald-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-emerald-200">Topik Perlu Penguatan</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ isset($topikLemahUser) ? $topikLemahUser->count() : 0 }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 2: CARD TRYOUT YANG SUDAH DIIKUTI (KLIK → NGULIK PER SOAL) --}}
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h3 class="font-display text-lg font-bold text-[#0B1F42] sm:text-xl">Pembahasan Tryout yang Sudah Diikuti</h3>
                <p class="mt-0.5 text-xs text-slate-600">Pilih salah satu tryout di bawah untuk masuk ke mode pembahasan interaktif per soal.</p>
            </div>
            <a href="{{ route('peserta.riwayat.index') }}" class="text-xs font-bold text-[#1D4ED8] hover:underline">Lihat Ringkasan Rapor →</a>
        </div>

        @if (isset($tryoutSelesai) && $tryoutSelesai->isNotEmpty())
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($tryoutSelesai as $s)
                    @php
                        $jmlBenar = (int) ($s->jawaban_benar_count ?? 0);
                        $jmlKosong = (int) ($s->jawaban_kosong_count ?? 0);
                        $jmlTotal = (int) ($s->total_jawaban_count ?? 0);
                        $jmlSalah = max(0, $jmlTotal - $jmlBenar - $jmlKosong);
                        $subtesChips = is_array($s->rincian_subtes_json) ? array_values($s->rincian_subtes_json) : [];
                    @endphp
                    <a href="{{ route('peserta.materi.pembahasan', $s) }}"
                        class="group flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#DDD6C7] bg-[#FCFBF8] shadow-xs transition hover:-translate-y-0.5 hover:border-[#1D4ED8] hover:shadow-md">
                        <div class="h-1.5 w-full bg-gradient-to-r from-[#0B1F42] via-[#1D4ED8] to-[#D97706]"></div>
                        <div class="flex flex-1 flex-col justify-between p-5">
                            <div>
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <h4 class="font-display text-base font-bold text-[#0B1F42] group-hover:text-[#1D4ED8]">
                                            {{ $s->paketTryout?->judul }}
                                        </h4>
                                        <p class="mt-0.5 text-[11px] text-slate-500">
                                            {{ $s->selesai_pada?->translatedFormat('d M Y, H:i') }} WIB
                                        </p>
                                    </div>
                                    <span class="shrink-0 rounded-xl bg-[#0B1F42] px-2.5 py-1 font-display text-sm font-bold tabular text-white">
                                        {{ rtrim(rtrim(number_format((float) $s->total_skor, 1, '.', ''), '0'), '.') }}
                                    </span>
                                </div>

                                <div class="mt-3.5 grid grid-cols-3 gap-2 text-center text-[11px]">
                                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 py-1.5">
                                        <span class="font-semibold text-emerald-800">Benar</span>
                                        <div class="font-display text-sm font-bold tabular text-emerald-900">{{ $jmlBenar }}</div>
                                    </div>
                                    <div class="rounded-lg border border-rose-200 bg-rose-50 py-1.5">
                                        <span class="font-semibold text-rose-800">Salah</span>
                                        <div class="font-display text-sm font-bold tabular text-rose-900">{{ $jmlSalah }}</div>
                                    </div>
                                    <div class="rounded-lg border border-amber-200 bg-[#FEF9EC] py-1.5">
                                        <span class="font-semibold text-[#8B5E15]">Kosong</span>
                                        <div class="font-display text-sm font-bold tabular text-[#0B1F42]">{{ $jmlKosong }}</div>
                                    </div>
                                </div>

                                @if (count($subtesChips) > 0)
                                    <div class="mt-3 flex flex-wrap gap-1.5 text-[10.5px] font-semibold">
                                        @foreach ($subtesChips as $chip)
                                            <span class="rounded-md bg-[#EEF3FB] px-2 py-0.5 tabular text-[#0B1F42]">
                                                {{ $chip['kode'] ?? '-' }} {{ rtrim(rtrim(number_format((float) ($chip['skor'] ?? 0), 1, '.', ''), '0'), '.') }}
                                            </span>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="mt-4 flex items-center justify-between border-t border-[#EDE8DC] pt-3 text-xs font-bold text-[#1D4ED8]">
                                <span>Buka Pembahasan Per Soal</span>
                                <i data-lucide="arrow-right" class="h-3.5 w-3.5 transition group-hover:translate-x-0.5"></i>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="rounded-[22px] border border-dashed border-[#D8D1C2] bg-[#FCFBF8] p-8 text-center">
                <h4 class="font-display text-base font-bold text-[#0B1F42]">Belum ada tryout yang selesai untuk diulik</h4>
                <p class="mt-1 text-xs text-slate-600">Kerjakan minimal 1 paket tryout gratis, lalu pembahasan per soal akan muncul otomatis di sini.</p>
                <a href="{{ route('peserta.paket.index') }}" class="mt-4 inline-flex rounded-xl bg-[#0B1F42] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#1D4ED8]">
                    Buka Paket Tryout
                </a>
            </div>
        @endif
    </section>

    {{-- MINI-LMS: BEDAH MODUL & SUB-MATERI VS TARGET PASSING GRADE --}}
    @if (! empty($modulSubtes))
        <section x-data="{ subAktifId: {{ $modulSubtes[0]['id'] }} }" class="overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E6E1D6] bg-[#F4F2EC] px-6 py-4">
                <div>
                    <h3 class="font-display text-lg font-bold text-[#0B1F42]">Modul Pembelajaran (LMS) per Sub-Materi</h3>
                    <p class="mt-0.5 text-xs text-slate-600">Berbeda dari Pembahasan Rapor — di sini Anda membedah penguasaan tiap bab dibanding target ambang batas resmi.</p>
                </div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach ($modulSubtes as $mod)
                        <button type="button" @click="subAktifId = {{ $mod['id'] }}"
                            class="rounded-xl px-3.5 py-2 text-xs font-bold transition"
                            :class="subAktifId === {{ $mod['id'] }} ? 'bg-[#0B1F42] text-white' : 'bg-[#FCFBF8] text-[#0B1F42] ring-1 ring-[#D8D1C2] hover:border-[#1D4ED8]'">
                            {{ $mod['kode'] }}
                            @if ($mod['akurasi_subtes'] !== null)
                                <span class="ml-1 tabular opacity-85">{{ $mod['akurasi_subtes'] }}%</span>
                            @endif
                        </button>
                    @endforeach
                </div>
            </div>

            <div class="p-6">
                @foreach ($modulSubtes as $mod)
                    <div x-show="subAktifId === {{ $mod['id'] }}" class="space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#C9D8EE] bg-[#EEF3FB]/70 px-5 py-3.5 text-xs">
                            <div>
                                <div class="font-display text-sm font-bold text-[#0B1F42]">{{ $mod['kode'] }} — {{ $mod['nama'] }}</div>
                                <div class="mt-0.5 text-slate-600">Target minimal PG: <strong>{{ $mod['passing_grade'] }} / {{ $mod['skor_maksimal'] }} ({{ $mod['target_pg_persen'] }}%)</strong></div>
                            </div>
                            <div class="text-right">
                                <div class="font-display text-lg font-bold tabular {{ $mod['akurasi_subtes'] !== null && $mod['akurasi_subtes'] >= $mod['target_pg_persen'] ? 'text-emerald-700' : 'text-[#C27803]' }}">
                                    {{ $mod['akurasi_subtes'] !== null ? $mod['akurasi_subtes'].'%' : 'Belum diuji' }}
                                </div>
                                <div class="text-[11px] text-slate-600">{{ $mod['total_benar'] }} benar dari {{ $mod['total_dijawab'] }} dijawab</div>
                            </div>
                        </div>

                        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                            @foreach ($mod['topik'] as $tp)
                                @php
                                    $badgeStyle = match ($tp['status']) {
                                        'lulus_pg' => ['label' => 'Melewati Target PG', 'cls' => 'bg-emerald-50 text-emerald-800 ring-emerald-200', 'bar' => 'bg-emerald-600'],
                                        'perlu_penguatan' => ['label' => 'Perlu Penguatan', 'cls' => 'bg-amber-50 text-[#8B5E15] ring-amber-300', 'bar' => 'bg-[#C27803]'],
                                        default => ['label' => 'Belum Diuji', 'cls' => 'bg-slate-100 text-slate-600 ring-slate-200', 'bar' => 'bg-slate-300'],
                                    };
                                @endphp
                                <article class="flex flex-col justify-between rounded-2xl border border-[#E6E1D6] bg-[#F8F6F0] p-4">
                                    <div>
                                        <div class="flex items-start justify-between gap-2">
                                            <h4 class="font-display text-sm font-bold text-[#0B1F42]">{{ $tp['nama'] }}</h4>
                                            <span class="shrink-0 rounded-full px-2 py-0.5 text-[10px] font-bold ring-1 {{ $badgeStyle['cls'] }}">
                                                {{ $badgeStyle['label'] }}
                                            </span>
                                        </div>

                                        <div class="mt-3 flex items-center justify-between text-[11px] font-semibold">
                                            <span class="text-slate-600">Akurasi Anda</span>
                                            <span class="tabular text-[#0B1F42]">
                                                {{ $tp['akurasi'] !== null ? $tp['akurasi'].'% ('.$tp['benar'].'/'.$tp['dijawab'].')' : '-' }}
                                            </span>
                                        </div>
                                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-[#E6E1D6]">
                                            <div class="h-full rounded-full {{ $badgeStyle['bar'] }}" style="width: {{ max(4, (int) ($tp['akurasi'] ?? 0)) }}%"></div>
                                        </div>
                                        <div class="mt-1.5 text-[11px] text-slate-500">
                                            {{ $tp['jumlah_soal_bank'] }} soal tersedia di bank soal · Target ≥ {{ $tp['target_pg_persen'] }}%
                                        </div>
                                    </div>

                                    <div class="mt-4 flex flex-wrap gap-2">
                                        @if ($tp['jumlah_soal_bank'] > 0)
                                            <form method="POST" action="{{ route('peserta.materi.latihan', $tp['id']) }}" class="flex-1">
                                                @csrf
                                                <button type="submit" class="inline-flex w-full items-center justify-center gap-1 rounded-xl bg-[#0B1F42] px-3 py-2 text-[11px] font-semibold text-white transition hover:bg-[#1D4ED8]">
                                                    <i data-lucide="play" class="h-3 w-3"></i>
                                                    <span>Latihan Soal</span>
                                                </button>
                                            </form>
                                        @endif
                                        @if (! empty($tp['video']['url']))
                                            <a href="{{ $tp['video']['url'] }}" target="_blank" rel="noopener"
                                                class="inline-flex items-center justify-center gap-1 rounded-xl border border-[#C9D8EE] bg-[#FCFBF8] px-3 py-2 text-[11px] font-semibold text-[#1D4ED8] transition hover:bg-[#EEF3FB]">
                                                <i data-lucide="play-circle" class="h-3 w-3"></i>
                                                <span>Video</span>
                                            </a>
                                        @endif
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Rekomendasi Otomatis dari Hasil Tryout --}}
    @if (count($videoRekomendasi) > 0)
        <section class="rounded-[22px] border border-amber-300/80 bg-[#FEF9EC] p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="font-display text-lg font-bold text-[#0B1F42]">Prioritas Belajar dari Hasil Tryout Anda</h3>
                <a href="{{ route('buku-kesalahan.index') }}" class="text-xs font-semibold text-[#C27803] underline underline-offset-4">Buka Klinik Evaluasi →</a>
            </div>
            <div class="mt-4 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($videoRekomendasi as $vid)
                    <article class="flex flex-col justify-between rounded-2xl border border-[#E6D5B3] bg-[#FCFBF8] p-5 shadow-xs">
                        <div>
                            <div class="flex items-center justify-between gap-2 text-[11px] font-semibold">
                                <span class="rounded-md bg-[#E8EFFA] px-2 py-0.5 text-[#1D4ED8]">{{ $vid['subtes'] }}</span>
                                <span class="text-[#8B5E15]">{{ $vid['durasi'] }}</span>
                            </div>
                            <h4 class="mt-2.5 font-display text-sm font-bold text-[#0B1F42]">{{ $vid['judul'] }}</h4>
                            <p class="mt-1.5 text-xs leading-relaxed text-slate-600">{{ $vid['ringkasan'] }}</p>
                            <p class="mt-2 text-[11px] font-medium text-[#C27803]">{{ $vid['alasan'] }}</p>
                        </div>
                        <a href="{{ $vid['url'] }}" target="_blank" rel="noopener"
                            class="mt-4 inline-flex items-center justify-center gap-1.5 rounded-xl bg-[#0B1F42] py-2 text-xs font-semibold text-white transition hover:bg-[#1D4ED8]">
                            <i data-lucide="play" class="h-3.5 w-3.5"></i>
                            <span>Tonton di {{ $namaPartner }}</span>
                        </a>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Modul Bank Soal Berbayar Rp15.000 --}}
    @if ($paketBankSoal->isNotEmpty())
        <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="font-display text-lg font-bold text-[#0B1F42]">Modul Bank Soal &amp; Pembahasan Lengkap</h3>
                    <p class="mt-0.5 text-xs text-slate-600">Dilengkapi kunci jawaban akhir dan pembahasan alasan tiap opsi A–E.</p>
                </div>
                <span class="rounded-xl bg-[#FEF3C7] px-3 py-1 text-xs font-bold text-[#78350F]">Rp15.000 / modul</span>
            </div>
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                @foreach ($paketBankSoal as $modul)
                    @php $sudahPunya = in_array($modul->id, $aksesPaketIds, true); @endphp
                    <article class="flex flex-col justify-between rounded-2xl border border-[#DDD7C8] bg-[#F8F6F0] p-5">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="rounded-md bg-[#0B1F42] px-2.5 py-1 text-[11px] font-semibold text-amber-300">Bank Soal</span>
                                @if ($sudahPunya)
                                    <span class="rounded-md bg-emerald-100 px-2.5 py-1 text-[11px] font-bold text-emerald-800">SUDAH AKTIF</span>
                                @else
                                    <span class="font-display text-sm font-bold tabular text-[#0B1F42]">Rp{{ number_format($modul->harga_rupiah, 0, ',', '.') }}</span>
                                @endif
                            </div>
                            <h4 class="mt-3 font-display text-base font-bold text-[#0B1F42]">{{ $modul->judul }}</h4>
                            <p class="mt-1 text-xs leading-relaxed text-slate-600">{{ $modul->ringkasan }}</p>
                        </div>
                        <div class="mt-4">
                            @if ($sudahPunya)
                                <form method="POST" action="{{ route('ujian.mulai', $modul->slug) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#1D4ED8] py-2.5 text-xs font-semibold text-white hover:bg-[#0B1F42]">
                                        <i data-lucide="play" class="h-3.5 w-3.5"></i>
                                        <span>Mulai Latihan Bank Soal</span>
                                    </button>
                                </form>
                            @else
                                <button type="button" @click="bukaBayarBankSoal(@js($modul->slug), @js($modul->judul), {{ (int) $modul->harga_rupiah }})"
                                    class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#0B1F42] py-2.5 text-xs font-semibold text-white transition hover:bg-[#C27803]">
                                    <i data-lucide="qr-code" class="h-3.5 w-3.5"></i>
                                    <span>Buka Bank Soal · Rp{{ number_format($modul->harga_rupiah, 0, ',', '.') }}</span>
                                </button>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Katalog Lengkap Video Mr. Bayu Edutech --}}
    <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-6">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h3 class="font-display text-lg font-bold text-[#0B1F42]">Katalog Video {{ $namaPartner }}</h3>
            <div class="flex flex-wrap gap-1.5">
                @foreach (['semua' => 'Semua', 'TWK' => 'TWK', 'TIU' => 'TIU', 'TKP' => 'TKP', 'UMUM' => 'Strategi'] as $kode => $label)
                    <button type="button" @click="filterSubtes = '{{ $kode }}'"
                        class="rounded-lg px-3 py-1.5 text-xs font-semibold transition"
                        :class="filterSubtes === '{{ $kode }}' ? 'bg-[#0B1F42] text-white' : 'border border-[#E6E1D6] bg-[#F4F2EC] text-slate-700 hover:bg-[#ECE8DE]'">
                        {{ $label }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="mt-5 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($semuaVideo as $vid)
                <article x-show="filterSubtes === 'semua' || filterSubtes === '{{ $vid['subtes'] }}'"
                    class="flex flex-col justify-between rounded-2xl border border-[#E6E1D6] bg-[#F8F6F0] p-5 transition hover:border-[#1D4ED8]/50">
                    <div>
                        <div class="flex items-center justify-between gap-2 text-[11px] font-semibold">
                            <span class="rounded-md bg-[#E8EFFA] px-2 py-0.5 text-[#1D4ED8]">{{ $vid['subtes'] }}</span>
                            <span class="text-slate-500">{{ $vid['durasi'] }}</span>
                        </div>
                        <h4 class="mt-2.5 font-display text-sm font-bold text-[#0B1F42]">{{ $vid['judul'] }}</h4>
                        <p class="mt-1.5 text-xs leading-relaxed text-slate-600">{{ $vid['ringkasan'] }}</p>
                    </div>
                    <a href="{{ $vid['url'] }}" target="_blank" rel="noopener"
                        class="mt-4 inline-flex items-center justify-center gap-1.5 rounded-xl border border-[#1D4ED8]/25 bg-[#FCFBF8] py-2 text-xs font-semibold text-[#1D4ED8] transition hover:bg-[#1D4ED8] hover:text-white">
                        <i data-lucide="play-circle" class="h-3.5 w-3.5"></i>
                        <span>Pelajari Materi</span>
                    </a>
                </article>
            @endforeach
        </div>
    </section>

    {{-- Modal Pembayaran Bank Soal --}}
    <div x-show="modalBayar" x-cloak x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        @click.self="modalBayar = false">
        <div class="w-full max-w-md overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-2xl">
            <div class="flex items-center justify-between bg-[#0B1F42] px-6 py-4 text-white">
                <div>
                    <h2 class="font-display text-base font-bold">Pembayaran Bank Soal</h2>
                    <p class="truncate text-xs text-sky-100" x-text="paketBayarJudul"></p>
                </div>
                <button type="button" @click="modalBayar = false" class="rounded-lg bg-white/15 p-1.5 text-white hover:bg-white/25">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <div class="p-6">
                <div class="grid grid-cols-2 gap-1 rounded-xl bg-[#ECE8DE] p-1 text-xs font-semibold">
                    <button type="button" @click="metodeBayar = 'qris'" class="rounded-lg py-2" :class="metodeBayar === 'qris' ? 'bg-[#FCFBF8] text-[#0B1F42] shadow-xs' : 'text-slate-600'">QRIS Dinamis</button>
                    <button type="button" @click="metodeBayar = 'transfer'" class="rounded-lg py-2" :class="metodeBayar === 'transfer' ? 'bg-[#FCFBF8] text-[#0B1F42] shadow-xs' : 'text-slate-600'">Transfer Bank</button>
                </div>

                <div x-show="memuatInvoice" class="mt-4 flex flex-col items-center gap-2 rounded-2xl border border-[#E6E1D6] bg-[#F8F6F0] p-8 text-xs text-slate-600">
                    <span class="h-6 w-6 animate-spin rounded-full border-2 border-[#1D4ED8] border-t-transparent"></span>
                    <span>Membuat QRIS EMVCo dinamis...</span>
                </div>

                <div x-show="!memuatInvoice && metodeBayar === 'qris'" class="mt-4 flex flex-col items-center rounded-2xl border border-[#E6E1D6] bg-[#F8F6F0] p-5">
                    <img x-show="qrisImageDataUrl" :src="qrisImageDataUrl" alt="QRIS Dinamis" class="h-44 w-44 rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-1.5">
                    <div class="mt-3 font-display text-lg font-bold tabular text-[#0B1F42]" x-text="formatRupiah(invoiceAktif?.nominal_rupiah || paketBayarHarga)"></div>
                    <div class="text-[11px] text-slate-500">Invoice: <span class="font-mono-tech font-semibold text-[#1D4ED8]" x-text="invoiceAktif?.nomor_invoice || '-'"></span></div>
                </div>

                <div x-show="!memuatInvoice && metodeBayar === 'transfer'" x-cloak class="mt-4 space-y-2 rounded-2xl border border-[#E6E1D6] bg-[#F8F6F0] p-4">
                    <template x-for="rek in (invoiceAktif?.rekening || [])" :key="rek.bank">
                        <div class="rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-3 text-xs">
                            <div class="font-semibold text-slate-500" x-text="rek.bank + ' · ' + rek.atas_nama"></div>
                            <div class="mt-0.5 font-mono-tech text-sm font-bold text-[#0B1F42]" x-text="rek.nomor"></div>
                        </div>
                    </template>
                </div>

                <p class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50/80 p-3 text-[11px] leading-relaxed text-emerald-900">
                    {{ config('jebolin.kontak.garansi') }}
                </p>

                <button type="button" @click="konfirmasiBayar()" :disabled="memuatInvoice || !invoiceAktif"
                    class="mt-4 w-full rounded-xl bg-[#0B1F42] py-2.5 text-sm font-semibold text-white hover:bg-[#1D4ED8] disabled:opacity-60">
                    Saya Sudah Bayar (Konfirmasi Invoice)
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
