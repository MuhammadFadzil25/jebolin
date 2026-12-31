@extends('layouts.dashboard')

@section('judul', 'Dashboard — jebolin.com')
@section('judul_halaman', 'Dashboard')

@section('konten')
@php
    $suffixAktif = match ($jalurAktif->slug) {
        'bumn' => 'BUMN',
        'pppk' => 'PPPK',
        'kedinasan' => 'Kedinasan',
        'utbk' => 'PTN',
        default => 'ASN',
    };
    $mapSuffix = ['cpns' => 'ASN', 'bumn' => 'BUMN', 'pppk' => 'PPPK', 'kedinasan' => 'Kedinasan', 'utbk' => 'PTN'];
    $logoFormasiAktif = $formasiPilihan ? \App\DTO\FormasiItemData::logoUntukInstansi($formasiPilihan->nama_instansi) : null;
    $portalFormasiAktif = $formasiPilihan ? \App\DTO\FormasiItemData::portalUntukInstansi($formasiPilihan->nama_instansi) : null;
    $totalHargaBundle = (int) config('jebolin.harga_bundle_default', 12000);
    $skorTerbaikDashboard = (float) ($tryoutSelesai->max(fn ($r) => (float) ($r['sesi']->total_skor ?? 0)) ?? 0);
@endphp

<div x-data="dashboardPeserta({
    jalurAwal: '{{ $jalurAktif->slug }}',
    formasiTerpilihId: {{ $formasiPilihan?->id ?? 'null' }},
    instansiAwal: @js($formasiPilihan?->nama_instansi ?? ''),
    jenjangAwal: @js($user->jenjang_pendidikan ?? ''),
    jurusanAwal: @js($user->jurusan ?? ''),
    apiMetaUrl: '{{ route('api.v1.formasi.meta') }}',
    apiFormasiUrl: '{{ route('api.v1.formasi.index') }}',
    apiSebaranUrl: '{{ route('api.v1.formasi.sebaran') }}',
    apiDetailBaseUrl: '{{ url('/api/v1/formasi') }}',
    apiProfilUrl: '{{ route('akun.profil.update') }}',
    apiBuatInvoiceUrl: '{{ route('pembayaran.buat-invoice') }}',
    apiKonfirmasiBaseUrl: '{{ url('/pembayaran') }}',
    csrfToken: '{{ csrf_token() }}',
    hargaBundle: {{ $totalHargaBundle }}
})" class="space-y-6">

    @if (! $sudahPilihKarier)
        <section class="rounded-[24px] border border-[#D9C7A3] bg-[#FEF9EC] p-6 shadow-xs">
            <h2 class="font-display text-xl font-bold text-[#0B1F42]">Pilih Karier Kamu</h2>
            <p class="mt-1 text-sm text-slate-600">Pilih satu jalur utama di bawah agar formasi SSCASN, passing grade, dan paket latihan otomatis disiapkan.</p>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                @foreach ($daftarJalur as $jalur)
                    <form method="POST" action="{{ route('dashboard.karier') }}">
                        @csrf
                        <input type="hidden" name="jalur_slug" value="{{ $jalur->slug }}">
                        <button type="submit"
                            class="flex w-full items-center gap-3 rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-3.5 text-left transition hover:border-[#1D4ED8] hover:shadow-sm">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg font-display text-[11px] font-bold text-white"
                                style="background-color: {{ $jalur->warna_primer }}">
                                {{ strtoupper(substr($jalur->slug, 0, 3)) }}
                            </span>
                            <span class="truncate text-sm text-[#0B1F42]"><x-brand-text :suffix="$mapSuffix[$jalur->slug] ?? 'ASN'" /></span>
                        </button>
                    </form>
                @endforeach
            </div>
        </section>
    @endif

    {{-- SECTION 1: HERO FRIENDLY & INTERAKTIF (Navy Blue + Warm Amber Accent) --}}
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
                        {{ $salamWaktu ?? 'Halo' }}, {{ $namaPanggilan ?? $user->name }}!
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-sky-100/90">
                        @if (! ($syaratUjianGratis['lengkap'] ?? false))
                            Sedikit lagi siap tempur! Lengkapi profil &amp; verifikasi email ({{ $syaratUjianGratis['persen'] ?? 0 }}%) untuk membuka 3 paket tryout gratis.
                        @elseif (! $formasiPilihan)
                            Profilmu sudah siap! Pilih 1 formasi target di menu Formasi agar rasio, ambang aman 2024, dan peringkatmu aktif.
                        @elseif ($tryoutSelesai->isEmpty())
                            Target <strong class="text-white">{{ $formasiPilihan->nama_instansi }}</strong> sudah terkunci. Saatnya uji kemampuan perdana lewat paket tryout gratis.
                        @else
                            Pertahankan ritmemu menuju <strong class="text-white">{{ $formasiPilihan->nama_instansi }}</strong> — pantau rapor, perbaiki topik lemah, dan kejar ambang aman 2024.
                        @endif
                    </p>
                </div>

                <div class="relative flex shrink-0 flex-wrap items-center gap-2.5">
                    @if (! ($syaratUjianGratis['lengkap'] ?? false))
                        <a href="{{ route('akun.keamanan') }}"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#D97706] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#B45309]">
                            <i data-lucide="user-check" class="h-4 w-4"></i>
                            <span>Lengkapi Profil</span>
                        </a>
                    @endif
                    <button type="button" @click="modalKarier = true"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#FCFBF8] px-5 text-sm font-semibold text-[#0B1F42] shadow-sm transition hover:bg-[#F4F2EC]">
                        <i data-lucide="compass" class="h-4 w-4 text-[#1D4ED8]"></i>
                        <span>{{ $sudahPilihKarier ? 'Ubah Karier' : 'Pilih Karier' }}</span>
                    </button>
                </div>
            </div>

            <div class="relative mt-6 grid grid-cols-2 gap-3 border-t border-white/15 pt-5 lg:grid-cols-4">
                <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3.5">
                    <div class="text-[11px] font-medium text-sky-200">Jalur Aktif</div>
                    <div class="mt-1 truncate font-display text-lg font-bold text-white">
                        <x-brand-text :suffix="$suffixAktif" />
                    </div>
                </div>
                <a href="{{ route('akun.keamanan') }}"
                    class="rounded-2xl border px-4 py-3.5 transition {{ ($syaratUjianGratis['lengkap'] ?? false) ? 'border-emerald-300/35 bg-emerald-500/15 hover:bg-emerald-500/20' : 'border-amber-300/35 bg-amber-500/15 hover:bg-amber-500/20' }}">
                    <div class="text-[11px] font-medium {{ ($syaratUjianGratis['lengkap'] ?? false) ? 'text-emerald-200' : 'text-amber-200' }}">Kelengkapan Profil</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">
                        {{ $syaratUjianGratis['persen'] ?? 0 }}%
                    </div>
                </a>
                <div class="rounded-2xl border border-sky-300/35 bg-sky-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-sky-200">Tryout Selesai</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $tryoutSelesai->count() }}</div>
                </div>
                <div class="rounded-2xl border border-amber-300/35 bg-amber-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-amber-200">Skor Terbaik</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">
                        {{ $skorTerbaikDashboard > 0 ? rtrim(rtrim(number_format($skorTerbaikDashboard, 1, '.', ''), '0'), '.') : '—' }}
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 2: IDENTITAS FORMASI, PEMILIH, RASIO, AMBANG AMAN 2024, PASSING GRADE & ATURAN SKD --}}
    <section x-data="{ subAktif: 0 }" class="overflow-hidden rounded-[26px] border border-[#0B1F42]/15 bg-[#FCFBF8] shadow-[0_18px_45px_-28px_rgba(11,31,66,0.35)]">
        <div class="flex flex-col justify-between gap-4 border-b border-[#E6E1D6] bg-gradient-to-r from-[#EEF3FB] via-[#F4F2EC] to-[#FEF9EC] px-6 py-5 lg:flex-row lg:items-center">
            <div class="flex min-w-0 items-center gap-3.5">
                @if ($logoFormasiAktif)
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-1.5 shadow-2xs">
                        <img src="{{ $logoFormasiAktif }}" alt="{{ $formasiPilihan->nama_instansi }}" class="max-h-full max-w-full object-contain">
                    </div>
                @else
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#0B1F42] text-amber-300">
                        <i data-lucide="building-2" class="h-6 w-6"></i>
                    </div>
                @endif
                <div class="min-w-0">
                    <h3 class="truncate font-display text-lg font-bold text-[#0B1F42]">
                        {{ $formasiPilihan ? $formasiPilihan->nama_instansi : 'Identitas Formasi Target Belum Dipilih' }}
                    </h3>
                    <p class="mt-0.5 truncate text-xs font-medium text-slate-600">
                        @if ($formasiPilihan)
                            {{ $formasiPilihan->nama_jabatan }} · {{ $formasiPilihan->lokasi_penempatan }} · {{ $formasiPilihan->rentangGajiLabel() }}
                        @else
                            Pilih 1 formasi agar rasio keketatan, ambang aman acuan 2024, dan peringkat formasi otomatis dihitung.
                        @endif
                    </p>
                </div>
            </div>
            <div class="flex shrink-0 flex-wrap items-center gap-2">
                @if ($formasiPilihan)
                    <button type="button" @click="modalDetailFormasi = true"
                        class="inline-flex h-10 items-center gap-1.5 rounded-xl border border-[#C9D8EE] bg-[#FCFBF8] px-4 text-xs font-semibold text-[#0B1F42] transition hover:border-[#1D4ED8] hover:text-[#1D4ED8]">
                        <i data-lucide="file-text" class="h-3.5 w-3.5"></i>
                        <span>Detail Formasi</span>
                    </button>
                @endif
                <button type="button" @click="bukaModalFormasi()"
                    class="inline-flex h-10 items-center gap-1.5 rounded-xl bg-[#0B1F42] px-4 text-xs font-semibold text-white transition hover:bg-[#1D4ED8]">
                    <i data-lucide="building-2" class="h-3.5 w-3.5 text-amber-300"></i>
                    <span>{{ $formasiPilihan ? 'Ubah Formasi' : 'Pilih Formasi' }}</span>
                </button>
            </div>
        </div>

        <div class="grid grid-cols-2 gap-3 p-5 sm:p-6 lg:grid-cols-4">
            <div class="rounded-2xl border border-[#D9E4F5] bg-[#EEF3FB]/70 p-4">
                <p class="text-[11px] font-semibold text-[#1D4ED8]">Pemilih Formasi</p>
                <p class="mt-1 font-display text-2xl font-bold tabular text-[#0B1F42]">
                    {{ $detailFormasiAktif ? $detailFormasiAktif['statistik_persaingan']['total_pemilih'] : 0 }}
                    <span class="font-sans text-xs font-medium text-slate-600">peserta</span>
                </p>
                <p class="mt-0.5 text-[11px] text-slate-600">
                    @if ($detailFormasiAktif && $detailFormasiAktif['statistik_persaingan']['total_pemilih_instansi'] > 0)
                        {{ $detailFormasiAktif['statistik_persaingan']['total_pemilih_instansi'] }} aktif di instansi sama
                    @elseif ($formasiPilihan)
                        Kuota {{ $formasiPilihan->kuota }} · {{ $formasiPilihan->kuota * 3 }} lolos SKB
                    @else
                        Pilih formasi untuk pantau
                    @endif
                </p>
            </div>

            <div class="rounded-2xl border border-amber-200 bg-[#FEF9EC] p-4">
                <p class="text-[11px] font-semibold text-[#8B5E15]">Rasio &amp; Keketatan (2024)</p>
                <p class="mt-1 font-display text-xl font-bold tabular text-[#0B1F42]">
                    {{ $ambangAmanAktif ? '~1 : '.$ambangAmanAktif['rasio_estimasi'] : '~1 : -' }}
                </p>
                <p class="mt-0.5 text-[11px] font-medium text-[#8B5E15]">
                    {{ $ambangAmanAktif ? $ambangAmanAktif['level_keketatan'].' · Acuan BKN 2024' : 'Menunggu pilihan formasi' }}
                </p>
            </div>

            <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4">
                <p class="text-[11px] font-semibold text-emerald-800">Ambang Aman Formasi</p>
                <p class="mt-1 font-display text-2xl font-bold tabular text-[#0B1F42]">
                    {{ $ambangAmanAktif ? $ambangAmanAktif['ambang_aman'] : $passingGradeAktif['skor_min_kumulatif'] }}
                    <span class="font-sans text-xs font-medium text-slate-600">/ {{ $passingGradeAktif['skor_maks'] }}</span>
                </p>
                <p class="mt-0.5 truncate text-[11px] text-emerald-800">
                    {{ $ambangAmanAktif ? 'PG Dasar '.$ambangAmanAktif['passing_grade_dasar'].' + Riset 2024' : 'Batas aman kumulatif' }}
                </p>
            </div>

            <div class="rounded-2xl border border-[#E6E1D6] bg-[#F4F2EC] p-4">
                <p class="text-[11px] font-semibold text-slate-700">Aturan Seleksi &amp; Bobot</p>
                <p class="mt-1 font-display text-lg font-bold tabular text-[#0B1F42]">
                    {{ $passingGradeAktif['total_soal'] }} Soal · {{ $passingGradeAktif['durasi_menit'] }} mnt
                </p>
                <p class="mt-0.5 text-[11px] text-slate-600">
                    {{ $jalurAktif->slug === 'cpns' ? 'SKB 3× Kuota · Bobot 40:60' : $passingGradeAktif['regulasi'] }}
                </p>
            </div>
        </div>

        {{-- Kesiapan Skor Terbaik vs Ambang Aman Formasi 2024 --}}
        @if ($formasiPilihan && $ambangAmanAktif)
            @php
                $targetAman = max(1, (int) ($ambangAmanAktif['ambang_aman'] ?? 0));
                $skorMaksGauge = max(1, (int) ($passingGradeAktif['skor_maks'] ?? 550));
                $persenGauge = $skorTerbaikDashboard > 0 ? min(100, (int) round(($skorTerbaikDashboard / $targetAman) * 100)) : 0;
                $selisihAman = round($skorTerbaikDashboard - $targetAman, 1);
                $sudahAman = $skorTerbaikDashboard >= $targetAman;
            @endphp
            <div class="mx-5 mb-4 rounded-2xl border px-4 py-3.5 sm:mx-6 {{ $sudahAman ? 'border-emerald-200 bg-emerald-50/75' : 'border-[#D9E4F5] bg-[#EEF3FB]/65' }}">
                <div class="flex flex-wrap items-center justify-between gap-2 text-xs">
                    <div class="flex items-center gap-2">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg {{ $sudahAman ? 'bg-emerald-600 text-white' : 'bg-[#0B1F42] text-amber-300' }}">
                            <i data-lucide="target" class="h-3.5 w-3.5"></i>
                        </span>
                        <div>
                            <span class="font-display font-bold text-[#0B1F42]">Kesiapan Menuju Ambang Aman 2024</span>
                            <span class="ml-1.5 font-semibold tabular {{ $sudahAman ? 'text-emerald-700' : 'text-[#1D4ED8]' }}">
                                @if ($skorTerbaikDashboard <= 0)
                                    Belum ada skor tryout · Target {{ $targetAman }}/{{ $skorMaksGauge }}
                                @elseif ($sudahAman)
                                    +{{ rtrim(rtrim(number_format($selisihAman, 1, '.', ''), '0'), '.') }} poin di atas ambang aman!
                                @else
                                    Kurang {{ rtrim(rtrim(number_format(abs($selisihAman), 1, '.', ''), '0'), '.') }} poin menuju {{ $targetAman }}
                                @endif
                            </span>
                        </div>
                    </div>
                    <div class="flex items-center gap-3">
                        <span class="font-display text-xs font-bold tabular text-[#0B1F42]">
                            {{ rtrim(rtrim(number_format($skorTerbaikDashboard, 1, '.', ''), '0'), '.') }} / {{ $targetAman }}
                            <span class="font-sans font-medium text-slate-500">({{ $persenGauge }}%)</span>
                        </span>
                        @if ($skorTerbaikDashboard <= 0)
                            <a href="{{ route('peserta.paket.index') }}" class="rounded-lg bg-[#0B1F42] px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-[#1D4ED8]">Kerjakan Tryout</a>
                        @elseif ($jumlahBukuKesalahan > 0)
                            <a href="{{ route('klinik-evaluasi.index') }}" class="rounded-lg bg-[#C27803] px-3 py-1.5 text-[11px] font-semibold text-white transition hover:bg-[#9A5B02]">Klinik Evaluasi</a>
                        @endif
                    </div>
                </div>
                <div class="mt-2.5 h-2.5 w-full overflow-hidden rounded-full bg-[#DCE4F0]">
                    <div class="h-full rounded-full transition-all duration-500 {{ $sudahAman ? 'bg-gradient-to-r from-emerald-600 to-emerald-400' : 'bg-gradient-to-r from-[#0B1F42] via-[#1D4ED8] to-[#D97706]' }}"
                        style="width: {{ max($skorTerbaikDashboard > 0 ? 4 : 0, $persenGauge) }}%"></div>
                </div>
            </div>
        @endif

        {{-- Baris Passing Grade Resmi per Subtes + Link Kalkulator 40:60 --}}
        <div class="border-t border-[#E6E1D6] px-5 py-4 sm:px-6">
            <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                <span class="font-semibold text-[#0B1F42]">
                    {{ $passingGradeAktif['judul'] }} · Min. Kumulatif <strong class="tabular text-[#1D4ED8]">{{ $passingGradeAktif['skor_min_kumulatif'] }}</strong> ({{ $passingGradeAktif['regulasi'] }})
                </span>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('kalkulator.skd-skb') }}" class="font-semibold text-[#C27803] hover:underline">Kalkulator 40:60 →</a>
                    <a href="{{ route('peserta.materi.index') }}" class="font-semibold text-[#1D4ED8] hover:underline">Bedah Materi LMS →</a>
                </div>
            </div>
            <div class="grid gap-3 sm:grid-cols-3">
                @php
                    $warnaSubtes = [
                        0 => ['bar' => 'bg-[#0B1F42]', 'ring' => 'border-[#0B1F42] bg-[#EEF3FB]', 'badge' => 'bg-[#0B1F42] text-white', 'angka' => 'text-[#0B1F42]'],
                        1 => ['bar' => 'bg-[#1D4ED8]', 'ring' => 'border-[#1D4ED8] bg-[#EFF4FF]', 'badge' => 'bg-[#1D4ED8] text-white', 'angka' => 'text-[#1D4ED8]'],
                        2 => ['bar' => 'bg-[#C27803]', 'ring' => 'border-[#C27803] bg-[#FEF9EC]', 'badge' => 'bg-[#C27803] text-white', 'angka' => 'text-[#8B5E15]'],
                    ];
                @endphp
                @foreach ($passingGradeAktif['subtes'] as $idx => $sub)
                    @php
                        $w = $warnaSubtes[$idx] ?? $warnaSubtes[0];
                        $persenPg = $sub['maks'] > 0 && $sub['pg'] > 0 ? min(100, (int) round(($sub['pg'] / $sub['maks']) * 100)) : 0;
                    @endphp
                    <button type="button" @click="subAktif = {{ $idx }}"
                        class="rounded-2xl border p-4 text-left transition"
                        :class="subAktif === {{ $idx }} ? '{{ $w['ring'] }}' : 'border-[#E6E1D6] bg-[#F8F6F0] hover:border-[#1D4ED8]/40'">
                        <div class="flex items-center justify-between gap-2">
                            <span class="rounded-lg px-2 py-0.5 font-space text-[11px] font-bold {{ $w['badge'] }}">{{ $sub['kode'] }}</span>
                            <span class="text-[11px] font-semibold text-slate-600">{{ $sub['soal'] }} soal · {{ $persenPg }}%</span>
                        </div>
                        <div class="mt-2 flex items-baseline justify-between gap-2">
                            <span class="truncate text-xs font-semibold text-[#0B1F42]">{{ $sub['nama'] }}</span>
                            <span class="shrink-0 font-display text-lg font-bold tabular {{ $w['angka'] }}">{{ $sub['pg'] > 0 ? $sub['pg'] : '-' }}<span class="font-sans text-[11px] font-medium text-slate-500">/{{ $sub['maks'] }}</span></span>
                        </div>
                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-[#E6E1D6]">
                            <div class="h-full rounded-full {{ $w['bar'] }}" style="width: {{ $persenPg }}%"></div>
                        </div>
                    </button>
                @endforeach
            </div>
        </div>
    </section>

    @if (isset($pengumumanAktif) && $pengumumanAktif->isNotEmpty())
        <div class="space-y-2.5">
            @foreach ($pengumumanAktif as $info)
                @php
                    $gayaInfo = match ($info->tipe) {
                        'penting' => 'border-rose-200 bg-rose-50/90 text-rose-900',
                        'event' => 'border-amber-300 bg-[#FEF9EC] text-[#78350F]',
                        default => 'border-[#C9D8EE] bg-[#EEF3FB] text-[#0B1F42]',
                    };
                @endphp
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border px-5 py-3.5 text-xs {{ $gayaInfo }}">
                    <div class="min-w-0">
                        <span class="font-display font-bold">{{ $info->judul }}</span>
                        <span class="ml-1.5 opacity-90">{{ $info->isi }}</span>
                    </div>
                    @if ($info->tautan_url && $info->tautan_label)
                        <a href="{{ $info->tautan_url }}" class="shrink-0 rounded-lg bg-[#0B1F42] px-3 py-1.5 font-semibold text-white hover:bg-[#1D4ED8]">
                            {{ $info->tautan_label }}
                        </a>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if ($sesiBerjalan)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-300 bg-[#FEF9EC] px-5 py-4">
            <div class="text-sm font-semibold text-[#78350F]">
                Ada sesi ujian sedang berlangsung: {{ $sesiBerjalan->paketTryout?->judul }}
            </div>
            <a href="{{ route('ujian.tampil', $sesiBerjalan) }}"
                class="rounded-xl bg-[#C27803] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[#9A5B02]">
                Lanjutkan Ujian
            </a>
        </div>
    @endif

    {{-- Banner Gate Ujian Gratis bila profil / email belum lengkap --}}
    @if (! ($syaratUjianGratis['lengkap'] ?? false))
        <section class="flex flex-col justify-between gap-4 rounded-2xl border border-amber-300 bg-[#FEF9EC] px-5 py-4 sm:flex-row sm:items-center">
            <div class="min-w-0 text-xs text-[#78350F]">
                <p class="font-display text-sm font-bold text-[#0B1F42]">Lengkapi Profil &amp; Verifikasi Email untuk Membuka 3 Paket Gratis</p>
                <p class="mt-0.5">
                    Belum lengkap: <strong>{{ implode(', ', $syaratUjianGratis['kurang'] ?? []) }}</strong> ({{ $syaratUjianGratis['persen'] ?? 0 }}% selesai).
                </p>
            </div>
            <a href="{{ route('akun.keamanan') }}"
                class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-xl bg-[#C27803] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#9A5B02]">
                <i data-lucide="user-check" class="h-3.5 w-3.5"></i>
                <span>Buka Profil</span>
            </a>
        </section>
    @endif

    {{-- DYNAMIC SWAP: JIKA SUDAH PERNAH TRYOUT -> RAPOR DETAIL DI ATAS, 3 GRATIS DI BAWAH --}}
    @if ($tryoutSelesai->isNotEmpty())
        <section id="leaderboard-formasi" class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h3 class="font-display text-lg font-bold text-[#0B1F42]">Rapor Hasil Tryout Anda</h3>
                    <p class="text-xs text-slate-600">Klik kartu rapor untuk membedah soal salah, rekomendasi materi, dan video Mr. Bayu.</p>
                </div>
                <a href="{{ route('peserta.riwayat.index') }}" class="text-xs font-semibold text-[#1D4ED8] hover:underline">
                    Lihat Semua Analitik →
                </a>
            </div>

            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                @foreach ($tryoutSelesai as $itemRapor)
                    @php
                        $s = $itemRapor['sesi'];
                        $p = $itemRapor['peringkat'];
                        $delta = $itemRapor['delta_rank_nasional'] ?? null;
                        $rincian = $itemRapor['rincian_subtes'] ?? [];
                        $topikLemah = $itemRapor['topik_lemah'] ?? [];
                        $skorStr = rtrim(rtrim(number_format($s->total_skor, 1, '.', ''), '0'), '.');
                        $maksStr = rtrim(rtrim(number_format($s->skor_maksimal, 1, '.', ''), '0'), '.');
                    @endphp
                    <a href="{{ route('rapor.tampil', $s) }}"
                        class="group flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#C9D8EE] bg-[#FCFBF8] shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-[#1D4ED8] hover:shadow-md">
                        <div class="flex items-center justify-between gap-3 bg-gradient-to-r from-[#081733] via-[#0B1F42] to-[#1D4ED8] px-5 py-4 text-white">
                            <div class="min-w-0">
                                <h4 class="truncate font-display text-base font-bold text-white">{{ $s->paketTryout?->judul ?? 'Tryout' }}</h4>
                                <p class="mt-0.5 truncate text-[11px] text-sky-100/90">
                                    {{ $s->formasiSeleksi?->nama_instansi ?? 'Target Umum' }} · {{ $s->selesai_pada?->translatedFormat('d M Y, H:i') }} WIB
                                </p>
                            </div>
                            <div class="shrink-0 text-right">
                                <div class="font-display text-2xl font-bold tabular text-amber-300">{{ $skorStr }}<span class="font-sans text-xs font-medium text-sky-100">/{{ $maksStr }}</span></div>
                                <span class="text-[10px] font-semibold {{ $s->lulus_ambang_batas ? 'text-emerald-300' : 'text-amber-200' }}">
                                    {{ $s->lulus_ambang_batas ? 'Lulus Passing Grade' : 'Belum Lulus PG' }}
                                </span>
                            </div>
                        </div>

                        <div class="space-y-4 p-5">
                            {{-- Rincian Subtes TWK / TIU / TKP --}}
                            @if (count($rincian) > 0)
                                <div class="grid grid-cols-3 gap-2.5 text-xs">
                                    @foreach (array_slice($rincian, 0, 3) as $sub)
                                        @php
                                            $sVal = (float) ($sub['skor'] ?? 0);
                                            $sPg = (float) ($sub['pg'] ?? 0);
                                            $aman = $sVal >= $sPg;
                                        @endphp
                                        <div class="rounded-xl border px-3 py-2.5 {{ $aman ? 'border-emerald-200 bg-emerald-50/60' : 'border-amber-200 bg-[#FEF9EC]' }}">
                                            <div class="flex items-center justify-between text-[10px] font-bold">
                                                <span class="text-[#0B1F42]">{{ $sub['kode'] ?? '-' }}</span>
                                                <span class="{{ $aman ? 'text-emerald-700' : 'text-[#C27803]' }}">{{ $aman ? 'Lulus' : 'Kurang' }}</span>
                                            </div>
                                            <div class="mt-0.5 font-display text-lg font-bold tabular text-[#0B1F42]">{{ rtrim(rtrim(number_format($sVal, 1, '.', ''), '0'), '.') }}</div>
                                            <div class="text-[10px] text-slate-600">PG {{ $sPg }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif

                            {{-- Peringkat Nasional (+ Delta Naik/Turun) & Formasi --}}
                            <div class="grid grid-cols-2 gap-2.5 text-xs">
                                <div class="rounded-xl border border-[#D9E4F5] bg-[#EEF3FB] p-3">
                                    <div class="flex items-center justify-between gap-1 text-[10px] font-semibold text-[#1D4ED8]">
                                        <span>Nasional</span>
                                        @if ($delta !== null && $delta !== 0)
                                            <span class="rounded px-1.5 py-0.5 font-bold {{ $delta > 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                                                {{ $delta > 0 ? '▲ +'.$delta : '▼ '.$delta }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="mt-0.5 font-display text-sm font-bold tabular text-[#0B1F42]">
                                        {{ $p['peringkat_indonesia'] ? '#'.$p['peringkat_indonesia'].' / '.$p['total_indonesia'] : '-' }}
                                    </div>
                                </div>
                                <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
                                    <div class="text-[10px] font-semibold text-[#8B5E15]">Formasi Target</div>
                                    <div class="mt-0.5 font-display text-sm font-bold tabular text-[#0B1F42]">
                                        {{ $p['peringkat_formasi'] ? '#'.$p['peringkat_formasi'].' / '.$p['total_formasi'] : '-' }}
                                    </div>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[#EDE8DC] pt-3 text-xs">
                                <span class="text-slate-600">
                                    <strong class="text-rose-700">{{ $itemRapor['jumlah_salah'] }} soal salah</strong>
                                    @if (count($topikLemah) > 0)
                                        · Fokus: {{ implode(', ', array_slice($topikLemah, 0, 2)) }}
                                    @endif
                                </span>
                                <span class="inline-flex items-center gap-1 font-semibold text-[#1D4ED8] group-hover:translate-x-0.5 transition">
                                    <span>Detail, Soal Salah &amp; Materi</span>
                                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- 3 CARD PAKET GRATIS (Di atas jika belum pernah tryout; otomatis turun ke bawah jika sudah punya rapor) --}}
    <section class="space-y-3">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-display text-lg font-bold text-[#0B1F42]">
                {{ $tryoutSelesai->isNotEmpty() ? 'Paket Tryout Gratis Lainnya' : 'Mulai dari 3 Paket Tryout Gratis' }}
            </h3>
            <span class="text-xs font-medium text-slate-600">Masing-masing 1× ikut · Wajib profil lengkap &amp; email terverifikasi</span>
        </div>

        <div class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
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
                <article class="flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-[#1D4ED8]/60 hover:shadow-md">
                    <div>
                        <div class="relative bg-gradient-to-br {{ $headerGratis }} px-5 pb-5 pt-4 text-white">
                            <div class="flex items-start justify-between gap-2">
                                <span class="inline-flex items-center rounded-lg bg-white/15 px-2.5 py-1 text-xs font-semibold text-sky-100 ring-1 ring-white/25">
                                    {{ $meta['level'] }} · {{ $meta['tier'] }}
                                </span>
                                @if ($hasil)
                                    <span class="inline-flex items-center rounded-xl bg-[#FCFBF8] px-3 py-1.5 text-xs font-extrabold tracking-wide text-emerald-800 shadow-xs">
                                        SELESAI
                                    </span>
                                @else
                                    <span class="inline-flex items-center rounded-xl bg-[#D97706] px-3.5 py-1.5 text-xs font-extrabold tracking-wide text-white shadow-xs">
                                        GRATIS 1×
                                    </span>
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
                                        <div class="text-[10px] font-semibold text-[#1D4ED8]">Nasional</div>
                                        <div class="mt-0.5 font-display text-sm font-bold tabular text-[#0B1F42]">
                                            {{ $p['peringkat_indonesia'] ? '#'.$p['peringkat_indonesia'].' / '.$p['total_indonesia'] : '-' }}
                                        </div>
                                    </div>
                                    <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
                                        <div class="text-[10px] font-semibold text-[#8B5E15]">Formasi</div>
                                        <div class="mt-0.5 font-display text-sm font-bold tabular text-[#0B1F42]">
                                            {{ $p['peringkat_formasi'] ? '#'.$p['peringkat_formasi'].' / '.$p['total_formasi'] : '-' }}
                                        </div>
                                    </div>
                                </div>
                            @else
                                <div class="mt-4 flex flex-wrap gap-1.5">
                                    @foreach (($paket->komposisi_json ?? []) as $kunci => $nilai)
                                        <span class="rounded-md bg-[#F4F2EC] px-2 py-1 text-[11px] font-medium text-[#0B1F42] ring-1 ring-[#E6E1D6]">
                                            {{ $kunci }}: {{ $nilai }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="px-5 pb-5">
                        @if ($hasil)
                            <a href="{{ route('rapor.tampil', $hasil['sesi']) }}"
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl bg-[#0B1F42] py-2.5 text-xs font-semibold text-white transition hover:bg-[#1D4ED8]">
                                <span>Lihat Rapor &amp; Soal Salah</span>
                                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                            </a>
                        @elseif (! ($syaratUjianGratis['lengkap'] ?? false))
                            <a href="{{ route('akun.keamanan') }}"
                                class="inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-amber-300 bg-[#FEF9EC] py-2.5 text-xs font-semibold text-[#78350F] transition hover:bg-amber-100">
                                <i data-lucide="lock" class="h-3.5 w-3.5"></i>
                                <span>Lengkapi Profil &amp; Email Dulu</span>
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
        </div>
    </section>

    {{-- PAKET BERBAYAR PENDALAMAN Rp5.000 --}}
    <section class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
        @foreach ($paketBerbayar as $idx => $paket)
            @php $sudahAksesPaket = in_array($paket->id, $aksesPaketIds ?? [], true); @endphp
            <article class="flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#D9C7A3] bg-[#FCFBF8] shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-[#C27803] hover:shadow-md">
                <div>
                    <div class="relative bg-gradient-to-br from-[#1C2A44] via-[#0B1F42] to-[#3B2E1E] px-5 pb-5 pt-4 text-white">
                        <div class="flex items-start justify-between gap-2">
                            <span class="inline-flex items-center gap-1 rounded-lg bg-white/15 px-2.5 py-1 text-xs font-semibold text-amber-200 ring-1 ring-white/20">
                                <i data-lucide="sparkles" class="h-3 w-3 text-amber-300"></i>
                                <span>Pro Set {{ $idx + 1 }}</span>
                            </span>
                            @if ($sudahAksesPaket)
                                <span class="inline-flex items-center rounded-xl bg-emerald-100 px-3 py-1.5 text-xs font-extrabold text-emerald-900 shadow-xs">
                                    SUDAH AKTIF
                                </span>
                            @else
                                <span class="inline-flex items-center rounded-xl bg-[#FEF3C7] px-3 py-1.5 text-xs font-extrabold tabular text-[#78350F] shadow-xs">
                                    Rp{{ number_format($paket->harga_rupiah, 0, ',', '.') }}
                                </span>
                            @endif
                        </div>
                        <div class="mt-4 flex items-center gap-3">
                            <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-white/15">
                                <i data-lucide="{{ $sudahAksesPaket ? 'unlock' : 'lock-keyhole' }}" class="h-5 w-5 text-amber-300"></i>
                            </span>
                            <div class="min-w-0">
                                <h3 class="truncate font-display text-base font-bold text-white">{{ $paket->judul }}</h3>
                                <p class="text-[11px] font-medium text-sky-100">{{ $paket->jumlah_soal }} soal · {{ $paket->durasi_menit }} menit</p>
                            </div>
                        </div>
                    </div>

                    <div class="p-5">
                        <p class="text-xs leading-relaxed text-slate-600">{{ $paket->ringkasan }}</p>
                        <div class="mt-4 flex flex-wrap gap-1.5">
                            @foreach (($paket->komposisi_json ?? []) as $kunci => $nilai)
                                <span class="rounded-md bg-[#F4F2EC] px-2 py-1 text-[11px] font-medium text-[#0B1F42] ring-1 ring-[#E6E1D6]">
                                    {{ $kunci }}: {{ $nilai }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="px-5 pb-5">
                    @if ($sudahAksesPaket)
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
    </section>

    {{-- EVENT TRYOUT AKBAR --}}
    @if (isset($paketTryoutAkbar) && $paketTryoutAkbar->isNotEmpty())
        <section class="space-y-3">
            @foreach ($paketTryoutAkbar as $akbar)
                @php
                    $sudahAksesAkbar = in_array($akbar->id, $aksesPaketIds ?? [], true);
                    $hasilAkbar = $sesiTerbaruPerPaket[$akbar->id] ?? null;
                @endphp
                <article class="overflow-hidden rounded-[22px] border border-amber-300/80 bg-gradient-to-br from-[#0B1F42] via-[#102A61] to-[#1E3A8A] p-5 text-white shadow-sm sm:p-6">
                    <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                        <div>
                            <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                                <span class="rounded-lg bg-[#D97706] px-2.5 py-1 text-white">Event Tryout Akbar</span>
                                <span class="rounded-lg bg-white/15 px-2.5 py-1 text-sky-100">1× Ikut · Peringkat Live</span>
                                @if ($akbar->event_selesai_pada)
                                    <span class="rounded-lg bg-white/10 px-2.5 py-1 text-amber-200">
                                        s/d {{ $akbar->event_selesai_pada->translatedFormat('d M Y, H:i') }} WIB
                                    </span>
                                @endif
                            </div>
                            <h3 class="mt-2.5 font-display text-lg font-bold text-white">{{ $akbar->judul }}</h3>
                            <p class="mt-1 text-xs text-sky-100/90">{{ $akbar->ringkasan }}</p>
                        </div>
                        <div class="shrink-0">
                            @if ($hasilAkbar)
                                <a href="{{ route('rapor.tampil', $hasilAkbar['sesi']) }}" class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-semibold text-white hover:bg-emerald-700">
                                    <span>Rapor &amp; Peringkat Live</span>
                                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                                </a>
                            @elseif ($sudahAksesAkbar)
                                <form method="POST" action="{{ route('ujian.mulai', $akbar->slug) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-xl bg-[#D97706] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#B45309]">
                                        <i data-lucide="play" class="h-3.5 w-3.5"></i>
                                        <span>Mulai Tryout Akbar</span>
                                    </button>
                                </form>
                            @else
                                <button type="button" @click="bukaModalBayar(@js($akbar->slug), @js($akbar->judul), {{ (int) $akbar->harga_rupiah }}, 'tryout_akbar')"
                                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#D97706] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#B45309]">
                                    <i data-lucide="qr-code" class="h-3.5 w-3.5"></i>
                                    <span>Ikut Akbar · Rp{{ number_format($akbar->harga_rupiah, 0, ',', '.') }}</span>
                                </button>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </section>
    @endif

    {{-- SIMULASI KALAU AKU PINDAH FORMASI --}}
    @if (! empty($simulasiFormasi))
        <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-display text-lg font-bold text-[#0B1F42]">Simulasi Kalau Aku Pindah Formasi</h2>
                    <p class="mt-0.5 text-xs text-slate-600">Estimasi posisi skor terbaik Anda pada formasi &amp; daerah lain.</p>
                </div>
                <a href="{{ route('peserta.formasi.index') }}" class="text-xs font-semibold text-[#1D4ED8] underline underline-offset-4 hover:text-[#0B1F42]">Buka Formasi &amp; Adu Side-by-Side →</a>
            </div>
            <div class="mt-4 overflow-x-auto">
                <table class="w-full min-w-[560px] text-left text-xs">
                    <thead>
                        <tr class="border-b border-[#E6E1D6] font-semibold text-slate-500">
                            <th class="pb-2.5 pr-3">Instansi &amp; Jabatan</th>
                            <th class="pb-2.5 pr-3">Provinsi</th>
                            <th class="pb-2.5 pr-3">Kuota</th>
                            <th class="pb-2.5 pr-3">Prediksi Rank</th>
                            <th class="pb-2.5">Zona</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EDE8DC]">
                        @foreach ($simulasiFormasi as $sim)
                            <tr>
                                <td class="py-2.5 pr-3">
                                    <div class="font-semibold text-[#0B1F42]">{{ $sim['instansi'] }}</div>
                                    <div class="text-[11px] text-slate-500">{{ $sim['jabatan'] }}</div>
                                </td>
                                <td class="py-2.5 pr-3 text-slate-700">{{ $sim['provinsi'] }}</td>
                                <td class="py-2.5 pr-3 font-semibold tabular text-[#0B1F42]">{{ $sim['kuota'] }}</td>
                                <td class="py-2.5 pr-3 font-display font-bold tabular text-[#1D4ED8]">#{{ $sim['peringkat_simulasi'] }} / {{ $sim['total_pesaing'] }}</td>
                                <td class="py-2.5">
                                    <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold {{ str_contains($sim['zona'], 'Aman') ? 'bg-emerald-50 text-emerald-800' : (str_contains($sim['zona'], 'SKB') ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700') }}">
                                        {{ $sim['zona'] }}
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        <div class="mt-4 flex flex-wrap items-center justify-between gap-2">
            <p class="text-xs text-slate-600">Bandingkan peluang skormu di berbagai instansi &amp; provinsi secara cepat.</p>
            <a href="{{ route('peserta.formasi.index') }}" class="text-xs font-semibold text-[#1D4ED8] underline underline-offset-4 hover:text-[#0B1F42]">
                Buka Formasi &amp; Peta 3D →
            </a>
        </div>
        </section>
    @endif

    {{-- TRYOUT YANG SUDAH DIIKUTI --}}
    <section>
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <h2 class="font-display text-xl font-bold text-[#0B1F42]">Tryout yang Sudah Diikuti</h2>
                <p class="mt-0.5 text-xs text-slate-600">Klik kartu untuk mengulik soal, pembahasan, dan perbandingan waktu.</p>
            </div>
            @if ($jumlahBukuKesalahan > 0)
                <a href="{{ route('klinik-evaluasi.index') }}" class="text-xs font-semibold text-[#C27803] underline underline-offset-4 hover:text-[#9A5B02]">
                    {{ $jumlahBukuKesalahan }} soal perlu diperbaiki di Klinik Evaluasi →
                </a>
            @else
                <a href="{{ route('peserta.rapor.index') }}" class="text-xs font-semibold text-[#1D4ED8] underline underline-offset-4">
                    Buka Rapor &amp; Analitik →
                </a>
            @endif
        </div>

        @if ($tryoutSelesai->isNotEmpty())
            <div class="mt-4 grid gap-4 md:grid-cols-2">
                @foreach ($tryoutSelesai as $row)
                    @php
                        $s = $row['sesi'];
                        $p = $row['peringkat'];
                        $persenSkor = $s->skor_maksimal > 0 ? min(100, (int) round(($s->total_skor / $s->skor_maksimal) * 100)) : 0;
                    @endphp
                    <a href="{{ route('rapor.tampil', $s) }}"
                        class="group flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs transition duration-200 hover:-translate-y-0.5 hover:border-[#1D4ED8] hover:shadow-md">
                        <div class="h-1 w-full bg-gradient-to-r from-[#0B1F42] via-[#1D4ED8] to-[#C27803]"></div>
                        <div class="p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="truncate font-display text-base font-bold text-[#0B1F42] group-hover:text-[#1D4ED8]">{{ $s->paketTryout?->judul }}</div>
                                    <div class="mt-0.5 truncate text-xs text-slate-500">
                                        {{ $s->formasiSeleksi?->nama_instansi ?? 'Umum' }} · {{ $s->selesai_pada?->translatedFormat('d M Y, H:i') }} WIB
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-xl bg-[#0B1F42] px-3 py-1.5 font-display text-sm font-bold tabular text-white">
                                    {{ rtrim(rtrim(number_format($s->total_skor, 1, '.', ''), '0'), '.') }} / {{ rtrim(rtrim(number_format($s->skor_maksimal, 1, '.', ''), '0'), '.') }}
                                </span>
                            </div>

                            <div class="mt-3.5 h-2 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                                <div class="h-full rounded-full bg-[#1D4ED8]" style="width: {{ $persenSkor }}%"></div>
                            </div>

                            <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                                <div class="rounded-xl border border-[#D9E4F5] bg-[#EEF3FB] p-3">
                                    <div class="font-medium text-[#1D4ED8]">Peringkat Indonesia</div>
                                    <div class="mt-0.5 font-display text-sm font-bold tabular text-[#0B1F42]">
                                        {{ $p['peringkat_indonesia'] ? '#'.$p['peringkat_indonesia'].' dari '.$p['total_indonesia'] : '-' }}
                                    </div>
                                </div>
                                <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
                                    <div class="font-medium text-[#8B5E15]">Peringkat Formasi</div>
                                    <div class="mt-0.5 font-display text-sm font-bold tabular text-[#0B1F42]">
                                        {{ $p['peringkat_formasi'] ? '#'.$p['peringkat_formasi'].' dari '.$p['total_formasi'] : '-' }}
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 flex items-center justify-between text-xs">
                                <span class="inline-flex items-center gap-1 rounded-md px-2 py-1 font-semibold {{ $s->integritas_bersih ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-[#8B5E15]' }}">
                                    <i data-lucide="{{ $s->integritas_bersih ? 'shield-check' : 'alert-triangle' }}" class="h-3.5 w-3.5"></i>
                                    {{ $s->integritas_bersih ? 'Integritas bersih' : $s->jumlah_pelanggaran.' pelanggaran' }}
                                </span>
                                <span class="inline-flex items-center gap-1 font-semibold text-[#1D4ED8]">
                                    <span>Ngulik Soal</span>
                                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="mt-4 rounded-[22px] border border-dashed border-[#D8D1C2] bg-[#FCFBF8] p-8 text-center">
                <p class="text-sm text-slate-600">Belum ada tryout yang selesai. Mulai dari Level 1 gratis di atas untuk melihat peringkat Anda.</p>
            </div>
        @endif
    </section>

    {{-- SWEET MODAL: Pilih Karier --}}
    <div x-show="modalKarier" x-cloak x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        @click.self="modalKarier = false">
        <div x-show="modalKarier" x-transition
            class="w-full max-w-xl overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-2xl">
            <div class="flex items-center justify-between bg-[#0B1F42] px-6 py-4 text-white">
                <div>
                    <h2 class="font-display text-lg font-bold">Pilih Karier Target</h2>
                    <p class="text-xs text-sky-100">Paket ujian &amp; pilihan formasi akan langsung menyesuaikan jalur terpilih.</p>
                </div>
                <button type="button" @click="modalKarier = false" class="rounded-lg bg-white/15 p-1.5 text-white hover:bg-white/25" aria-label="Tutup">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <div class="grid gap-3 p-6 sm:grid-cols-2">
                @foreach ($daftarJalur as $jalur)
                    @php $aktif = $jalurAktif->id === $jalur->id; @endphp
                    <form method="POST" action="{{ route('dashboard.karier') }}">
                        @csrf
                        <input type="hidden" name="jalur_slug" value="{{ $jalur->slug }}">
                        <button type="submit"
                            class="flex w-full items-center gap-3 rounded-xl border p-4 text-left transition {{ $aktif ? 'border-[#1D4ED8] bg-[#E8EFFA] ring-2 ring-[#1D4ED8]/15' : 'border-[#E6E1D6] bg-[#FCFBF8] hover:border-[#1D4ED8]/50' }}">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl font-display text-xs font-bold text-white"
                                style="background-color: {{ $jalur->warna_primer }}">
                                {{ strtoupper(substr($jalur->slug, 0, 3)) }}
                            </span>
                            <div class="min-w-0">
                                <div class="text-sm text-[#0B1F42]"><x-brand-text :suffix="$mapSuffix[$jalur->slug] ?? 'ASN'" /></div>
                                <div class="text-xs text-slate-500">{{ $jalur->label }}</div>
                            </div>
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    </div>

    {{-- SWEET MODAL BESAR: Pilih Formasi Gaya SSCASN (Horizontal Slider Instansi + Tab Grafik Sebaran Kuota) --}}
    <div x-show="modalFormasi" x-cloak x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-3 backdrop-blur-xs sm:p-5"
        @click.self="modalFormasi = false">
        <div x-show="modalFormasi" x-transition
            class="flex max-h-[92vh] w-full max-w-5xl flex-col overflow-hidden rounded-[26px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-2xl">
            <div class="flex shrink-0 items-center justify-between gap-4 bg-gradient-to-r from-[#081733] via-[#0B1F42] to-[#173B7A] px-6 py-5 text-white sm:px-7">
                <div>
                    <h2 class="font-display text-xl font-bold tracking-tight">Pilih Instansi &amp; Formasi Target</h2>
                    <p class="mt-0.5 text-xs text-sky-100">
                        Geser daftar instansi di bawah · Filter otomatis menyesuaikan profil pendidikan Anda (<x-brand-text :suffix="$suffixAktif" />).
                    </p>
                </div>
                <button type="button" @click="modalFormasi = false" class="rounded-xl bg-white/15 p-2 text-white hover:bg-white/25" aria-label="Tutup">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <div class="flex-1 space-y-5 overflow-y-auto p-5 sm:p-7">
                {{-- Bar Profil Pendidikan --}}
                <div class="rounded-2xl border border-[#E6E1D6] bg-[#F4F2EC] p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#0B1F42] text-amber-300">
                                <i data-lucide="graduation-cap" class="h-5 w-5"></i>
                            </span>
                            <div>
                                <div class="text-xs font-semibold text-[#0B1F42]">Profil Pendidikan Anda</div>
                                <div class="text-xs text-slate-600" x-show="jenjangProfil || jurusanProfil">
                                    <span class="font-semibold text-[#0B1F42]" x-text="jenjangProfil || 'Belum diisi'"></span>
                                    <span x-show="jurusanProfil"> · <span x-text="jurusanProfil"></span></span>
                                </div>
                                <div class="text-xs font-medium text-[#8B5E15]" x-show="!jenjangProfil && !jurusanProfil">
                                    Lengkapi jenjang &amp; jurusan agar formasi otomatis terfilter sesuai kualifikasi Anda.
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" x-show="(jenjangProfil || jurusanProfil) && pakaiFilterProfil"
                                @click="pakaiFilterProfil = false; filterJenjangManual = ''; muatFormasiInstansi()"
                                class="inline-flex items-center gap-1 rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                                <i data-lucide="x" class="h-3.5 w-3.5"></i>
                                <span>Hapus Filter Profil</span>
                            </button>
                            <button type="button" x-show="(jenjangProfil || jurusanProfil) && !pakaiFilterProfil"
                                @click="pakaiFilterProfil = true; filterJenjangManual = ''; muatFormasiInstansi()"
                                class="inline-flex items-center gap-1 rounded-lg bg-[#1D4ED8] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#0B1F42]">
                                <span>Aktifkan Filter Profil</span>
                            </button>
                            <button type="button" @click="formEditProfil = !formEditProfil"
                                class="rounded-lg border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-1.5 text-xs font-semibold text-[#0B1F42] hover:bg-[#FCFBF8]">
                                <span x-text="formEditProfil ? 'Tutup Form' : 'Ubah Profil'"></span>
                            </button>
                        </div>
                    </div>

                    <div x-show="formEditProfil" x-cloak class="mt-4 grid gap-3 border-t border-[#E6E1D6] pt-4 sm:grid-cols-12 sm:items-end">
                        <div class="sm:col-span-4">
                            <label class="block text-[11px] font-semibold text-[#0B1F42]">Jenjang Pendidikan</label>
                            <select x-model="jenjangDraft"
                                class="mt-1 w-full rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2 text-xs font-medium text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none">
                                <option value="">-- Pilih Jenjang --</option>
                                <option value="SLTA / SMA / SMK / MA">SLTA / SMA / SMK / MA</option>
                                <option value="Diploma III (D-III)">Diploma III (D-III)</option>
                                <option value="Diploma IV (D-IV)">Diploma IV (D-IV)</option>
                                <option value="Sarjana (S-1)">Sarjana (S-1)</option>
                                <option value="Profesi">Profesi</option>
                                <option value="Magister (S-2)">Magister (S-2)</option>
                                <option value="Doktor (S-3)">Doktor (S-3)</option>
                            </select>
                        </div>
                        <div class="sm:col-span-5">
                            <label class="block text-[11px] font-semibold text-[#0B1F42]">Jurusan / Program Studi</label>
                            <input x-model="jurusanDraft" type="text" placeholder="Contoh: Ekonomi, Akuntansi, Informatika, Hukum, Umum"
                                class="mt-1 w-full rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2 text-xs text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none">
                        </div>
                        <div class="sm:col-span-3">
                            <button type="button" @click="simpanProfilPendidikan()" :disabled="menyimpanProfil"
                                class="w-full rounded-xl bg-[#0B1F42] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8] disabled:opacity-60">
                                <span x-text="menyimpanProfil ? 'Menyimpan...' : 'Simpan Profil'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[#E6E1D6] pt-3">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="mr-1 text-[11px] font-medium text-slate-600">Jenjang:</span>
                            <template x-for="opsi in ['Semua', 'SLTA / SMA / SMK / MA', 'Diploma III (D-III)', 'Sarjana (S-1)', 'Magister (S-2)']" :key="opsi">
                                <button type="button" @click="pilihFilterJenjang(opsi)"
                                    class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition"
                                    :class="(opsi === 'Semua' && !pakaiFilterProfil && !filterJenjangManual) || (filterJenjangManual === opsi)
                                        ? 'bg-[#0B1F42] text-white'
                                        : 'bg-[#FCFBF8] text-slate-700 ring-1 ring-[#D8D1C2] hover:bg-[#FCFBF8]'">
                                    <span x-text="opsi === 'SLTA / SMA / SMK / MA' ? 'SMA/SMK' : (opsi === 'Diploma III (D-III)' ? 'D-III' : (opsi === 'Sarjana (S-1)' ? 'S-1/D-IV' : (opsi === 'Magister (S-2)' ? 'S-2' : opsi)))"></span>
                                </button>
                            </template>
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5" x-show="daftarJenisFormasi.length > 0">
                            <span class="mr-1 text-[11px] font-medium text-slate-600">Jalur:</span>
                            <button type="button" @click="filterJenisFormasi = ''; if (instansiAktif) muatFormasiInstansi()"
                                class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition"
                                :class="!filterJenisFormasi ? 'bg-[#C27803] text-white' : 'bg-[#FCFBF8] text-slate-700 ring-1 ring-[#D8D1C2]'">
                                Semua
                            </button>
                            <template x-for="jf in daftarJenisFormasi.slice(0, 4)" :key="jf">
                                <button type="button" @click="filterJenisFormasi = jf; if (instansiAktif) muatFormasiInstansi()"
                                    class="rounded-lg px-2.5 py-1 text-[11px] font-semibold transition"
                                    :class="filterJenisFormasi === jf ? 'bg-[#1D4ED8] text-white' : 'bg-[#FCFBF8] text-slate-700 ring-1 ring-[#D8D1C2]'"
                                    x-text="jf">
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                {{-- TAHAP 1: HORIZONTAL SLIDER INSTANSI (Gaya SSCASN · Scroll Menyamping) --}}
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h3 class="font-display text-sm font-bold text-[#0B1F42]">1. Pilih Instansi (Geser Menyamping)</h3>
                        <div class="flex items-center gap-2">
                            <div class="relative w-56 sm:w-64">
                                <input x-model="cariInstansi" type="text" placeholder="Cari instansi..."
                                    class="w-full rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] py-1.5 pl-3.5 pr-8 text-xs focus:border-[#1D4ED8] focus:outline-none">
                                <i data-lucide="search" class="pointer-events-none absolute right-2.5 top-2 h-3.5 w-3.5 text-slate-400"></i>
                            </div>
                            <button type="button" @click="geserSlider(-340)" class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#D8D1C2] bg-[#FCFBF8] text-[#0B1F42] hover:bg-[#F4F2EC]" aria-label="Geser kiri">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </button>
                            <button type="button" @click="geserSlider(340)" class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#D8D1C2] bg-[#FCFBF8] text-[#0B1F42] hover:bg-[#F4F2EC]" aria-label="Geser kanan">
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </div>

                    <div x-show="memuatInstansi" class="mt-3 rounded-2xl border border-[#E6E1D6] bg-[#F4F2EC] py-6 text-center text-xs text-slate-600">
                        Memuat daftar instansi...
                    </div>

                    <div x-show="!memuatInstansi" x-ref="sliderInstansi"
                        class="mt-3 flex snap-x snap-mandatory gap-3 overflow-x-auto scroll-smooth pb-3">
                        <template x-for="ins in instansiTerfilter" :key="ins.nama">
                            <button type="button" @click="pilihInstansi(ins)"
                                class="flex w-[168px] shrink-0 snap-start flex-col items-center justify-between gap-2 rounded-2xl border p-3.5 text-center transition"
                                :class="instansiAktif === ins.nama
                                    ? 'border-[#1D4ED8] bg-[#E8EFFA] ring-2 ring-[#1D4ED8]/20 shadow-xs'
                                    : 'border-[#E6E1D6] bg-[#FCFBF8] hover:border-[#1D4ED8]/40'">
                                <div class="flex h-12 w-12 items-center justify-center rounded-xl border border-[#EDE8DC] bg-[#FCFBF8] p-1.5">
                                    <img :src="ins.logo_url" :alt="ins.nama" class="max-h-full max-w-full object-contain">
                                </div>
                                <div class="line-clamp-2 min-h-[2.2em] text-[11px] font-semibold leading-tight text-[#0B1F42]" x-text="ins.nama"></div>
                                <span class="rounded-md bg-[#F4F2EC] px-2 py-0.5 text-[10px] font-semibold tabular text-[#8B5E15]"
                                    x-text="(ins.total_kuota ? (ins.total_kuota + ' kursi · ') : '') + ins.jumlah_formasi + ' formasi'"></span>
                            </button>
                        </template>
                    </div>
                </div>

                {{-- TAB: Daftar Formasi vs Grafik Sebaran Kuota --}}
                <div class="rounded-2xl border border-[#E6E1D6] bg-[#F4F2EC]/80 p-4 sm:p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E6E1D6] pb-3">
                        <div class="flex items-center gap-2">
                            <button type="button" @click="tabModalFormasi = 'daftar'"
                                class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition"
                                :class="tabModalFormasi === 'daftar' ? 'bg-[#0B1F42] text-white' : 'bg-[#FCFBF8] text-slate-700 ring-1 ring-[#D8D1C2]'">
                                Daftar Formasi
                            </button>
                            <button type="button" @click="tabModalFormasi = 'grafik'; muatSebaranFormasi()"
                                class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition"
                                :class="tabModalFormasi === 'grafik' ? 'bg-[#0B1F42] text-white' : 'bg-[#FCFBF8] text-slate-700 ring-1 ring-[#D8D1C2]'">
                                Grafik Sebaran Kuota
                            </button>
                            <template x-if="instansiAktifObj && instansiAktifObj.portal_url">
                                <a :href="instansiAktifObj.portal_url" target="_blank" rel="noopener"
                                    class="inline-flex items-center gap-1 rounded-lg border border-[#D8D1C2] bg-[#FCFBF8] px-2.5 py-1.5 text-[11px] font-semibold text-[#1D4ED8] hover:bg-[#FCFBF8]">
                                    <span>Portal Resmi</span>
                                    <i data-lucide="external-link" class="h-3 w-3"></i>
                                </a>
                            </template>
                        </div>

                        <div x-show="tabModalFormasi === 'daftar' && instansiAktif" class="flex flex-wrap items-center gap-2">
                            <select x-model="filterRegion" @change="filterProvinsi = ''; muatFormasiInstansi()"
                                class="rounded-lg border border-[#D8D1C2] bg-[#FCFBF8] px-2.5 py-1.5 text-xs font-medium text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none">
                                <option value="">Semua Wilayah</option>
                                <template x-for="reg in daftarRegions" :key="reg.nama">
                                    <option :value="reg.nama" x-text="reg.nama + ' (' + reg.jumlah_formasi + ')'"></option>
                                </template>
                            </select>
                            <select x-model="filterProvinsi" @change="muatFormasiInstansi()"
                                class="rounded-lg border border-[#D8D1C2] bg-[#FCFBF8] px-2.5 py-1.5 text-xs font-medium text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none">
                                <option value="">Semua Provinsi</option>
                                <template x-for="prov in daftarProvinsi" :key="prov">
                                    <option :value="prov" x-text="prov"></option>
                                </template>
                            </select>
                            <div class="relative w-full sm:w-48">
                                <input x-model="kataKunci" @input.debounce.300ms="muatFormasiInstansi()" type="text"
                                    placeholder="Saring jabatan..."
                                    class="w-full rounded-lg border border-[#D8D1C2] bg-[#FCFBF8] py-1.5 pl-3 pr-8 text-xs focus:border-[#1D4ED8] focus:outline-none">
                                <i data-lucide="search" class="pointer-events-none absolute right-2.5 top-2 h-3.5 w-3.5 text-slate-400"></i>
                            </div>
                        </div>
                    </div>

                    {{-- Panel Grafik Sebaran Kuota & Radar Geografis --}}
                    <div x-show="tabModalFormasi === 'grafik'" x-cloak class="mt-4 grid gap-4 md:grid-cols-2">
                        <div class="rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-4">
                            <h4 class="text-xs font-bold text-[#0B1F42]">Radar Geografis per Wilayah</h4>
                            <div class="mt-3 space-y-2.5">
                                <template x-for="row in (sebaranData.wilayah || [])" :key="row.region">
                                    <button type="button" @click="filterRegion = row.region; filterProvinsi = ''; tabModalFormasi = 'daftar'; if (instansiAktif) muatFormasiInstansi()" class="block w-full text-left">
                                        <div class="flex items-center justify-between gap-2 text-[11px]">
                                            <span class="truncate font-semibold text-[#0B1F42]" x-text="row.region"></span>
                                            <span class="shrink-0 font-bold tabular text-[#1D4ED8]" x-text="new Intl.NumberFormat('id-ID').format(row.total_kuota) + ' kursi'"></span>
                                        </div>
                                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                                            <div class="h-full rounded-full bg-gradient-to-r from-[#0B1F42] via-[#1D4ED8] to-[#38BDF8] transition-all duration-500"
                                                :style="'width:' + Math.max(4, Math.round((row.total_kuota / maksWilayahSebaran) * 100)) + '%'"></div>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-4">
                            <h4 class="text-xs font-bold text-[#0B1F42]">Top Provinsi Penempatan</h4>
                            <div class="mt-3 space-y-2.5">
                                <template x-for="row in (sebaranData.provinsi || []).slice(0, 8)" :key="row.provinsi">
                                    <button type="button" @click="filterProvinsi = row.provinsi; filterRegion = ''; tabModalFormasi = 'daftar'; if (instansiAktif) muatFormasiInstansi()" class="block w-full text-left">
                                        <div class="flex items-center justify-between gap-2 text-[11px]">
                                            <span class="truncate font-semibold text-[#0B1F42]" x-text="row.provinsi"></span>
                                            <span class="shrink-0 font-bold tabular text-[#8B5E15]" x-text="new Intl.NumberFormat('id-ID').format(row.total_kuota) + ' kursi'"></span>
                                        </div>
                                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                                            <div class="h-full rounded-full bg-[#C27803] transition-all duration-500"
                                                :style="'width:' + Math.max(4, Math.round((row.total_kuota / maksProvinsiSebaran) * 100)) + '%'"></div>
                                        </div>
                                    </button>
                                </template>
                            </div>
                        </div>

                        <div class="rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-4">
                            <h4 class="text-xs font-bold text-[#0B1F42]">Top 10 Instansi Berdasarkan Kuota Kursi</h4>
                            <div class="mt-3 space-y-2.5">
                                <template x-for="row in sebaranData.top_instansi" :key="row.nama">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 text-[11px]">
                                            <span class="truncate font-semibold text-[#0B1F42]" x-text="row.nama"></span>
                                            <span class="shrink-0 font-bold tabular text-[#8B5E15]" x-text="new Intl.NumberFormat('id-ID').format(row.total_kuota)"></span>
                                        </div>
                                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                                            <div class="h-full rounded-full bg-gradient-to-r from-[#0B1F42] to-[#1D4ED8]"
                                                :style="'width:' + Math.max(4, Math.round((row.total_kuota / maksKuotaSebaran) * 100)) + '%'"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-4">
                            <h4 class="text-xs font-bold text-[#0B1F42]">Distribusi Jenjang Pendidikan</h4>
                            <div class="mt-3 space-y-2.5">
                                <template x-for="row in sebaranData.jenjang" :key="row.jenjang">
                                    <div>
                                        <div class="flex items-center justify-between gap-2 text-[11px]">
                                            <span class="truncate font-semibold text-[#0B1F42]" x-text="row.jenjang"></span>
                                            <span class="shrink-0 font-bold tabular text-[#1D4ED8]" x-text="new Intl.NumberFormat('id-ID').format(row.total_kuota) + ' kursi'"></span>
                                        </div>
                                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                                            <div class="h-full rounded-full bg-[#C27803]"
                                                :style="'width:' + Math.max(4, Math.round((row.total_kuota / maksJenjangSebaran) * 100)) + '%'"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>
                    </div>

                    {{-- Panel Daftar Formasi --}}
                    <div x-show="tabModalFormasi === 'daftar'">
                        <div x-show="!instansiAktif" class="py-8 text-center text-xs text-slate-600">
                            Geser dan klik salah satu instansi di atas untuk melihat daftar formasi yang cocok dengan profil Anda.
                        </div>

                        <div x-show="instansiAktif && memuatFormasi" class="flex flex-col items-center justify-center gap-2 py-8 text-xs font-medium text-[#1D4ED8]">
                            <span class="h-6 w-6 animate-spin rounded-full border-2 border-[#1D4ED8] border-t-transparent"></span>
                            <span>Menyesuaikan formasi dengan profil pendidikan Anda...</span>
                        </div>

                        <div x-show="instansiAktif && !memuatFormasi && daftarFormasi.length > 0" class="mt-4 grid gap-3 md:grid-cols-2">
                            <template x-for="f in daftarFormasi" :key="f.id">
                                <form method="POST" action="{{ route('dashboard.formasi') }}"
                                    class="flex flex-col justify-between gap-3 rounded-xl border bg-[#FCFBF8] p-4 transition"
                                    :class="formasiTerpilihId === f.id ? 'border-[#1D4ED8] bg-[#E8EFFA]/60 ring-2 ring-[#1D4ED8]/15' : 'border-[#E6E1D6] hover:border-[#1D4ED8]/50'">
                                    @csrf
                                    <input type="hidden" name="jalur_slug" :value="f.jalur_slug">
                                    <input type="hidden" name="formasi_pilihan_id" :value="f.id">
                                    <div class="flex items-start gap-3">
                                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-[#EDE8DC] bg-[#FCFBF8] p-1">
                                            <img :src="f.logo_url" :alt="f.ins_nm" class="max-h-full max-w-full object-contain">
                                        </div>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <span class="rounded bg-[#E8EFFA] px-1.5 py-0.5 text-[10px] font-bold text-[#1D4ED8]" x-text="f.jenis_formasi || 'UMUM'"></span>
                                                <span x-show="f.usia_label && f.usia_label !== 'Sesuai ketentuan instansi'" class="rounded bg-[#F4F2EC] px-1.5 py-0.5 text-[10px] font-semibold text-slate-700" x-text="f.usia_label"></span>
                                                <span x-show="f.is_butuh_str" class="rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-[#8B5E15]">Wajib STR</span>
                                                <span x-show="f.is_disabilitas" class="rounded bg-emerald-100 px-1.5 py-0.5 text-[10px] font-bold text-emerald-800">Ramah Disabilitas</span>
                                            </div>
                                            <div class="mt-1 text-sm font-bold text-[#0B1F42]" x-text="f.jp_nama"></div>
                                            <div class="mt-0.5 line-clamp-2 text-xs font-medium text-[#1D4ED8]" x-text="f.pendidikan_nm"></div>
                                            <div class="mt-1.5 flex flex-wrap gap-x-3 gap-y-1 text-[11px] text-slate-600">
                                                <span>Kuota: <strong class="tabular text-[#0B1F42]" x-text="f.jml_formasi"></strong></span>
                                                <span class="line-clamp-1" x-text="f.lokasi_nm"></span>
                                                <span class="font-semibold text-[#8B5E15]" x-text="f.gaji_label"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="button" @click="bukaPreviewFormasi(f)"
                                            class="shrink-0 rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3 py-2 text-xs font-semibold text-[#0B1F42] hover:bg-[#FCFBF8]">
                                            Tugas &amp; Syarat
                                        </button>
                                        <button type="submit" class="flex-1 rounded-xl py-2 text-xs font-semibold text-white transition"
                                            :class="formasiTerpilihId === f.id ? 'bg-emerald-700' : 'bg-[#0B1F42] hover:bg-[#1D4ED8]'">
                                            <span x-text="formasiTerpilihId === f.id ? 'Sedang Dipilih' : 'Pilih Formasi Ini'"></span>
                                        </button>
                                    </div>
                                </form>
                            </template>
                        </div>

                        <div x-show="instansiAktif && !memuatFormasi && daftarFormasi.length === 0" class="py-8 text-center">
                            <p class="text-xs text-slate-600">Tidak ada formasi yang cocok dengan filter profil saat ini di instansi ini.</p>
                            <button type="button" @click="pakaiFilterProfil = false; filterJenjangManual = ''; filterJenisFormasi = ''; kataKunci = ''; muatFormasiInstansi()"
                                class="mt-3 rounded-xl bg-[#0B1F42] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8]">
                                Tampilkan Semua Formasi di Instansi Ini
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- SWEET MODAL: Detail Tugas, Peringkat, Sebaran Provinsi & Persiapan SKB Formasi Aktif --}}
    @if ($formasiPilihan)
        @php
            $syaratAktif = $formasiPilihan->daftarPersyaratan();
            $persainganAktif = $detailFormasiAktif['statistik_persaingan'] ?? ['total_pemilih' => 0, 'sebaran_provinsi' => [], 'leaderboard' => ['baris' => [], 'posisi_user' => null]];
            $kisiSkbAktif = $detailFormasiAktif['kisi_skb'] ?? null;
        @endphp
        <div x-show="modalDetailFormasi" x-cloak x-transition.opacity
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs"
            @click.self="modalDetailFormasi = false">
            <div x-show="modalDetailFormasi" x-transition x-data="{ tabDetailAktif: 'syarat' }"
                class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-[26px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-2xl">
                <div class="flex shrink-0 items-center justify-between gap-4 bg-gradient-to-r from-[#081733] via-[#0B1F42] to-[#173B7A] px-6 py-5 text-white">
                    <div class="flex min-w-0 items-center gap-3">
                        @if ($logoFormasiAktif)
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#FCFBF8] p-1.5 shadow-sm">
                                <img src="{{ $logoFormasiAktif }}" alt="{{ $formasiPilihan->nama_instansi }}" class="max-h-full max-w-full object-contain">
                            </div>
                        @endif
                        <div class="min-w-0">
                            <h2 class="truncate font-display text-lg font-bold">{{ $formasiPilihan->nama_jabatan }}</h2>
                            <p class="truncate text-xs text-sky-100">{{ $formasiPilihan->nama_instansi }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        @if ($portalFormasiAktif)
                            <a href="{{ $portalFormasiAktif }}" target="_blank" rel="noopener"
                                class="rounded-lg bg-white/15 px-3 py-1.5 text-xs font-semibold text-amber-200 hover:bg-white/25">Portal Resmi ↗</a>
                        @endif
                        <button type="button" @click="modalDetailFormasi = false" class="rounded-xl bg-white/15 p-2 text-white hover:bg-white/25" aria-label="Tutup">
                            <i data-lucide="x" class="h-5 w-5"></i>
                        </button>
                    </div>
                </div>

                <div class="flex flex-wrap gap-1.5 border-b border-[#E6E1D6] bg-[#F4F2EC] px-6 py-2.5 text-xs font-semibold">
                    <button type="button" @click="tabDetailAktif = 'syarat'" class="rounded-lg px-3.5 py-1.5 transition"
                        :class="tabDetailAktif === 'syarat' ? 'bg-[#0B1F42] text-white' : 'text-[#0B1F42] hover:bg-[#ECE8DE]'">Detail &amp; Syarat</button>
                    <button type="button" @click="tabDetailAktif = 'sebaran'" class="rounded-lg px-3.5 py-1.5 transition"
                        :class="tabDetailAktif === 'sebaran' ? 'bg-[#1D4ED8] text-white' : 'text-[#0B1F42] hover:bg-[#ECE8DE]'">
                        Peringkat &amp; Sebaran ({{ $persainganAktif['total_pemilih'] }})
                    </button>
                    <button type="button" @click="tabDetailAktif = 'skb'" class="rounded-lg px-3.5 py-1.5 transition"
                        :class="tabDetailAktif === 'skb' ? 'bg-[#C27803] text-white' : 'text-[#0B1F42] hover:bg-[#ECE8DE]'">Persiapan SKB</button>
                </div>

                <div class="flex-1 space-y-5 overflow-y-auto p-6">
                    <div x-show="tabDetailAktif === 'syarat'" class="space-y-5">
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC] p-3">
                                <div class="text-[11px] font-medium text-[#1D4ED8]">Jenis Formasi</div>
                                <div class="mt-0.5 text-xs font-bold text-[#0B1F42]">{{ $formasiPilihan->jenis_formasi ?? 'UMUM' }}</div>
                            </div>
                            <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC] p-3">
                                <div class="text-[11px] font-medium text-[#1D4ED8]">Kuota &amp; Batas SKB</div>
                                <div class="mt-0.5 text-xs font-bold tabular text-[#0B1F42]">{{ $formasiPilihan->kuota }} kursi · {{ $formasiPilihan->kuota * 3 }} SKB</div>
                            </div>
                            <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC] p-3">
                                <div class="text-[11px] font-medium text-[#1D4ED8]">Rentang Usia</div>
                                <div class="mt-0.5 text-xs font-bold text-[#0B1F42]">{{ $formasiPilihan->rentangUsiaLabel() }}</div>
                            </div>
                            <div class="rounded-xl border border-amber-200 bg-amber-50/70 p-3">
                                <div class="text-[11px] font-medium text-[#8B5E15]">Estimasi Penghasilan</div>
                                <div class="mt-0.5 text-xs font-bold tabular text-[#0B1F42]">{{ $formasiPilihan->rentangGajiLabel() }}</div>
                            </div>
                        </div>

                        <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4 text-xs">
                            <div class="font-bold text-[#0B1F42]">Unit Kerja &amp; Lokasi Penempatan</div>
                            <p class="mt-1 leading-relaxed text-slate-700">{{ $formasiPilihan->lokasi_penempatan }}</p>
                            <div class="mt-3 font-bold text-[#0B1F42]">Kualifikasi Pendidikan</div>
                            <p class="mt-1 leading-relaxed text-slate-700">{{ $formasiPilihan->kualifikasi_pendidikan }}</p>
                        </div>

                        @if ($formasiPilihan->jobdesc)
                            <div class="rounded-2xl border border-[#D9E4F5] bg-[#EEF3FB] p-4 text-xs">
                                <div class="font-bold text-[#0B1F42]">Uraian Tugas (Jobdesc)</div>
                                <p class="mt-1.5 leading-relaxed text-slate-700">{{ $formasiPilihan->jobdesc }}</p>
                            </div>
                        @endif

                        @if (count($syaratAktif) > 0)
                            <div>
                                <div class="mb-2.5 flex items-center justify-between">
                                    <h3 class="font-display text-sm font-bold text-[#0B1F42]">Checklist Persyaratan Dokumen ({{ count($syaratAktif) }})</h3>
                                    @if ($formasiPilihan->is_butuh_str)
                                        <span class="rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-[#8B5E15]">Wajib STR</span>
                                    @endif
                                </div>
                                <ul class="space-y-2">
                                    @foreach ($syaratAktif as $syarat)
                                        <li class="flex items-start gap-2.5 rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-3 text-xs">
                                            <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full {{ $syarat['wajib'] ? 'bg-[#0B1F42] text-white' : 'bg-[#ECE8DE] text-slate-600' }}">
                                                <i data-lucide="check" class="h-2.5 w-2.5"></i>
                                            </span>
                                            <span class="flex-1 leading-relaxed text-slate-700">{{ $syarat['nama'] }}</span>
                                            <span class="shrink-0 rounded px-2 py-0.5 text-[10px] font-bold {{ $syarat['wajib'] ? 'bg-[#E8EFFA] text-[#1D4ED8]' : 'bg-[#F4F2EC] text-slate-600' }}">
                                                {{ $syarat['wajib'] ? 'Wajib' : 'Opsional' }}
                                            </span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>

                    <div x-show="tabDetailAktif === 'sebaran'" x-cloak class="space-y-4 text-xs">
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="rounded-xl border border-[#D9E4F5] bg-[#EEF3FB] p-4">
                                <div class="text-[11px] font-medium text-[#1D4ED8]">Total Pemilih Formasi</div>
                                <div class="mt-1 font-display text-2xl font-bold tabular text-[#0B1F42]">{{ $persainganAktif['total_pemilih'] }} orang</div>
                            </div>
                            <div class="rounded-xl border border-amber-200 bg-[#FEF9EC] p-4">
                                <div class="text-[11px] font-medium text-[#8B5E15]">Peringkat Anda</div>
                                <div class="mt-1 font-display text-2xl font-bold tabular text-[#C27803]">
                                    {{ $persainganAktif['leaderboard']['posisi_user'] ? '#'.$persainganAktif['leaderboard']['posisi_user'] : 'Belum ada' }}
                                </div>
                            </div>
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 p-4">
                                <div class="text-[11px] font-medium text-emerald-800">Ambang Aman 2024</div>
                                <div class="mt-1 font-display text-2xl font-bold tabular text-[#0B1F42]">
                                    {{ $ambangAmanAktif ? $ambangAmanAktif['ambang_aman'] : $passingGradeAktif['skor_min_kumulatif'] }}
                                    <span class="font-sans text-[11px] font-semibold text-emerald-700">({{ $ambangAmanAktif ? '~1:'.$ambangAmanAktif['rasio_estimasi'] : 'PG' }})</span>
                                </div>
                            </div>
                            <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC] p-4">
                                <div class="text-[11px] font-medium text-slate-600">Batas Lolos SKB (3×)</div>
                                <div class="mt-1 font-display text-2xl font-bold tabular text-[#0B1F42]">{{ $formasiPilihan->kuota * 3 }} besar</div>
                            </div>
                        </div>

                        @if (($persainganAktif['total_pemilih'] ?? 0) === 0)
                            <div class="rounded-xl border border-amber-200 bg-[#FEF9EC] px-4 py-3 text-xs text-[#78350F]">
                                @if (($persainganAktif['total_pemilih_instansi'] ?? 0) > 0)
                                    Anda peserta pertama di jabatan ini. Sebagai acuan terdekat, terdapat <strong>{{ $persainganAktif['total_pemilih_instansi'] }} peserta aktif</strong> di instansi yang sama ({{ $formasiPilihan->nama_instansi }}).
                                @else
                                    Anda adalah pelopor pertama yang mengunci formasi ini. Peringkat dan sebaran daerah akan diperbarui otomatis seiring peserta lain bergabung.
                                @endif
                            </div>
                        @endif

                        <div class="rounded-2xl border border-[#E6E1D6] bg-[#F4F2EC]/70 p-4">
                            <h3 class="font-display text-sm font-bold text-[#0B1F42]">Sebaran Pemilih per Provinsi</h3>
                            @if (count($persainganAktif['sebaran_provinsi']) > 0)
                                <div class="mt-3 space-y-2.5">
                                    @foreach ($persainganAktif['sebaran_provinsi'] as $sp)
                                        <div>
                                            <div class="flex items-center justify-between text-[11px]">
                                                <span class="font-semibold text-[#0B1F42]">{{ $sp['provinsi'] }}</span>
                                                <span class="font-bold tabular text-[#1D4ED8]">{{ $sp['jumlah'] }} orang ({{ $sp['persen'] }}%)</span>
                                            </div>
                                            <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-[#E6E1D6]">
                                                <div class="h-full rounded-full bg-gradient-to-r from-[#0B1F42] to-[#1D4ED8]" style="width: {{ max(6, $sp['persen']) }}%"></div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="mt-2 text-slate-500">Belum ada sebaran pemilih tercatat pada formasi ini.</p>
                            @endif
                        </div>

                        @if (count($persainganAktif['leaderboard']['baris'] ?? []) > 0)
                            <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4">
                                <h3 class="font-display text-sm font-bold text-[#0B1F42]">Peringkat Teratas Formasi Ini</h3>
                                <div class="mt-2 divide-y divide-[#EDE8DC]">
                                    @foreach ($persainganAktif['leaderboard']['baris'] as $brs)
                                        <div class="flex items-center justify-between py-2">
                                            <div>
                                                <span class="mr-2 font-display font-bold tabular text-[#1D4ED8]">#{{ $brs['peringkat'] }}</span>
                                                <span class="font-semibold text-[#0B1F42]">{{ $brs['nama'] }}</span>
                                            </div>
                                            <span class="font-display font-bold tabular text-[#0B1F42]">{{ $brs['skor'] }} / {{ $brs['maks'] }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>

                    <div x-show="tabDetailAktif === 'skb'" x-cloak class="space-y-4 text-xs">
                        @if ($kisiSkbAktif)
                            <div class="rounded-2xl border border-amber-200 bg-[#FEF9EC] p-4">
                                <div class="text-[11px] font-bold uppercase tracking-wide text-[#8B5E15]">{{ $kisiSkbAktif['bobot_label'] }}</div>
                                <p class="mt-1 leading-relaxed text-[#0B1F42]">{{ $kisiSkbAktif['ringkasan'] }}</p>
                            </div>
                            <div class="space-y-2.5">
                                @foreach ($kisiSkbAktif['komponen'] as $komp)
                                    <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC]/60 p-3.5">
                                        <div class="font-bold text-[#0B1F42]">{{ $komp['judul'] }}</div>
                                        <p class="mt-0.5 text-slate-600">{{ $komp['keterangan'] }}</p>
                                    </div>
                                @endforeach
                            </div>
                            <div class="rounded-2xl border border-[#D9E4F5] bg-[#EEF3FB] p-4">
                                <div class="font-bold text-[#0B1F42]">Langkah Persiapan Awal (SKB Tipis-Tipis)</div>
                                <ul class="mt-2 list-disc space-y-1 pl-4 text-slate-700">
                                    @foreach ($kisiSkbAktif['langkah_persiapan'] as $l)
                                        <li>{{ $l }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- SWEET MODAL: Preview Formasi di dalam Modal Pencarian --}}
    <div x-show="previewFormasi" x-cloak x-transition.opacity
        class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-950/70 p-4 backdrop-blur-xs"
        @click.self="previewFormasi = null">
        <div x-show="previewFormasi" x-transition
            class="flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-2xl">
            <div class="flex items-center justify-between gap-3 bg-[#0B1F42] px-6 py-4 text-white">
                <div class="min-w-0">
                    <h2 class="truncate font-display text-base font-bold" x-text="previewFormasi?.jp_nama"></h2>
                    <p class="truncate text-xs text-sky-100" x-text="previewFormasi?.ins_nm"></p>
                </div>
                <button type="button" @click="previewFormasi = null" class="rounded-lg bg-white/15 p-1.5 text-white hover:bg-white/25" aria-label="Tutup">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <div class="flex-1 space-y-4 overflow-y-auto p-6 text-xs">
                <div class="flex flex-wrap gap-1.5">
                    <span class="rounded bg-[#E8EFFA] px-2 py-0.5 font-bold text-[#1D4ED8]" x-text="previewFormasi?.jenis_formasi || 'UMUM'"></span>
                    <span class="rounded bg-[#F4F2EC] px-2 py-0.5 font-semibold text-slate-700" x-text="previewFormasi?.usia_label"></span>
                    <span class="rounded bg-amber-100 px-2 py-0.5 font-semibold text-[#8B5E15]" x-text="previewFormasi?.gaji_label"></span>
                    <span class="rounded bg-[#F4F2EC] px-2 py-0.5 font-semibold text-slate-700" x-text="'Kuota ' + (previewFormasi?.jml_formasi || 1)"></span>
                </div>
                <div class="rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-3.5">
                    <div class="font-bold text-[#0B1F42]">Lokasi / Unit Kerja</div>
                    <p class="mt-1 text-slate-700" x-text="previewFormasi?.lokasi_nm"></p>
                </div>
                <div class="rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-3.5">
                    <div class="font-bold text-[#0B1F42]">Kualifikasi Pendidikan Lengkap</div>
                    <p class="mt-1 leading-relaxed text-slate-700" x-text="previewFormasi?.pendidikan_nm"></p>
                </div>
                <div x-show="previewFormasi?.jobdesc" class="rounded-xl border border-[#D9E4F5] bg-[#EEF3FB] p-3.5">
                    <div class="font-bold text-[#0B1F42]">Uraian Tugas (Jobdesc)</div>
                    <p class="mt-1 leading-relaxed text-slate-700" x-text="previewFormasi?.jobdesc"></p>
                </div>
                <div x-show="previewFormasi?.persyaratan && previewFormasi.persyaratan.length > 0">
                    <div class="mb-2 font-bold text-[#0B1F42]" x-text="'Persyaratan Dokumen (' + (previewFormasi?.persyaratan?.length || 0) + ')'"></div>
                    <ul class="space-y-1.5">
                        <template x-for="(sy, idx) in (previewFormasi?.persyaratan || [])" :key="idx">
                            <li class="flex items-start justify-between gap-2 rounded-lg border border-[#E6E1D6] bg-[#FCFBF8] px-3 py-2">
                                <span class="text-slate-700" x-text="sy.nama"></span>
                                <span class="shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold"
                                    :class="sy.wajib ? 'bg-[#E8EFFA] text-[#1D4ED8]' : 'bg-[#F4F2EC] text-slate-600'"
                                    x-text="sy.wajib ? 'Wajib' : 'Opsional'"></span>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </div>
    </div>

    {{-- SWEET MODAL: Pembayaran REAL QRIS EMVCo (Scannable) & Transfer Bank --}}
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
                    <span>Membuat QRIS EMVCo dinamis &amp; kode unik...</span>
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
                    <div class="text-[11px] text-slate-500">
                        Termasuk kode unik <strong class="tabular text-[#8B5E15]" x-text="invoiceAktif?.kode_unik ?? '-'"></strong> · Invoice <span class="font-mono-tech font-semibold text-[#1D4ED8]" x-text="invoiceAktif?.nomor_invoice || '-'"></span>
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
                                class="rounded-lg border border-[#D8D1C2] bg-[#FCFBF8] px-2.5 py-1.5 text-xs font-semibold text-[#0B1F42] hover:bg-[#F4F2EC]">
                                Salin
                            </button>
                        </div>
                    </template>
                    <div class="text-center text-xs text-slate-600">
                        Transfer tepat <strong class="tabular text-[#0B1F42]" x-text="formatRupiah(invoiceAktif?.nominal_rupiah || totalBayarAktif)"></strong> (nominal unik)
                    </div>
                </div>

                <p class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/80 px-3.5 py-2.5 text-xs leading-relaxed text-emerald-900">
                    {{ config('jebolin.kontak.garansi') }}
                </p>

                <button type="button" @click="konfirmasiBayar()" :disabled="memuatInvoice || !invoiceAktif"
                    class="mt-4 w-full rounded-xl bg-[#0B1F42] py-2.5 text-sm font-semibold text-white transition hover:bg-[#1D4ED8] disabled:opacity-60">
                    Saya Sudah Bayar (Konfirmasi Invoice)
                </button>
                <a x-show="invoiceAktif?.whatsapp_url" :href="invoiceAktif?.whatsapp_url" target="_blank" rel="noopener"
                    class="mt-2 inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-emerald-300 bg-emerald-50 py-2 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">
                    <i data-lucide="message-circle" class="h-3.5 w-3.5"></i>
                    <span>Bantuan Aktivasi Cepat via WhatsApp</span>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
function dashboardPeserta(config) {
    return {
        jalurSlug: config.jalurAwal,
        formasiTerpilihId: config.formasiTerpilihId,
        daftarInstansi: [],
        daftarJenisFormasi: [],
        daftarRegions: [],
        daftarProvinsi: [],
        filterRegion: '',
        filterProvinsi: '',
        filterJenisFormasi: '',
        previewFormasi: null,
        modalDetailFormasi: false,
        tabModalFormasi: 'daftar',
        sebaranData: { top_instansi: [], jenjang: [], wilayah: [], provinsi: [] },
        cariInstansi: '',
        instansiAktif: config.instansiAwal || '',
        daftarFormasi: [],
        kataKunci: '',
        memuatInstansi: false,
        memuatFormasi: false,
        jenjangProfil: config.jenjangAwal || '',
        jurusanProfil: config.jurusanAwal || '',
        jenjangDraft: config.jenjangAwal || '',
        jurusanDraft: config.jurusanAwal || '',
        formEditProfil: !(config.jenjangAwal && config.jurusanAwal),
        menyimpanProfil: false,
        pakaiFilterProfil: Boolean(config.jenjangAwal || config.jurusanAwal),
        filterJenjangManual: '',
        modalKarier: false,
        modalFormasi: false,
        modalBayar: false,
        modeBeli: 'satuan',
        hargaBundle: config.hargaBundle || 12000,
        metodeBayar: 'qris',
        paketBayarSlug: '',
        paketBayarJudul: '',
        paketBayarHarga: 5000,
        memuatInvoice: false,
        invoiceAktif: null,
        qrisImageDataUrl: '',
        get instansiTerfilter() {
            const q = this.cariInstansi.trim().toLowerCase();
            if (!q) return this.daftarInstansi;
            return this.daftarInstansi.filter(i => i.nama.toLowerCase().includes(q));
        },
        get instansiAktifObj() {
            return this.daftarInstansi.find(i => i.nama === this.instansiAktif) || null;
        },
        get maksKuotaSebaran() {
            return Math.max(1, ...(this.sebaranData.top_instansi || []).map(x => x.total_kuota || 0));
        },
        get maksJenjangSebaran() {
            return Math.max(1, ...(this.sebaranData.jenjang || []).map(x => x.total_kuota || 0));
        },
        get maksWilayahSebaran() {
            return Math.max(1, ...(this.sebaranData.wilayah || []).map(x => x.total_kuota || 0));
        },
        get maksProvinsiSebaran() {
            return Math.max(1, ...(this.sebaranData.provinsi || []).map(x => x.total_kuota || 0));
        },
        get totalBayarAktif() {
            return this.modeBeli === 'semua' ? this.hargaBundle : this.paketBayarHarga;
        },
        formatRupiah(angka) {
            return 'Rp' + new Intl.NumberFormat('id-ID').format(angka || 0);
        },
        geserSlider(px) {
            if (this.$refs.sliderInstansi) {
                this.$refs.sliderInstansi.scrollBy({ left: px, behavior: 'smooth' });
            }
        },
        async bukaModalFormasi() {
            this.modalFormasi = true;
            this.tabModalFormasi = 'daftar';
            if (this.daftarInstansi.length === 0) {
                await this.muatDaftarInstansi();
            }
            if (this.instansiAktif) {
                await this.muatFormasiInstansi();
            }
        },
        async muatDaftarInstansi() {
            this.memuatInstansi = true;
            try {
                const resp = await fetch(config.apiMetaUrl + '?jalur=' + encodeURIComponent(this.jalurSlug), {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await resp.json();
                const d = json.data || {};
                this.daftarInstansi = d.instansi || [];
                this.daftarJenisFormasi = d.jenis_formasi || [];
                this.daftarRegions = d.regions || [];
                this.daftarProvinsi = d.provinsi || [];
            } catch (e) {
                this.daftarInstansi = [];
                this.daftarJenisFormasi = [];
            } finally {
                this.memuatInstansi = false;
            }
        },
        async muatSebaranFormasi() {
            if (this.sebaranData.top_instansi.length > 0) return;
            try {
                const resp = await fetch(config.apiSebaranUrl + '?jalur=' + encodeURIComponent(this.jalurSlug), {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await resp.json();
                if (json.success && json.data) {
                    this.sebaranData = json.data;
                }
            } catch (e) {}
        },
        async pilihInstansi(ins) {
            this.instansiAktif = ins.nama;
            this.tabModalFormasi = 'daftar';
            this.kataKunci = '';
            await this.muatFormasiInstansi();
        },
        pilihFilterJenjang(opsi) {
            if (opsi === 'Semua') {
                this.filterJenjangManual = '';
                this.pakaiFilterProfil = false;
            } else {
                this.filterJenjangManual = opsi;
                this.pakaiFilterProfil = false;
            }
            if (this.instansiAktif) this.muatFormasiInstansi();
        },
        async muatFormasiInstansi() {
            if (!this.instansiAktif) return;
            if (this.abortFormasi) this.abortFormasi.abort();
            this.abortFormasi = new AbortController();
            this.memuatFormasi = true;
            try {
                const params = new URLSearchParams({
                    jalur: this.jalurSlug,
                    instansi: this.instansiAktif,
                    include_meta: '0',
                    limit: '50'
                });
                if (this.kataKunci.trim()) params.set('q', this.kataKunci.trim());
                if (this.filterJenisFormasi) params.set('jenis_formasi', this.filterJenisFormasi);
                if (this.filterRegion) params.set('region', this.filterRegion);
                if (this.filterProvinsi) params.set('provinsi', this.filterProvinsi);
                if (this.filterJenjangManual) {
                    params.set('jenjang', this.filterJenjangManual);
                } else if (this.pakaiFilterProfil) {
                    if (this.jenjangProfil) params.set('jenjang', this.jenjangProfil);
                    if (this.jurusanProfil) params.set('jurusan', this.jurusanProfil);
                }
                const resp = await fetch(config.apiFormasiUrl + '?' + params.toString(), {
                    headers: { 'Accept': 'application/json' },
                    signal: this.abortFormasi.signal,
                });
                const json = await resp.json();
                this.daftarFormasi = json.data || [];
            } catch (e) {
                if (e.name !== 'AbortError') this.daftarFormasi = [];
            } finally {
                this.memuatFormasi = false;
            }
        },
        async simpanProfilPendidikan() {
            this.menyimpanProfil = true;
            try {
                const resp = await fetch(config.apiProfilUrl, {
                    method: 'PUT',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
                    },
                    body: JSON.stringify({
                        jenjang_pendidikan: this.jenjangDraft,
                        jurusan: this.jurusanDraft,
                    }),
                });
                const json = await resp.json();
                if (resp.ok && json.success) {
                    this.jenjangProfil = json.data.jenjang_pendidikan || '';
                    this.jurusanProfil = json.data.jurusan || '';
                    this.pakaiFilterProfil = Boolean(this.jenjangProfil || this.jurusanProfil);
                    this.filterJenjangManual = '';
                    this.formEditProfil = false;
                    if (window.JebolinModal) window.JebolinModal.toastSukses('Profil pendidikan disimpan.');
                    if (this.instansiAktif) await this.muatFormasiInstansi();
                } else if (window.JebolinModal) {
                    window.JebolinModal.toastGalat(json.message || 'Gagal menyimpan profil pendidikan.');
                }
            } catch (e) {
                if (window.JebolinModal) window.JebolinModal.toastGalat('Gagal menghubungi server.');
            } finally {
                this.menyimpanProfil = false;
            }
        },
        async bukaPreviewFormasi(f) {
            this.previewFormasi = f;
            try {
                const resp = await fetch(config.apiDetailBaseUrl + '/' + f.id, {
                    headers: { 'Accept': 'application/json' }
                });
                const json = await resp.json();
                if (resp.ok && json.success && json.data && this.previewFormasi && this.previewFormasi.id === f.id) {
                    this.previewFormasi = json.data;
                }
            } catch (e) {}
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
                const resp = await fetch(config.apiBuatInvoiceUrl, {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': config.csrfToken,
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
            const resp = await fetch(`${config.apiKonfirmasiBaseUrl}/${this.invoiceAktif.id}/konfirmasi`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': config.csrfToken,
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
    };
}
</script>
@endsection
