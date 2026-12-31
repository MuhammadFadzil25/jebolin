@extends('layouts.dashboard')

@section('judul', 'Formasi & Peta 3D Indonesia — jebolin.com')
@section('judul_halaman', 'Formasi')

@section('konten')
@php
    $logoAktif = $formasiPilihan ? \App\DTO\FormasiItemData::logoUntukInstansi($formasiPilihan->nama_instansi) : null;
    $suffixAktif = match ($jalurAktif->slug) {
        'bumn' => 'BUMN',
        'pppk' => 'PPPK',
        'kedinasan' => 'Kedinasan',
        'utbk' => 'PTN',
        default => 'ASN',
    };
    $geoProvinsiList = is_array($geoIndonesia['provinsi'] ?? null) ? $geoIndonesia['provinsi'] : [];
    $kuotaAktif = $formasiPilihan ? max(1, (int) $formasiPilihan->kuota) : 0;
    $rasioEstAktif = (int) ($ambangAmanAktif['rasio_estimasi'] ?? 0);
    $estimasiPelamar2024 = ($formasiPilihan && $rasioEstAktif > 0) ? $kuotaAktif * $rasioEstAktif : 0;
    $ambang2024Aktif = (int) ($ambangAmanAktif['ambang_aman'] ?? ($passingGradeAktif['skor_min_kumulatif'] ?? 311));
    $pgMinAktif = (int) ($ambangAmanAktif['passing_grade_dasar'] ?? ($passingGradeAktif['skor_min_kumulatif'] ?? 311));
    $skorMaksAktif = (int) ($ambangAmanAktif['skor_maks'] ?? ($passingGradeAktif['skor_maks'] ?? 550));
    $targetSkd2027 = $formasiPilihan
        ? (int) ($ambangAmanAktif['proyeksi_2027']['skor_target'] ?? min($skorMaksAktif, $ambang2024Aktif + 12))
        : min($skorMaksAktif, 405);
    $riwayat2024Aktif = $detailFormasiAktif['riwayat_2024'] ?? ($ambangAmanAktif['riwayat_2024'] ?? null);
    $bkn2026Aktif = $detailFormasiAktif['statistik_bkn_2026'] ?? ($ambangAmanAktif['statistik_bkn_2026'] ?? null);
    $proyeksi2027Aktif = $detailFormasiAktif['proyeksi_2027'] ?? ($ambangAmanAktif['proyeksi_2027'] ?? null);
    $thpBpsAktif = $detailFormasiAktif['simulasi_thp_bps'] ?? null;
    $kisiSkbAktif = $detailFormasiAktif['kisi_skb'] ?? null;
    $subtesPgList = collect($passingGradeAktif['subtes'] ?? [])->values()->all();
@endphp

<div x-data="halamanFormasi3d({
    jalurTerkunci: @js($jalurAktif->slug),
    jalurLabel: @js($jalurAktif->label),
    formasiTerpilihId: {{ $formasiPilihan?->id ?? 'null' }},
    instansiAwal: @js($formasiPilihan?->nama_instansi ?? ''),
    jenjangAwal: @js($user->jenjang_pendidikan ?? ''),
    jurusanAwal: @js($user->jurusan ?? ''),
    provinsiAwal: @js($user->provinsi_domisili ?? ''),
    skorAwal: {{ $skorTerbaik }},
    skorTerbaikAsli: {{ $skorTerbaikAsli ?? 0 }},
    skorAsliTersedia: @js((bool) ($skorAsliTersedia ?? false)),
    ambangAman2024: {{ $ambang2024Aktif }},
    targetSkd2027: {{ $targetSkd2027 }},
    passingGradeMin2024: {{ $pgMinAktif }},
    skorMaks: {{ $skorMaksAktif }},
    kuotaFormasi: {{ $kuotaAktif }},
    rasioEstimasi2024: {{ $rasioEstAktif }},
    estimasiPelamar2024: {{ $estimasiPelamar2024 }},
    levelKeketatan2024: @js($ambangAmanAktif['level_keketatan'] ?? 'Standar'),
    subtesPg: @js($subtesPgList),
    apiMetaUrl: '{{ route('api.v1.formasi.meta') }}',
    apiFormasiUrl: '{{ route('api.v1.formasi.index') }}',
    apiSimulasiUrl: '{{ route('api.v1.formasi.simulasi') }}',
    apiSebaranUrl: '{{ route('api.v1.formasi.sebaran') }}',
    apiProvinsiDetailUrl: '{{ route('api.v1.formasi.provinsi-detail') }}',
    apiBandingkanUrl: '{{ route('api.v1.formasi.bandingkan') }}',
    apiDetailBaseUrl: '{{ url('/api/v1/formasi') }}',
    sebaranAwal: @js($sebaranAwal ?? ['provinsi' => [], 'total_peserta_jalur' => 0, 'total_pesaing_formasi' => 0, 'total_pesaing_instansi' => 0]),
    csrfToken: '{{ csrf_token() }}'
})" class="space-y-6">

    {{-- HERO TERPADU: Tanpa ikon, salam tegak bersambung 1 baris, nama di bawahnya, 4 KPI Card (ke-4 = tombol Detail Formasi) --}}
    <section class="relative overflow-hidden rounded-[26px] border border-[#0B1F42]/20 bg-gradient-to-br from-[#081733] via-[#0E2759] to-[#133A85] text-white shadow-[0_22px_52px_-26px_rgba(8,23,51,0.55)]">
        <div class="flex h-[4px] w-full" aria-hidden="true">
            <span class="w-[56%] bg-[#1D4ED8]"></span>
            <span class="w-[26%] bg-[#38BDF8]"></span>
            <span class="w-[18%] bg-[#D97706]"></span>
        </div>

        <div class="relative px-6 py-7 sm:px-8 sm:py-8">
            <div class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-sky-400/15 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 right-1/3 h-40 w-40 rounded-full bg-amber-400/10 blur-2xl" aria-hidden="true"></div>

            <div class="relative flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
                <div class="min-w-0">
                    <div class="font-script whitespace-nowrap text-xl font-semibold leading-none text-amber-200">
                        {{ $salamWaktu ?? 'Selamat Malam' }},
                    </div>
                    <h2 class="-mt-1.5 font-nunito text-3xl font-extrabold leading-none tracking-tight text-white">
                        {{ $namaPanggilan ?? $user->name }}
                    </h2>
                </div>

                <div class="relative flex shrink-0 flex-wrap items-center gap-2.5 text-xs sm:text-sm">
                    <button type="button" @click="bukaModalGantiFormasi()"
                        class="inline-flex h-11 items-center justify-center rounded-xl bg-[#D97706] px-5 font-semibold text-white shadow-sm transition hover:bg-[#B45309]">
                        {{ $formasiPilihan ? 'Ganti Formasi' : 'Pilih Formasi' }}
                    </button>
                    <a href="{{ route('akun.keamanan') }}"
                        class="inline-flex h-11 items-center justify-center rounded-xl border border-white/25 bg-white/12 px-4 font-semibold text-white transition hover:bg-white/20">
                        Profil Jurusan
                    </a>
                </div>
            </div>

            @php
                $persainganHero = $detailFormasiAktif['statistik_persaingan'] ?? ['total_pemilih' => 0, 'total_pemilih_instansi' => 0];
                $ringkasPgSubtes = collect($passingGradeAktif['subtes'] ?? [])
                    ->map(fn (array $s): string => ($s['kode'] ?? '').' '.($s['pg'] ?? 0))
                    ->implode(' · ');
                $selisihHero = ($formasiPilihan && $ambangAmanAktif && ($skorAsliTersedia ?? false))
                    ? round(((float) ($skorTerbaikAsli ?? 0)) - ((float) $ambangAmanAktif['ambang_aman']), 1)
                    : null;
                $targetHero = max(1, (int) ($ambangAmanAktif['ambang_aman'] ?? 1));
                $persenHero = ($skorAsliTersedia ?? false) ? min(100, (int) round((((float) ($skorTerbaikAsli ?? 0)) / $targetHero) * 100)) : 0;
            @endphp

            <div class="relative mt-6 grid grid-cols-2 gap-3 border-t border-white/15 pt-5 lg:grid-cols-4">
                {{-- KPI 1: Pilihan Formasi & Penempatan --}}
                <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3.5">
                    <div class="text-[12px] font-semibold text-sky-200">Formasi</div>
                    @if ($formasiPilihan)
                        <div class="mt-1.5 line-clamp-1 font-display text-sm font-bold text-white">{{ $formasiPilihan->nama_jabatan }}</div>
                        <div class="line-clamp-1 text-[11px] font-semibold text-sky-100/90">{{ $formasiPilihan->nama_instansi }}</div>
                        <div class="line-clamp-1 text-[11px] font-semibold text-amber-200">{{ $formasiPilihan->provinsi ?? 'Pusat / Nasional' }}</div>
                    @else
                        <div class="mt-1.5 font-display text-lg font-bold text-white">Belum dipilih</div>
                        <div class="mt-0.5 text-[11px] text-sky-100/80">Klik Ganti/Pilih Formasi di atas</div>
                    @endif
                </div>

                {{-- KPI 2: Rasio Perbandingan (2024) --}}
                <div class="rounded-2xl border border-amber-300/35 bg-amber-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-semibold text-amber-200">Rasio Perbandingan (2024)</div>
                    @if ($formasiPilihan && $ambangAmanAktif)
                        <div class="mt-1 font-display text-2xl font-bold tabular text-white">~1 : {{ $ambangAmanAktif['rasio_estimasi'] }}</div>
                        <div class="mt-0.5 text-[11px] text-amber-100/90">
                            {{ $ambangAmanAktif['level_keketatan'] }} · Kuota {{ number_format((int) $formasiPilihan->kuota, 0, ',', '.') }} ({{ number_format((int) $formasiPilihan->kuota * 3, 0, ',', '.') }} SKB)
                        </div>
                    @else
                        <div class="mt-1 font-display text-2xl font-bold text-white">—</div>
                        <div class="mt-0.5 text-[11px] text-amber-100/80">Muncul setelah target dipilih</div>
                    @endif
                </div>

                {{-- KPI 3: Passing Grade SKD (2024) --}}
                <div class="rounded-2xl border border-emerald-300/35 bg-emerald-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-semibold text-emerald-200">Passing Grade SKD (2024)</div>
                    @if ($formasiPilihan && $ambangAmanAktif)
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span class="font-display text-2xl font-bold tabular text-white">{{ $ambangAmanAktif['ambang_aman'] }}</span>
                            <span class="text-[11px] font-medium text-emerald-100/85">/ {{ $ambangAmanAktif['skor_maks'] }} aman</span>
                        </div>
                    @else
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span class="font-display text-2xl font-bold tabular text-white">{{ $passingGradeAktif['skor_min_kumulatif'] ?? 311 }}</span>
                            <span class="text-[11px] font-medium text-emerald-100/85">/ {{ $passingGradeAktif['skor_maks'] ?? 550 }} min.</span>
                        </div>
                    @endif
                    <div class="mt-0.5 text-[11px] text-emerald-100">
                        {{ $ringkasPgSubtes !== '' ? $ringkasPgSubtes : 'Acuan resmi BKN 2024' }}
                    </div>
                </div>

                {{-- KPI 4: Tombol Langsung Lihat Detail Formasi (1 Modal Tanpa Tab) --}}
                @if ($formasiPilihan)
                    <button type="button" @click="bukaDetail({{ $formasiPilihan->id }})"
                        class="group flex flex-col justify-between rounded-2xl border border-amber-300/60 bg-gradient-to-br from-[#D97706] to-[#B45309] p-4 text-left shadow-md transition hover:-translate-y-0.5 hover:from-[#EA8A16] hover:to-[#C2600A]">
                        <div class="text-[11px] font-semibold text-amber-100">
                            {{ $persainganHero['total_pemilih'] }} pesaing aktif live
                        </div>
                        <div class="mt-1.5 font-display text-lg font-bold text-white">
                            Lihat Detail Formasi →
                        </div>
                        <div class="mt-0.5 text-[11px] text-amber-50/90">
                            Syarat, jobdesc, sebaran &amp; SKB
                        </div>
                    </button>
                @else
                    <button type="button" @click="bukaModalGantiFormasi()"
                        class="group flex flex-col justify-between rounded-2xl border border-amber-300/60 bg-gradient-to-br from-[#D97706] to-[#B45309] p-4 text-left shadow-md transition hover:-translate-y-0.5 hover:from-[#EA8A16] hover:to-[#C2600A]">
                        <div class="text-[11px] font-semibold text-amber-100">Belum ada target</div>
                        <div class="mt-1.5 font-display text-lg font-bold text-white">
                            Pilih Formasi Target →
                        </div>
                        <div class="mt-0.5 text-[11px] text-amber-50/90">
                            Kunci 1 formasi untuk buka detail
                        </div>
                    </button>
                @endif
            </div>

            @if ($formasiPilihan && $ambangAmanAktif && ($skorAsliTersedia ?? false))
                <div class="relative mt-4 rounded-xl border border-white/15 bg-white/[0.07] px-4 py-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-semibold text-sky-100">Kesiapan Skor Terbaikmu vs Ambang Aman 2024</span>
                        <span class="font-display font-bold tabular text-amber-200">
                            {{ rtrim(rtrim(number_format((float) ($skorTerbaikAsli ?? 0), 1, '.', ''), '0'), '.') }} / {{ $targetHero }} ({{ $persenHero }}%)
                        </span>
                    </div>
                    <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-white/15">
                        <div class="h-full rounded-full {{ $selisihHero >= 0 ? 'bg-emerald-400' : 'bg-gradient-to-r from-[#38BDF8] to-[#F59E0B]' }}"
                            style="width: {{ max(4, $persenHero) }}%"></div>
                    </div>
                </div>
            @endif
        </div>
    </section>

    {{-- SECTION 2: TARGET NILAI (Kiri: Target Nilai 2027 · Kanan: Data Acuan 2024) --}}
    <section class="overflow-hidden rounded-[26px] border border-[#0B1F42]/20 bg-[#FCFBF8] shadow-[0_20px_50px_-28px_rgba(8,23,51,0.45)]">
        <div class="flex h-[4px] w-full" aria-hidden="true">
            <span class="w-[56%] bg-[#1D4ED8]"></span>
            <span class="w-[26%] bg-[#38BDF8]"></span>
            <span class="w-[18%] bg-[#D97706]"></span>
        </div>

        {{-- Header Navy Gaya Hero --}}
        <div class="bg-gradient-to-r from-[#081733] via-[#0E2759] to-[#133A85] px-6 py-5 text-white sm:px-8">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <h3 class="font-display text-xl font-bold tracking-tight text-white sm:text-2xl">
                        Rasio Perbandingan Formasi Anda
                    </h3>
                    <p class="mt-1 text-xs text-sky-100/85">
                        @if ($formasiPilihan)
                            Pemetaan skor 2027 vs acuan 2024 — {{ $formasiPilihan->nama_instansi }} · {{ $formasiPilihan->nama_jabatan }}
                        @else
                            Pemetaan skor 2027 berdasarkan acuan passing grade &amp; persaingan 2024
                        @endif
                    </p>
                </div>

                <div class="grid grid-cols-3 gap-2.5 text-xs sm:gap-3">
                    <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-3.5 py-2.5">
                        <div class="text-[10px] font-semibold text-sky-200">Target SKD 2027</div>
                        <div class="mt-0.5 font-display text-xl font-bold tabular text-amber-300" x-text="fmt(kalkSkd) + '/' + skorMaks"></div>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-3.5 py-2.5">
                        <div class="text-[10px] font-semibold text-sky-200">Acuan Aman 2024</div>
                        <div class="mt-0.5 font-display text-xl font-bold tabular text-white" x-text="fmt(ambangAman2024) + '/' + skorMaks"></div>
                    </div>
                    <div class="rounded-2xl border px-3.5 py-2.5"
                        :class="statusTargetSkd().kelasBox">
                        <div class="text-[10px] font-semibold" :class="statusTargetSkd().kelasLabel" x-text="statusTargetSkd().judul"></div>
                        <div class="mt-0.5 font-display text-xl font-bold tabular text-white" x-text="statusTargetSkd().angka"></div>
                    </div>
                </div>
            </div>
        </div>

        {{-- Body Broken White 2 Box Sejajar (Kiri: Target 2027 · Kanan: Data Acuan 2024) --}}
        <div class="grid gap-5 p-6 lg:grid-cols-2 sm:p-7">
            {{-- BOX KIRI: TARGET NILAI 2027 (Interaktif) --}}
            <div class="flex flex-col justify-between rounded-2xl border border-[#C9D8EE] bg-[#F2F6FC] p-5">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <h4 class="font-display text-lg font-bold text-[#0B1F42]">Target Nilai 2027</h4>
                            <p class="mt-0.5 text-xs text-slate-600">Simulasi skor SKD &amp; SKB yang wajib kamu kejar</p>
                        </div>
                        <span class="shrink-0 rounded-full px-2.5 py-1 text-[10.5px] font-bold"
                            :class="statusTargetSkd().badge"
                            x-text="statusTargetSkd().pill"></span>
                    </div>

                    {{-- Highlight Target Skor, Rasio & Peringkat --}}
                    <div class="grid grid-cols-3 gap-2.5 text-xs">
                        <div class="rounded-xl border border-[#D4E0F2] bg-[#FCFBF8] p-3">
                            <div class="text-[10px] font-semibold text-slate-500">Wajib SKD</div>
                            <div class="mt-1 font-display text-xl font-bold tabular text-[#1D4ED8]" x-text="targetSkd2027"></div>
                            <div class="mt-0.5 text-[10px] font-medium text-emerald-700" x-text="'+' + Math.max(0, targetSkd2027 - ambangAman2024) + ' di atas 2024'"></div>
                        </div>
                        <div class="rounded-xl border border-[#D4E0F2] bg-[#FCFBF8] p-3">
                            <div class="text-[10px] font-semibold text-slate-500">Target Peringkat</div>
                            @if ($formasiPilihan)
                                <div class="mt-1 font-display text-xl font-bold tabular text-[#0B1F42]">Top {{ number_format($kuotaAktif, 0, ',', '.') }}</div>
                                <div class="mt-0.5 text-[10px] text-slate-500">SKB: Top {{ number_format($kuotaAktif * 3, 0, ',', '.') }}</div>
                            @else
                                <div class="mt-1 font-display text-xl font-bold text-[#0B1F42]">Top 1%</div>
                                <div class="mt-0.5 text-[10px] text-slate-500">Pilih formasi dulu</div>
                            @endif
                        </div>
                        <div class="rounded-xl border border-[#D4E0F2] bg-[#FCFBF8] p-3">
                            <div class="text-[10px] font-semibold text-slate-500">Rasio Target</div>
                            @if ($formasiPilihan && $rasioEstAktif > 0)
                                <div class="mt-1 font-display text-xl font-bold tabular text-[#B45309]">1 : {{ max(2, (int) ceil($rasioEstAktif * 0.3)) }}</div>
                                <div class="mt-0.5 text-[10px] text-slate-500">Tembus 3× kuota</div>
                            @else
                                <div class="mt-1 font-display text-xl font-bold text-[#B45309]">—</div>
                                <div class="mt-0.5 text-[10px] text-slate-500">Acuan adaptif</div>
                            @endif
                        </div>
                    </div>

                    {{-- Rekomendasi Target Subtes (Otomatis Menyesuaikan Slider SKD) --}}
                    <div class="rounded-xl border border-[#D4E0F2] bg-[#FCFBF8] p-3.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-[#0B1F42]">Distribusi Target Subtes (untuk skor <strong class="tabular text-[#1D4ED8]" x-text="kalkSkd"></strong>)</span>
                            <button type="button" @click="kalkSkd = targetSkd2027"
                                class="text-[10.5px] font-semibold text-[#1D4ED8] hover:underline">Pakai Rekomendasi</button>
                        </div>
                        <div class="mt-3 grid grid-cols-3 gap-2.5">
                            <template x-for="sub in rekomendasiSubtes(kalkSkd)" :key="sub.kode">
                                <div class="rounded-lg border border-[#E6E1D6] bg-[#F4F2EC]/70 p-2.5">
                                    <div class="flex items-center justify-between text-[10px] font-semibold text-slate-500">
                                        <span x-text="sub.kode"></span>
                                        <span class="tabular" x-text="'PG ' + sub.pg"></span>
                                    </div>
                                    <div class="mt-1 flex items-baseline gap-1">
                                        <span class="font-display text-lg font-bold tabular text-[#0B1F42]" x-text="sub.target"></span>
                                        <span class="text-[10px] text-slate-500" x-text="'/' + sub.maks"></span>
                                    </div>
                                    <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-[#DED8CA]">
                                        <div class="h-full rounded-full"
                                            :class="sub.target >= sub.pg ? 'bg-[#1D4ED8]' : 'bg-rose-500'"
                                            :style="`width: ${Math.min(100, Math.round((sub.target / Math.max(1, sub.maks)) * 100))}%`"></div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Kontrol Interaktif SKD + SKB (Integrasi 40:60) --}}
                    <div class="space-y-3 rounded-xl border border-[#D4E0F2] bg-[#FCFBF8] p-3.5 text-xs">
                        <div class="grid gap-3 sm:grid-cols-2">
                            <div>
                                <div class="flex items-center justify-between">
                                    <label class="font-semibold text-[#0B1F42]">Simulasi SKD Kamu (40%)</label>
                                    <span class="font-display font-bold tabular text-[#1D4ED8]" x-text="kalkSkd + '/' + skorMaks"></span>
                                </div>
                                <input x-model.number="kalkSkd" type="range" :min="0" :max="skorMaks" step="1"
                                    class="mt-2 h-1.5 w-full accent-[#1D4ED8]">
                            </div>
                            <div>
                                <div class="flex items-center justify-between">
                                    <label class="font-semibold text-[#0B1F42]">Target SKB Kamu (60%)</label>
                                    <span class="font-display font-bold tabular text-[#B45309]" x-text="kalkSkb + '/500'"></span>
                                </div>
                                <input x-model.number="kalkSkb" type="range" min="0" max="500" step="1"
                                    class="mt-2 h-1.5 w-full accent-[#D97706]">
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-[#E6E1D6] pt-2.5">
                            <div>
                                <div class="text-[10.5px] font-medium text-slate-500">Proyeksi Nilai Akhir Integrasi</div>
                                <div class="font-display text-lg font-bold tabular text-[#0B1F42]">
                                    <span x-text="nilaiAkhirKamu().toFixed(2)"></span>
                                    <span class="text-xs font-medium text-slate-500">/ 100</span>
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="text-[10.5px] font-medium text-slate-500">Vs Pesaing (<span class="tabular" x-text="kalkSkdLawan"></span> / <span class="tabular" x-text="kalkSkbLawan"></span>)</div>
                                <div class="text-xs font-bold"
                                    :class="nilaiAkhirKamu() >= nilaiAkhirLawan() ? 'text-emerald-700' : 'text-[#B45309]'"
                                    x-text="nilaiAkhirKamu() >= nilaiAkhirLawan() ? 'Unggul +' + (nilaiAkhirKamu() - nilaiAkhirLawan()).toFixed(2) + ' poin' : 'SKB min. ' + skbMinimalMenyalip() + '/500'"></div>
                            </div>
                        </div>

                        <div class="h-2.5 w-full overflow-hidden rounded-full bg-[#E2DDD1]">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#0B1F42] via-[#1D4ED8] to-[#D97706] transition-all duration-200"
                                :style="`width: ${Math.max(3, Math.min(100, nilaiAkhirKamu()))}%`"></div>
                        </div>
                    </div>
                </div>

                {{-- Toggle Simulasi Pindah Formasi Ringkas --}}
                <div class="mt-4 border-t border-[#D4E0F2] pt-3.5 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="font-medium text-slate-600">Mau uji posisi skor <strong class="tabular text-[#0B1F42]" x-text="kalkSkd"></strong> di instansi lain?</span>
                        <button type="button" @click="tampilSimulasiRingkas = !tampilSimulasiRingkas; if (tampilSimulasiRingkas) { skorSimulasi = kalkSkd; if (hasilSimulasi.length === 0) jalankanSimulasi(); }"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-[#0B1F42] px-3.5 py-2 font-semibold text-white transition hover:bg-[#1D4ED8]">
                            <span x-text="tampilSimulasiRingkas ? 'Tutup Uji Pindah' : 'Uji Pindah Formasi'"></span>
                        </button>
                    </div>
                    <div x-show="tampilSimulasiRingkas" x-cloak x-transition class="mt-3 rounded-xl border border-[#D4E0F2] bg-[#FCFBF8] p-3">
                        <div class="flex flex-wrap gap-2">
                            <input x-model.number="skorSimulasi" type="number" min="0" max="1000" placeholder="Skor SKD"
                                class="w-24 rounded-lg border border-[#D8D1C2] bg-[#F4F2EC] px-2.5 py-1.5 text-xs font-bold tabular text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none">
                            <input x-model="qSimulasi" type="text" placeholder="Filter instansi/jabatan..."
                                class="min-w-0 flex-1 rounded-lg border border-[#D8D1C2] bg-[#F4F2EC] px-2.5 py-1.5 text-xs focus:border-[#1D4ED8] focus:outline-none">
                            <button type="button" @click="jalankanSimulasi()"
                                class="rounded-lg bg-[#D97706] px-3 py-1.5 text-xs font-semibold text-white hover:bg-[#B45309]">Cek</button>
                        </div>
                        <div class="mt-2.5 max-h-40 space-y-1.5 overflow-y-auto pr-1">
                            <template x-for="s in hasilSimulasi" :key="s.id">
                                <div class="flex items-center justify-between gap-2 rounded-lg border border-[#E6E1D6] bg-[#F8F7F4] px-2.5 py-1.5">
                                    <div class="min-w-0">
                                        <div class="truncate font-semibold text-[#0B1F42]" x-text="s.instansi"></div>
                                        <div class="truncate text-[10px] text-slate-500" x-text="s.jabatan + ' · ' + s.provinsi"></div>
                                    </div>
                                    <span class="shrink-0 rounded px-1.5 py-0.5 text-[10px] font-bold"
                                        :class="String(s.zona || '').includes('Aman') ? 'bg-emerald-100 text-emerald-800' : (String(s.zona || '').includes('SKB') ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-700')"
                                        x-text="'#' + s.peringkat_simulasi + ' · ' + s.zona"></span>
                                </div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            {{-- BOX KANAN: DATA ACUAN 2024 --}}
            <div class="flex flex-col justify-between rounded-2xl border border-[#E6E1D6] bg-[#F8F6F1] p-5">
                @if ($formasiPilihan && $ambangAmanAktif)
                    <div class="space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h4 class="font-display text-lg font-bold text-[#0B1F42]">Data Acuan 2024</h4>
                                <p class="mt-0.5 text-xs text-slate-600">Statistik passing grade, pelamar &amp; catatan penting seleksi lalu</p>
                            </div>
                            <span class="shrink-0 rounded-full border border-amber-300 bg-amber-100/80 px-2.5 py-1 text-[10.5px] font-bold text-[#8B5E15]">
                                {{ $ambangAmanAktif['level_keketatan'] }}
                            </span>
                        </div>

                        {{-- 3 Metrik Utama 2024 --}}
                        <div class="grid grid-cols-3 gap-2.5 text-xs">
                            <div class="rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-3">
                                <div class="text-[10px] font-semibold text-slate-500">Passing Grade</div>
                                <div class="mt-1 font-display text-xl font-bold tabular text-[#0B1F42]">{{ $pgMinAktif }}</div>
                                <div class="mt-0.5 text-[10px] text-slate-500">Aman: {{ $ambang2024Aktif }}</div>
                            </div>
                            <div class="rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-3">
                                <div class="text-[10px] font-semibold text-slate-500">Pesaing 2024</div>
                                <div class="mt-1 font-display text-xl font-bold tabular text-[#B45309]">±{{ number_format($estimasiPelamar2024, 0, ',', '.') }}</div>
                                <div class="mt-0.5 text-[10px] text-slate-500">Untuk {{ number_format($kuotaAktif, 0, ',', '.') }} kursi</div>
                            </div>
                            <div class="rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-3">
                                <div class="text-[10px] font-semibold text-slate-500">Rasio 2024</div>
                                <div class="mt-1 font-display text-xl font-bold tabular text-[#0B1F42]">~1 : {{ $rasioEstAktif }}</div>
                                <div class="mt-0.5 text-[10px] text-slate-500">SKB: {{ number_format($kuotaAktif * 3, 0, ',', '.') }} org</div>
                            </div>
                        </div>

                        {{-- Passing Grade Resmi per Subtes 2024 --}}
                        <div class="rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-3.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[#0B1F42]">Passing Grade per Subtes (Resmi BKN 2024)</span>
                                <span class="text-[10.5px] font-medium text-slate-500">{{ $passingGradeAktif['total_soal'] ?? 110 }} soal · {{ $passingGradeAktif['durasi_menit'] ?? 100 }} mnt</span>
                            </div>
                            <div class="mt-3 space-y-2.5">
                                @foreach ($subtesPgList as $sub)
                                    @php
                                        $pgSub = (int) ($sub['pg'] ?? 0);
                                        $maksSub = max(1, (int) ($sub['maks'] ?? 100));
                                        $persenPgSub = min(100, (int) round(($pgSub / $maksSub) * 100));
                                    @endphp
                                    <div>
                                        <div class="flex items-center justify-between text-[11px]">
                                            <span class="font-semibold text-[#0B1F42]">
                                                {{ $sub['kode'] ?? '-' }}
                                                <span class="font-normal text-slate-500">— {{ $sub['nama'] ?? '' }} ({{ $sub['soal'] ?? 0 }} soal)</span>
                                            </span>
                                            <span class="font-bold tabular text-[#0B1F42]">{{ $pgSub }} <span class="font-normal text-slate-400">/ {{ $maksSub }} ({{ $persenPgSub }}%)</span></span>
                                        </div>
                                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-[#E6E1D6]">
                                            <div class="h-full rounded-full bg-gradient-to-r from-[#0B1F42] to-[#1D4ED8]" style="width: {{ $persenPgSub }}%"></div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Informasi Penting Formasi & Red Flags --}}
                        <div class="space-y-2.5 rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-3.5 text-xs">
                            <div class="font-semibold text-[#0B1F42]">Informasi Penting Formasi</div>
                            <div class="flex flex-wrap gap-2 text-[11px]">
                                <span class="rounded-lg border px-2.5 py-1 font-semibold {{ ($ambangAmanAktif['is_eksklusif_jurusan'] ?? false) ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-[#D8D1C2] bg-[#F4F2EC] text-[#0B1F42]' }}">
                                    {{ ($ambangAmanAktif['is_eksklusif_jurusan'] ?? false) ? 'Eksklusif' : 'Terbuka' }} · {{ (int) ($ambangAmanAktif['jumlah_jurusan'] ?? 0) > 0 ? $ambangAmanAktif['jumlah_jurusan'].' jurusan' : 'Cek pengumuman' }}
                                </span>
                                <span class="rounded-lg border border-[#D8D1C2] bg-[#F4F2EC] px-2.5 py-1 font-semibold text-[#0B1F42]">
                                    Aturan SKB: 3× kuota ({{ number_format($kuotaAktif * 3, 0, ',', '.') }} peserta)
                                </span>
                                <span class="rounded-lg border border-[#D8D1C2] bg-[#F4F2EC] px-2.5 py-1 font-semibold text-[#0B1F42]">
                                    Lokasi: {{ $formasiPilihan->provinsi ?? 'Pusat / Nasional' }}
                                </span>
                                @if (! empty($kisiSkbAktif['format_skb_label']))
                                    <span class="rounded-lg border px-2.5 py-1 font-semibold {{ ($kisiSkbAktif['skb_menggugurkan'] ?? false) ? 'border-rose-200 bg-rose-50 text-rose-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800' }}">
                                        SKB: {{ $kisiSkbAktif['format_skb_label'] }}
                                    </span>
                                @endif
                            </div>

                            {{-- Ringkasan P/L 2024 Asli & Perbandingan Kuota 2024 -> 2026 --}}
                            @if ($riwayat2024Aktif || $bkn2026Aktif || $thpBpsAktif)
                                <div class="grid gap-2 pt-1 sm:grid-cols-2">
                                    @if ($riwayat2024Aktif)
                                        <div class="rounded-lg border border-[#C9D8EE] bg-[#EEF3FB]/70 p-2.5 text-[11px]">
                                            <div class="font-bold text-[#1D4ED8]">Rentang P/L 2024 ({{ $riwayat2024Aktif['jabatan_acuan'] ?? 'Acuan' }})</div>
                                            <div class="mt-0.5 tabular text-[#0B1F42]">
                                                Terendah <strong>{{ $riwayat2024Aktif['pl_terendah'] }}</strong> ·
                                                Median <strong>{{ $riwayat2024Aktif['pl_median'] }}</strong> ·
                                                Tertinggi <strong>{{ $riwayat2024Aktif['pl_tertinggi'] }}</strong>
                                            </div>
                                        </div>
                                    @endif
                                    @if ($bkn2026Aktif && (($bkn2026Aktif['kuota_2024'] ?? 0) > 0 || ($bkn2026Aktif['kuota_2026'] ?? 0) > 0))
                                        <div class="rounded-lg border border-[#E6D5B3] bg-[#FEF9EC] p-2.5 text-[11px]">
                                            <div class="font-bold text-[#8B5E15]">Kuota Instansi 2024 → 2026</div>
                                            <div class="mt-0.5 tabular text-[#0B1F42]">
                                                {{ ($bkn2026Aktif['kuota_2024'] ?? 0) > 0 ? number_format((int) $bkn2026Aktif['kuota_2024'], 0, ',', '.') : '—' }}
                                                → <strong>{{ number_format((int) ($bkn2026Aktif['kuota_2026'] ?? 0), 0, ',', '.') }}</strong> kursi
                                                @if (($bkn2026Aktif['rasio_2026'] ?? null) !== null)
                                                    <span class="text-[#8B5E15]">· BKN ~{{ round((float) $bkn2026Aktif['rasio_2026']) }}:1</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endif
                                </div>
                                @if ($thpBpsAktif)
                                    <div class="rounded-lg border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-[11px] text-emerald-900">
                                        <span class="font-bold">THP CPNS (80% Gol. {{ $thpBpsAktif['golongan'] }}):</span>
                                        <strong class="tabular">Rp{{ number_format((int) $thpBpsAktif['thp_cpns'], 0, ',', '.') }}/bln</strong>
                                        vs Biaya Hidup Lajang {{ $thpBpsAktif['bps_provinsi'] }}
                                        <strong class="tabular">Rp{{ number_format((int) $thpBpsAktif['biaya_lajang_kota'], 0, ',', '.') }}</strong>
                                        (BPS 2025: Rp{{ number_format((int) $thpBpsAktif['bps_2025'], 0, ',', '.') }}/kapita) —
                                        <strong>{{ $thpBpsAktif['status_kenyamanan'] }}</strong>
                                    </div>
                                @endif
                            @endif

                            @if (! empty($proyeksi2027Aktif['penjelasan']))
                                <p class="rounded-lg border border-[#D8D1C2] bg-[#F4F2EC]/80 px-2.5 py-2 text-[11px] text-[#0B1F42]">
                                    <strong class="text-[#1D4ED8]">Catatan 2027:</strong> {{ $proyeksi2027Aktif['penjelasan'] }}
                                </p>
                            @endif

                            @if (! empty($ambangAmanAktif['alasan']))
                                <ul class="space-y-1 pt-1 text-[11px] text-slate-600">
                                    @foreach (array_slice($ambangAmanAktif['alasan'], 0, 3) as $alasan)
                                        <li class="flex items-start gap-2">
                                            <span class="mt-1.5 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1D4ED8]"></span>
                                            <span>{{ $alasan }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif

                            @if (! empty($ambangAmanAktif['red_flags']))
                                <div class="space-y-1.5 border-t border-[#EDE8DC] pt-2.5">
                                    @foreach (array_slice($ambangAmanAktif['red_flags'], 0, 2) as $rf)
                                        <div class="rounded-lg border px-2.5 py-2 text-[11px] {{ ($rf['tingkat'] ?? 'sedang') === 'tinggi' ? 'border-rose-200 bg-rose-50/80 text-rose-900' : 'border-amber-200 bg-amber-50/80 text-amber-900' }}">
                                            <div class="font-bold">{{ $rf['judul'] ?? 'Catatan' }}</div>
                                            <div class="mt-0.5 opacity-90">{{ $rf['keterangan'] ?? '' }}</div>
                                        </div>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    </div>

                    <p class="mt-4 border-t border-[#E6E1D6] pt-3 text-[11px] text-slate-500">
                        Sumber: <strong class="text-[#0B1F42]">{{ $ambangAmanAktif['sumber_acuan'] }}</strong> · {{ $passingGradeAktif['regulasi'] ?? 'KepmenPANRB 321/2024' }}
                    </p>
                @else
                    <div class="flex h-full flex-col items-center justify-center rounded-xl border border-dashed border-[#D8D1C2] bg-[#FCFBF8] px-6 py-12 text-center">
                        <h4 class="font-display text-lg font-bold text-[#0B1F42]">Data Acuan 2024 Belum Aktif</h4>
                        <p class="mt-1.5 max-w-sm text-xs text-slate-600">
                            Pilih 1 formasi target untuk melihat passing grade resmi, estimasi pelamar 2024, rasio keketatan, dan catatan penting formasi tersebut.
                        </p>
                        <button type="button" @click="bukaModalGantiFormasi()"
                            class="mt-5 inline-flex items-center justify-center rounded-xl bg-[#D97706] px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-[#B45309]">
                            Pilih Formasi Target
                        </button>
                    </div>
                @endif
            </div>
        </div>
    </section>

    {{-- Bar Mengambang Komparator 3 Formasi --}}
    <div x-show="daftarBandingkan.length > 0" x-cloak
        class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#1D4ED8]/30 bg-[#E8EFFA] px-5 py-3 text-xs text-[#0B1F42]">
        <div class="flex flex-wrap items-center gap-2">
            <span class="font-bold">Komparator (<span x-text="daftarBandingkan.length"></span>/3):</span>
            <template x-for="id in daftarBandingkan" :key="id">
                <span class="inline-flex items-center gap-1 rounded-full bg-[#FCFBF8] px-2.5 py-1 font-semibold ring-1 ring-[#C9D8EE]">
                    <span>#<span x-text="id"></span></span>
                    <button type="button" @click="toggleBandingkan(id)" class="text-rose-600 hover:text-rose-800" aria-label="Hapus dari perbandingan">×</button>
                </span>
            </template>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" @click="daftarBandingkan = []" class="rounded-lg px-2.5 py-1.5 font-semibold text-slate-600 hover:text-[#0B1F42]">Bersihkan</button>
            <button type="button" @click="bukaKomparator()" class="inline-flex items-center gap-1.5 rounded-xl bg-[#0B1F42] px-4 py-2 font-semibold text-white hover:bg-[#1D4ED8]">
                <i data-lucide="scale" class="h-3.5 w-3.5 text-amber-300"></i>
                <span>Adu Side-by-Side</span>
            </button>
        </div>
    </div>

    {{-- MODAL GANTI / PILIH FORMASI (Lazy On-Demand saat tombol di Hero diklik) --}}
    <div x-show="modalGantiFormasi" x-cloak x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-3 backdrop-blur-xs sm:p-5"
        @click.self="modalGantiFormasi = false">
        <div x-show="modalGantiFormasi" x-transition
            class="flex max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-[26px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-2xl">
            <div class="flex shrink-0 items-center justify-between gap-4 bg-gradient-to-r from-[#081733] via-[#0B1F42] to-[#173B7A] px-6 py-5 text-white">
                <div>
                    <h3 class="font-display text-xl font-bold tracking-tight">Pilih &amp; Ganti Formasi Target</h3>
                    <p class="mt-0.5 text-xs text-sky-100">Geser instansi, saring provinsi/jurusan, bandingkan hingga 3 formasi, lalu kunci targetmu.</p>
                </div>
                <button type="button" @click="modalGantiFormasi = false" class="rounded-xl bg-white/15 p-2 text-white hover:bg-white/25" aria-label="Tutup">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <div class="flex-1 space-y-4 overflow-y-auto p-5 sm:p-6">
                <div class="rounded-2xl border border-[#E6E1D6] bg-[#F4F2EC]/70 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h4 class="font-display text-sm font-bold text-[#0B1F42]">Slider Instansi ({{ $jalurAktif->label }})</h4>
                        <div class="flex items-center gap-2">
                            <div class="relative w-48 sm:w-60">
                                <input x-model="cariInstansi" type="text" placeholder="Cari instansi..."
                                    class="w-full rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] py-1.5 pl-3.5 pr-8 text-xs focus:border-[#1D4ED8] focus:outline-none">
                                <i data-lucide="search" class="pointer-events-none absolute right-2.5 top-2 h-3.5 w-3.5 text-slate-400"></i>
                            </div>
                            <button type="button" @click="geserSlider(-360)" class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#D8D1C2] bg-[#FCFBF8] text-[#0B1F42] hover:bg-[#ECE8DE]" aria-label="Geser kiri">
                                <i data-lucide="chevron-left" class="h-4 w-4"></i>
                            </button>
                            <button type="button" @click="geserSlider(360)" class="flex h-8 w-8 items-center justify-center rounded-lg border border-[#D8D1C2] bg-[#FCFBF8] text-[#0B1F42] hover:bg-[#ECE8DE]" aria-label="Geser kanan">
                                <i data-lucide="chevron-right" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </div>

                    <div x-show="memuatMeta" class="mt-3 rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] py-6 text-center text-xs text-slate-600">
                        Memuat daftar instansi...
                    </div>

                    <div x-show="!memuatMeta" x-ref="sliderInstansi"
                        class="mt-3 flex snap-x snap-mandatory gap-3 overflow-x-auto scroll-smooth pb-2">
                        <button type="button" @click="instansiAktif = ''; muatFormasi()"
                            class="flex w-[132px] shrink-0 snap-start flex-col items-center justify-center gap-1.5 rounded-2xl border p-3 text-center transition"
                            :class="instansiAktif === '' ? 'border-[#1D4ED8] bg-[#E8EFFA] ring-2 ring-[#1D4ED8]/20' : 'border-[#E6E1D6] bg-[#FCFBF8] hover:border-[#1D4ED8]/40'">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-[#0B1F42] text-amber-300">
                                <i data-lucide="layers" class="h-4 w-4"></i>
                            </span>
                            <span class="text-[11px] font-bold text-[#0B1F42]">Semua Instansi</span>
                        </button>
                        <template x-for="ins in instansiTerfilter" :key="ins.nama">
                            <button type="button" @click="instansiAktif = ins.nama; muatFormasi()"
                                class="flex w-[160px] shrink-0 snap-start flex-col items-center justify-between gap-2 rounded-2xl border p-3 text-center transition"
                                :class="instansiAktif === ins.nama ? 'border-[#1D4ED8] bg-[#E8EFFA] ring-2 ring-[#1D4ED8]/20' : 'border-[#E6E1D6] bg-[#FCFBF8] hover:border-[#1D4ED8]/40'">
                                <div class="flex h-10 w-10 items-center justify-center rounded-xl border border-[#EDE8DC] bg-[#F4F2EC] p-1">
                                    <img :src="ins.logo_url" :alt="ins.nama" loading="lazy" class="max-h-full max-w-full object-contain">
                                </div>
                                <div class="line-clamp-2 min-h-[2.2em] text-[11px] font-semibold leading-tight text-[#0B1F42]" x-text="ins.nama"></div>
                                <span class="rounded-md bg-[#F4F2EC] px-2 py-0.5 text-[10px] font-semibold tabular text-[#8B5E15]"
                                    x-text="fmt(ins.total_kuota) + ' kursi'"></span>
                            </button>
                        </template>
                    </div>

                    <div class="mt-4 grid gap-2.5 border-t border-[#E6E1D6] pt-4 sm:grid-cols-2 lg:grid-cols-6">
                        <input x-model="kataKunci" @input.debounce.300ms="muatFormasi()" type="text" placeholder="Cari jabatan / lokasi..."
                            class="rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2 text-xs focus:border-[#1D4ED8] focus:outline-none">
                        <select x-model="provinsiFilter" @change="muatFormasi()"
                            class="rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2 text-xs focus:border-[#1D4ED8] focus:outline-none">
                            <option value="">Semua Provinsi</option>
                            <template x-for="prov in daftarProvinsi" :key="prov">
                                <option :value="prov" x-text="prov"></option>
                            </template>
                        </select>
                        <select x-model="jenjangFilter" @change="muatFormasi()"
                            class="rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2 text-xs focus:border-[#1D4ED8] focus:outline-none">
                            <option value="">Semua Jenjang</option>
                            <option value="SLTA / SMA / SMK / MA">SLTA / SMA / SMK</option>
                            <option value="Diploma III (D-III)">D-III</option>
                            <option value="D-IV / S-1">D-IV / S-1</option>
                            <option value="Profesi">Profesi</option>
                            <option value="Magister (S-2)">S-2</option>
                        </select>
                        <input x-model="jurusanFilter" @input.debounce.350ms="muatFormasi()" type="text" placeholder="Jurusan ijazah..."
                            class="rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2 text-xs focus:border-[#1D4ED8] focus:outline-none">
                        <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 py-2 text-xs font-semibold transition"
                            :class="eksklusifJurusan ? 'border-emerald-500 bg-emerald-50 text-emerald-800' : 'border-[#D8D1C2] bg-[#FCFBF8] text-[#0B1F42]'">
                            <input type="checkbox" x-model="eksklusifJurusan" @change="muatFormasi()" class="h-3.5 w-3.5 rounded text-emerald-600">
                            <span>Eksklusif ≤2 Jurusan</span>
                        </label>
                        <button type="button" @click="resetFilter()"
                            class="rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2 text-xs font-semibold text-[#0B1F42] transition hover:bg-[#ECE8DE]">
                            Reset Filter
                        </button>
                    </div>
                </div>

                <div x-show="memuatFormasi" class="rounded-2xl border border-[#E6E1D6] bg-[#F4F2EC] py-10 text-center text-xs text-slate-600">
                    Menyaring formasi...
                </div>

                <div x-show="!memuatFormasi && hasilFormasi.length === 0" class="rounded-2xl border border-dashed border-[#D8D1C2] bg-[#F4F2EC]/50 p-10 text-center text-xs text-slate-600">
                    Tidak ada formasi yang cocok dengan filter saat ini. Coba longgarkan jurusan atau matikan filter eksklusif.
                </div>

                <div x-show="!memuatFormasi && hasilFormasi.length > 0" class="grid gap-3.5 md:grid-cols-2">
                    <template x-for="item in hasilFormasi" :key="item.id">
                        <article class="flex flex-col justify-between rounded-[20px] border border-[#E6E1D6] bg-[#F8F7F4] p-4 transition hover:border-[#1D4ED8]/60 hover:bg-[#FCFBF8] hover:shadow-md">
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <div class="flex min-w-0 items-center gap-3">
                                        <img :src="item.logo_url" :alt="item.ins_nm" loading="lazy" class="h-10 w-10 shrink-0 rounded-xl border border-[#EDE8DC] bg-[#FCFBF8] object-contain p-1">
                                        <div class="min-w-0">
                                            <div class="truncate text-[11px] font-semibold text-[#1D4ED8]" x-text="item.ins_nm"></div>
                                            <h4 class="line-clamp-2 font-display text-sm font-bold leading-snug text-[#0B1F42]" x-text="item.jp_nama"></h4>
                                        </div>
                                    </div>
                                    <span class="shrink-0 rounded-lg bg-[#FEF9EC] px-2.5 py-1 text-[11px] font-bold tabular text-[#8B5E15]" x-text="'Kuota ' + item.jml_formasi"></span>
                                </div>

                                <div class="mt-2.5 flex flex-wrap gap-1.5 text-[10.5px]">
                                    <span class="rounded-md bg-[#EEF3FB] px-2 py-0.5 font-semibold text-[#0B1F42]" x-text="item.provinsi"></span>
                                    <span class="rounded-md bg-[#ECE8DE] px-2 py-0.5 font-medium text-slate-700" x-text="item.jenis_formasi"></span>
                                    <span x-show="item.is_eksklusif_jurusan" class="rounded-md bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-800 ring-1 ring-emerald-200">
                                        Eksklusif <span x-text="item.jumlah_jurusan"></span> Jurusan
                                    </span>
                                    <span x-show="item.is_butuh_str" class="rounded-md bg-rose-50 px-2 py-0.5 font-semibold text-rose-700">Wajib STR</span>
                                </div>

                                <p class="mt-2 line-clamp-2 text-[11px] text-slate-600" x-text="item.pendidikan_nm"></p>
                                <p class="mt-1 text-xs font-semibold text-[#8B5E15]" x-text="item.gaji_label"></p>
                            </div>

                            <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-[#E6E1D6] pt-3">
                                <button type="button" @click="bukaDetail(item.id)"
                                    class="inline-flex flex-1 items-center justify-center rounded-xl border border-[#C9D8EE] bg-[#EEF3FB] px-3 py-2 text-xs font-semibold text-[#0B1F42] transition hover:border-[#1D4ED8]">
                                    Detail
                                </button>
                                <button type="button" @click="toggleBandingkan(item.id)"
                                    class="inline-flex items-center justify-center gap-1 rounded-xl border px-3 py-2 text-xs font-semibold transition"
                                    :class="daftarBandingkan.includes(item.id) ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white' : 'border-[#D8D1C2] bg-[#FCFBF8] text-[#0B1F42] hover:bg-[#F4F2EC]'">
                                    <i data-lucide="scale" class="h-3.5 w-3.5"></i>
                                    <span x-text="daftarBandingkan.includes(item.id) ? 'Dipilih' : 'Bandingkan'"></span>
                                </button>
                                <form method="POST" action="{{ route('dashboard.formasi') }}">
                                    @csrf
                                    <input type="hidden" name="jalur_slug" :value="jalurSlug">
                                    <input type="hidden" name="formasi_pilihan_id" :value="item.id">
                                    <input type="hidden" name="kembali_ke" value="formasi">
                                    <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-[#0B1F42] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#D97706]">
                                        <span x-text="formasiTerpilihId === item.id ? 'Target Aktif' : 'Pilih Target'"></span>
                                    </button>
                                </form>
                            </div>
                        </article>
                    </template>
                </div>
            </div>
        </div>
    </div>

    {{-- SECTION 3: PETA 3D PELAMAR FORMASI SAMA (Langsung Tampil Tanpa Tab, 0ms Pre-Hydrated) --}}
    <section class="space-y-5">
        <div id="kanvas-peta-3d" class="overflow-hidden rounded-[26px] border border-[#0B1F42]/20 bg-gradient-to-br from-[#06132B] via-[#0B1F42] to-[#112E6B] p-6 text-white shadow-[0_24px_60px_-24px_rgba(6,19,43,0.65)]">
            <div class="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
                <div>
                    <h3 class="font-display text-xl font-bold text-white sm:text-2xl">
                        Peta Pelamar Formasi Sama per Provinsi
                    </h3>
                    <p class="mt-1 text-xs text-sky-200/85">
                        @if ($formasiPilihan)
                            {{ $formasiPilihan->nama_instansi }} — {{ $formasiPilihan->nama_jabatan }}
                        @else
                            Pilih 1 formasi target di Hero atas untuk menampilkan sebaran pelamar yang sama.
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="inline-flex items-center gap-2 rounded-xl border border-amber-300/45 bg-amber-400/20 px-3.5 py-2 text-xs font-bold text-amber-200">
                        <span>Pelamar Formasi Sama</span>
                        <span class="rounded-md bg-[#0B1F42]/70 px-2 py-0.5 tabular text-white" x-text="fmt(totalPesaingFormasi) + ' org'"></span>
                    </span>
                    <button type="button" @click="resetPeta3d()" class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-xs font-semibold text-white hover:bg-white/20">
                        Reset Peta
                    </button>
                </div>
            </div>

            {{-- Kontrol Kemiringan 3D (50°–60°), Zoom & Legenda Choropleth --}}
            <div class="mt-4 flex flex-wrap items-center gap-4 text-xs text-sky-100">
                <label class="flex items-center gap-2">
                    <span>Kemiringan 3D</span>
                    <input type="range" min="50" max="60" x-model="rotasiX" class="h-1.5 w-28 accent-amber-400">
                    <span class="w-8 font-bold tabular text-amber-300" x-text="rotasiX + '°'"></span>
                </label>

                <div class="inline-flex items-center gap-1 rounded-xl border border-white/15 bg-white/10 px-1.5 py-1">
                    <button type="button" @click="zoomPeta(-0.35)" class="flex h-6 w-6 items-center justify-center rounded-lg text-white hover:bg-white/20" aria-label="Perkecil peta">−</button>
                    <span class="w-11 text-center font-bold tabular text-sky-200" x-text="zoomLevel.toFixed(1) + '×'"></span>
                    <button type="button" @click="zoomPeta(0.35)" class="flex h-6 w-6 items-center justify-center rounded-lg text-white hover:bg-white/20" aria-label="Perbesar peta">+</button>
                </div>

                <button type="button" @click="tampilLabelPeta = !tampilLabelPeta"
                    class="inline-flex items-center gap-1.5 rounded-xl border px-3 py-1.5 text-xs font-semibold transition"
                    :class="tampilLabelPeta ? 'border-amber-300/60 bg-amber-400/20 text-amber-200' : 'border-white/15 bg-white/10 text-sky-100 hover:bg-white/15'">
                    <i data-lucide="map-pin" class="h-3.5 w-3.5"></i>
                    <span x-text="tampilLabelPeta ? 'Label Provinsi: ON' : 'Label Provinsi: OFF'"></span>
                </button>

                <div class="ml-auto flex flex-wrap items-center gap-2 text-[11px]">
                    <span class="text-sky-200/85">Rendah</span>
                    <template x-for="(warna, i) in ['#1E3A5F', '#1D4ED8', '#2563EB', '#38BDF8', '#7DD3FC']" :key="i">
                        <span class="h-3 w-5 rounded-[3px] border border-white/20" :style="`background-color: ${warna}`"></span>
                    </template>
                    <span class="text-sky-200/85">Tinggi</span>
                </div>
            </div>

            {{-- Quick-Jump Wilayah / Pulau --}}
            <div class="mt-3.5 flex flex-wrap items-center gap-1.5 border-t border-white/10 pt-3.5 text-[11px] font-semibold">
                <span class="mr-1 text-sky-200/80">Fokus Pulau:</span>
                <template x-for="w in daftarWilayahPeta" :key="w.kode">
                    <button type="button" @click="fokusWilayahPeta(w.kode)"
                        class="rounded-lg border px-2.5 py-1 transition"
                        :class="wilayahAktifPeta === w.kode ? 'border-amber-300 bg-amber-400 text-[#0B1F42] shadow-sm' : 'border-white/15 bg-white/[0.06] text-sky-100 hover:border-sky-300/50 hover:bg-white/15'"
                        x-text="w.label"></button>
                </template>
            </div>

            <div class="mt-5 grid gap-6 lg:grid-cols-12">
                {{-- Kanvas Peta Geografis Asli 3D Extruded Relief --}}
                <div class="relative overflow-hidden rounded-2xl border border-white/15 bg-[#040D1E]/90 p-3 lg:col-span-8"
                    style="background-image: radial-gradient(circle at 50% 48%, rgba(56,189,248,0.18), transparent 62%), radial-gradient(circle at 18% 35%, rgba(217,119,6,0.12), transparent 55%), linear-gradient(to right, rgba(56,189,248,0.06) 1px, transparent 1px), linear-gradient(to bottom, rgba(56,189,248,0.06) 1px, transparent 1px); background-size: auto, auto, 36px 36px, 36px 36px;"
                    @pointerdown="mulaiGeserPeta($event)"
                    @pointermove="geserPeta($event)"
                    @pointerup="selesaiGeserPeta()"
                    @pointerleave="selesaiGeserPeta(); provinsiHover = null">

                    <div x-ref="panggungPeta"
                        class="flex min-h-[450px] select-none items-center justify-center overflow-hidden pb-4 pt-12 sm:min-h-[500px]"
                        :class="sedangGeser ? 'cursor-grabbing' : (zoomLevel > 1 ? 'cursor-grab' : 'cursor-default')"
                        style="perspective: 1150px;">
                        <div class="relative aspect-[1200/460] w-full origin-center ease-out will-change-transform"
                            :class="sedangGeser ? '' : 'transition-transform duration-200'"
                            :style="`transform: translate3d(${panX}px, ${panY}px, 0) scale(${zoomLevel * 0.94}) rotateX(${rotasiX}deg); transform-style: preserve-3d;`">
                            <svg viewBox="0 0 1200 460" preserveAspectRatio="xMidYMid meet" class="block h-full w-full overflow-visible" role="img" aria-label="Pemetaan Formasi 3D 38 provinsi Indonesia">
                                {{-- Lapisan Dinding 3D Ringan (2 lapis tegas = 2x lebih ringan untuk GPU 60fps) --}}
                                <g transform="translate(0, 14)" fill="#020917" stroke="none" opacity="0.72" class="pointer-events-none">
                                    @foreach ($geoProvinsiList as $g)
                                        <path d="{{ $g['d'] }}" />
                                    @endforeach
                                </g>
                                <g transform="translate(0, 6)" fill="#102C5C" stroke="none" class="pointer-events-none">
                                    @foreach ($geoProvinsiList as $g)
                                        <path d="{{ $g['d'] }}" />
                                    @endforeach
                                </g>

                                {{-- Lapisan Permukaan Geografis 38 Provinsi (Choropleth Interaktif Ringan) --}}
                                <g>
                                    @foreach ($geoProvinsiList as $g)
                                        <path d="{{ $g['d'] }}"
                                            fill="#1B355C"
                                            :fill="warnaProvinsi(@js($g['nama']))"
                                            :stroke="provinsiTerpilihPeta?.provinsi === @js($g['nama']) ? '#FEF08A' : (provinsiHover?.provinsi === @js($g['nama']) ? '#FFFFFF' : 'rgba(186,230,253,0.48)')"
                                            :stroke-width="provinsiTerpilihPeta?.provinsi === @js($g['nama']) ? 2.2 : (provinsiHover?.provinsi === @js($g['nama']) ? 1.8 : 0.75)"
                                            class="cursor-pointer transition-colors duration-150"
                                            @mouseenter="hoverProvinsiNama(@js($g['nama']))"
                                            @mouseleave="if (provinsiHover?.provinsi === @js($g['nama'])) provinsiHover = null"
                                            @click.stop="pilihProvinsiNama(@js($g['nama']))" />
                                    @endforeach
                                </g>

                                {{-- Lapisan Titik Jangkar Presisi di Daratan Utama 38 Provinsi --}}
                                <g class="pointer-events-none">
                                    @foreach ($geoProvinsiList as $g)
                                        <circle cx="{{ $g['cx'] }}" cy="{{ $g['cy'] }}"
                                            r="3"
                                            :r="provinsiTerpilihPeta?.provinsi === @js($g['nama']) ? 5.6 : (provinsiHover?.provinsi === @js($g['nama']) ? 4.8 : 3)"
                                            fill="#F8FAFC"
                                            :fill="provinsiTerpilihPeta?.provinsi === @js($g['nama']) ? '#FEF08A' : (provinsiHover?.provinsi === @js($g['nama']) ? '#FFFFFF' : '#F8FAFC')"
                                            :stroke="provinsiTerpilihPeta?.provinsi === @js($g['nama']) ? '#D97706' : '#0B1F42'"
                                            :stroke-width="provinsiTerpilihPeta?.provinsi === @js($g['nama']) ? 2 : 1.1" />
                                    @endforeach
                                </g>
                            </svg>

                            {{-- Label Data Berdiri Tegak di Atas Setiap Provinsi (38 Provinsi, Langsung Terlihat Tanpa Klik) --}}
                            @php
                                $singkatProvinsi = [
                                    'Aceh' => 'Aceh',
                                    'Sumatera Utara' => 'Sumut',
                                    'Sumatera Barat' => 'Sumbar',
                                    'Riau' => 'Riau',
                                    'Kepulauan Riau' => 'Kepri',
                                    'Jambi' => 'Jambi',
                                    'Sumatera Selatan' => 'Sumsel',
                                    'Kepulauan Bangka Belitung' => 'Babel',
                                    'Bengkulu' => 'Bengkulu',
                                    'Lampung' => 'Lampung',
                                    'Banten' => 'Banten',
                                    'DKI Jakarta' => 'DKI',
                                    'Jawa Barat' => 'Jabar',
                                    'Jawa Tengah' => 'Jateng',
                                    'DI Yogyakarta' => 'DIY',
                                    'Jawa Timur' => 'Jatim',
                                    'Bali' => 'Bali',
                                    'Nusa Tenggara Barat' => 'NTB',
                                    'Nusa Tenggara Timur' => 'NTT',
                                    'Kalimantan Barat' => 'Kalbar',
                                    'Kalimantan Tengah' => 'Kalteng',
                                    'Kalimantan Selatan' => 'Kalsel',
                                    'Kalimantan Timur' => 'Kaltim',
                                    'Kalimantan Utara' => 'Kaltara',
                                    'Sulawesi Utara' => 'Sulut',
                                    'Gorontalo' => 'Gorontalo',
                                    'Sulawesi Tengah' => 'Sulteng',
                                    'Sulawesi Barat' => 'Sulbar',
                                    'Sulawesi Selatan' => 'Sulsel',
                                    'Sulawesi Tenggara' => 'Sultra',
                                    'Maluku Utara' => 'Malut',
                                    'Maluku' => 'Maluku',
                                    'Papua Barat Daya' => 'PBD',
                                    'Papua Barat' => 'Papbar',
                                    'Papua Tengah' => 'Papteng',
                                    'Papua' => 'Papua',
                                    'Papua Pegunungan' => 'Pappeg',
                                    'Papua Selatan' => 'Papsel',
                                ];
                                $tinggiStemMap = [
                                    'DKI Jakarta' => 26,
                                    'Banten' => 14,
                                    'Jawa Barat' => 8,
                                    'Jawa Tengah' => 22,
                                    'DI Yogyakarta' => 7,
                                    'Jawa Timur' => 18,
                                    'Bali' => 8,
                                    'Nusa Tenggara Barat' => 20,
                                    'Nusa Tenggara Timur' => 8,
                                    'Gorontalo' => 18,
                                    'Sulawesi Utara' => 8,
                                    'Sulawesi Tengah' => 10,
                                    'Sulawesi Barat' => 20,
                                    'Sulawesi Selatan' => 8,
                                    'Sulawesi Tenggara' => 18,
                                    'Kepulauan Bangka Belitung' => 14,
                                    'Kepulauan Riau' => 12,
                                    'Papua Barat Daya' => 16,
                                    'Papua Barat' => 8,
                                    'Papua Tengah' => 16,
                                    'Papua' => 22,
                                    'Papua Pegunungan' => 8,
                                    'Papua Selatan' => 10,
                                ];
                            @endphp
                            <div x-show="tampilLabelPeta" class="pointer-events-none absolute inset-0" style="transform-style: preserve-3d;">
                                @foreach ($geoProvinsiList as $g)
                                    @php
                                        $leftPct = round(($g['cx'] / 1200) * 100, 2);
                                        $topPct = round(($g['cy'] / 460) * 100, 2);
                                        $labelPendek = $singkatProvinsi[$g['nama']] ?? $g['nama'];
                                        $stemPx = $tinggiStemMap[$g['nama']] ?? 9;
                                    @endphp
                                    {{-- Wrapper luar statis: pakai :class agar style left/top TIDAK pernah tertimpa Alpine! --}}
                                    <div class="pointer-events-none absolute"
                                        :class="(provinsiTerpilihPeta?.provinsi === @js($g['nama']) || provinsiHover?.provinsi === @js($g['nama'])) ? 'z-40' : 'z-10'"
                                        style="left: {{ $leftPct }}%; top: {{ $topPct }}%; transform-style: preserve-3d;">
                                        <button type="button"
                                            @mouseenter="hoverProvinsiNama(@js($g['nama']))"
                                            @mouseleave="if (provinsiHover?.provinsi === @js($g['nama'])) provinsiHover = null"
                                            @click.stop="pilihProvinsiNama(@js($g['nama']))"
                                            class="pointer-events-auto flex origin-bottom flex-col items-center focus:outline-none"
                                            :style="`transform: translate(-50%, -100%) rotateX(-${rotasiX}deg) scale(${zoomLevel > 1 ? Math.max(0.58, 1 / Math.sqrt(zoomLevel)) : 1});`">
                                            <span class="flex items-center gap-1 whitespace-nowrap rounded-md border px-1.5 py-[1px] text-[8.5px] font-bold leading-tight shadow-md transition-colors duration-150"
                                                :class="provinsiTerpilihPeta?.provinsi === @js($g['nama'])
                                                    ? 'border-amber-200 bg-amber-300 text-[#0B1F42]'
                                                    : (provinsiHover?.provinsi === @js($g['nama'])
                                                        ? 'border-white bg-[#1D4ED8] text-white'
                                                        : 'border-sky-300/35 bg-[#071530]/95 text-white hover:border-amber-300')">
                                                <span class="h-1.5 w-1.5 shrink-0 rounded-full"
                                                    :class="provinsiTerpilihPeta?.provinsi === @js($g['nama']) ? 'bg-[#0B1F42]' : 'bg-sky-400'"></span>
                                                <span>{{ $labelPendek }}</span>
                                                <span class="tabular"
                                                    :class="provinsiTerpilihPeta?.provinsi === @js($g['nama']) ? 'text-[#0B1F42]' : 'text-sky-300'"
                                                    x-text="angkaSingkatProvinsi(@js($g['nama']))"></span>
                                            </span>
                                            <span class="w-px bg-gradient-to-b from-sky-200/85 to-sky-100/20" style="height: {{ $stemPx }}px;"></span>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>

                    {{-- Tooltip Melayang Saat Hover Wilayah Provinsi --}}
                    <div x-show="provinsiHover" x-cloak
                        class="pointer-events-none absolute left-4 top-4 z-30 rounded-xl border border-sky-300/45 bg-[#081733]/95 px-3.5 py-2.5 text-xs shadow-xl">
                        <div class="font-display font-bold text-white" x-text="provinsiHover?.provinsi"></div>
                        <div class="mt-0.5 text-amber-300">
                            Pelamar Formasi Sama: <strong class="tabular text-white" x-text="fmt(provinsiHover?.jumlah_pesaing_formasi || 0)"></strong> org
                        </div>
                        <div class="text-sky-200">
                            Satu Instansi: <strong class="tabular text-white" x-text="fmt(provinsiHover?.jumlah_pesaing_instansi || 0)"></strong> ·
                            Formasi: <strong class="tabular text-white" x-text="fmt(provinsiHover?.jumlah_formasi || 0)"></strong>
                        </div>
                    </div>
                </div>

                {{-- Panel Detail Provinsi Terpilih --}}
                <aside class="flex flex-col justify-between rounded-2xl border border-white/15 bg-white/[0.07] p-5 lg:col-span-4">
                    <div>
                        <p class="text-[11px] font-semibold text-amber-300">Provinsi Terpilih</p>
                        <h4 class="mt-1 font-display text-xl font-bold text-white" x-text="provinsiTerpilihPeta?.provinsi || 'Pilih provinsi'"></h4>
                        <p class="mt-0.5 text-xs text-sky-200" x-text="(detailProvinsiRingkasan.provinsi === provinsiTerpilihPeta?.provinsi && detailProvinsiRingkasan.region) ? detailProvinsiRingkasan.region : (provinsiTerpilihPeta?.region || 'Indonesia')"></p>

                        <div class="mt-4 rounded-2xl border border-sky-300/35 bg-[#1D4ED8]/35 p-4">
                            <div class="text-[11px] font-semibold text-sky-100">Pelamar Formasi Sama dari Provinsi Ini</div>
                            <div class="mt-1 flex items-baseline justify-between gap-2">
                                <span class="font-display text-3xl font-bold tabular text-white" x-text="fmt(provinsiTerpilihPeta?.jumlah_pesaing_formasi || 0)"></span>
                                <span class="rounded-md bg-white/15 px-2 py-0.5 text-[11px] font-bold tabular text-amber-200"
                                    x-text="(totalPesaingFormasi > 0 ? Math.round((Number(provinsiTerpilihPeta?.jumlah_pesaing_formasi || 0) / totalPesaingFormasi) * 100) : 0) + '% pangsa'"></span>
                            </div>
                            <div class="mt-2.5 h-2 w-full overflow-hidden rounded-full bg-white/15">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#38BDF8] to-[#F59E0B]"
                                    :style="`width: ${totalPesaingFormasi > 0 ? Math.max(4, Math.round((Number(provinsiTerpilihPeta?.jumlah_pesaing_formasi || 0) / totalPesaingFormasi) * 100)) : 0}%`"></div>
                            </div>
                        </div>

                        <div class="mt-3 grid grid-cols-3 gap-2 text-xs">
                            <div class="rounded-xl bg-white/10 p-3">
                                <div class="text-[10px] text-sky-200">Satu Instansi</div>
                                <div class="mt-1 font-display text-lg font-bold tabular text-white" x-text="fmt(provinsiTerpilihPeta?.jumlah_pesaing_instansi || 0)"></div>
                            </div>
                            <div class="rounded-xl bg-white/10 p-3">
                                <div class="text-[10px] text-sky-200">Formasi</div>
                                <div class="mt-1 font-display text-lg font-bold tabular text-white" x-text="fmt(provinsiTerpilihPeta?.jumlah_formasi || 0)"></div>
                            </div>
                            <div class="rounded-xl bg-white/10 p-3">
                                <div class="text-[10px] text-amber-200">Kuota</div>
                                <div class="mt-1 font-display text-lg font-bold tabular text-amber-300" x-text="fmt(provinsiTerpilihPeta?.total_kuota || 0)"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4">
                        <button type="button" x-show="provinsiTerpilihPeta" @click="tampilkanDetailProvinsi = true; muatDetailProvinsi(1); $nextTick(() => gulirKeDetailProvinsi())"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-[#D97706] py-2.5 text-xs font-semibold text-white transition hover:bg-[#B45309]">
                            <i data-lucide="arrow-down" class="h-3.5 w-3.5"></i>
                            <span>Muat Detail Formasi &amp; Instansi</span>
                        </button>
                    </div>
                </aside>
            </div>
        </div>

        {{-- SECTION DETAIL LENGKAP: Lazy On-Demand (hanya tampil saat user klik Muat Detail) --}}
        <div id="detail-formasi-provinsi" x-show="tampilkanDetailProvinsi" x-cloak class="rounded-[26px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 shadow-xs sm:p-6">
            <div class="flex flex-col justify-between gap-4 border-b border-[#EDE8DC] pb-4 lg:flex-row lg:items-center">
                <div>
                    <h4 class="font-display text-lg font-bold text-[#0B1F42] sm:text-xl">
                        Pemetaan Detail Formasi di <span class="text-[#1D4ED8]" x-text="provinsiTerpilihPeta?.provinsi || '-'"></span>
                    </h4>
                    <p class="mt-1 text-xs text-slate-600">
                        <strong class="tabular text-[#0B1F42]" x-text="fmt(detailProvinsiRingkasan.jumlah_formasi || 0)"></strong> formasi ·
                        <strong class="tabular text-[#8B5E15]" x-text="fmt(detailProvinsiRingkasan.total_kuota || 0)"></strong> kursi ·
                        <strong class="tabular text-[#1D4ED8]" x-text="fmt(detailProvinsiRingkasan.jumlah_instansi || 0)"></strong> instansi ·
                        <strong class="tabular text-emerald-700" x-text="fmt(detailProvinsiRingkasan.jumlah_kabupaten || 0)"></strong> kab/kota terpetakan
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <select x-model="kabupatenDetailProvinsi" @change="muatDetailProvinsi(1)"
                        class="rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3 py-2 text-xs font-medium text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                        <option value="">Semua Kabupaten / Kota</option>
                        <template x-for="kab in detailProvinsiKabupaten" :key="kab.nama">
                            <option :value="kab.nama" x-text="kab.nama + ' (' + kab.jumlah_formasi + ' formasi)'"></option>
                        </template>
                    </select>
                    <div class="relative w-full sm:w-56">
                        <input x-model="cariDetailProvinsi" @input.debounce.300ms="muatDetailProvinsi(1)" type="text"
                            placeholder="Cari jabatan, KPPG, BPS, jurusan..."
                            class="w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] py-2 pl-3.5 pr-8 text-xs focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                        <i data-lucide="search" class="pointer-events-none absolute right-2.5 top-2.5 h-3.5 w-3.5 text-slate-400"></i>
                    </div>
                    <button type="button" x-show="instansiDetailProvinsi || kabupatenDetailProvinsi || cariDetailProvinsi"
                        @click="resetFilterDetailProvinsi()"
                        class="rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2 font-semibold text-[#0B1F42] hover:bg-[#F4F2EC]">
                        Reset
                    </button>
                </div>
            </div>

            {{-- Bar Chip Semua Instansi di Provinsi Terpilih (BPS, BGN, Kemenag, Kemenkes, dll.) --}}
            <div x-show="detailProvinsiInstansi.length > 0" class="mt-4 flex gap-2 overflow-x-auto pb-2">
                <button type="button" @click="pilihInstansiDetailProvinsi('', false)"
                    class="flex shrink-0 items-center gap-2 rounded-xl border px-3.5 py-2 text-xs font-semibold transition"
                    :class="instansiDetailProvinsi === '' ? 'border-[#0B1F42] bg-[#0B1F42] text-white' : 'border-[#E6E1D6] bg-[#F4F2EC] text-[#0B1F42] hover:border-[#1D4ED8]/50'">
                    <span>Semua Instansi</span>
                    <span class="rounded-md px-1.5 py-0.5 text-[10px] tabular"
                        :class="instansiDetailProvinsi === '' ? 'bg-white/20 text-amber-200' : 'bg-[#FCFBF8] text-slate-600'"
                        x-text="fmt(detailProvinsiRingkasan.jumlah_formasi || 0)"></span>
                </button>
                <template x-for="ins in detailProvinsiInstansi" :key="ins.nama">
                    <button type="button" @click="pilihInstansiDetailProvinsi(ins.nama, false)"
                        class="flex shrink-0 items-center gap-2 rounded-xl border px-3 py-2 text-left text-xs transition"
                        :class="instansiDetailProvinsi === ins.nama ? 'border-[#1D4ED8] bg-[#E8EFFA] text-[#0B1F42] ring-2 ring-[#1D4ED8]/20' : 'border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#1D4ED8]/40'">
                        <img :src="ins.logo_url" :alt="ins.nama" loading="lazy" class="h-6 w-6 shrink-0 rounded-md bg-[#F4F2EC] object-contain p-0.5">
                        <span class="max-w-[180px] truncate font-semibold" x-text="ins.nama"></span>
                        <span class="rounded-md bg-[#FEF9EC] px-1.5 py-0.5 text-[10px] font-bold tabular text-[#8B5E15]"
                            x-text="ins.jumlah_formasi + ' · ' + fmt(ins.total_kuota) + 'k'"></span>
                    </button>
                </template>
            </div>

            {{-- Loading / Empty / Grid Kartu Formasi Detail --}}
            <div x-show="memuatDetailProvinsi" class="mt-4 rounded-2xl border border-[#E6E1D6] bg-[#F4F2EC] py-10 text-center text-xs text-slate-600">
                Memuat pemetaan detail formasi provinsi...
            </div>

            <div x-show="!memuatDetailProvinsi && detailProvinsiItems.length === 0" class="mt-4 rounded-2xl border border-dashed border-[#D8D1C2] bg-[#F4F2EC]/50 p-10 text-center text-xs text-slate-600">
                Tidak ada formasi yang cocok dengan kombinasi instansi/kabupaten/pencarian di provinsi ini.
            </div>

            <div x-show="!memuatDetailProvinsi && detailProvinsiItems.length > 0" class="mt-4 grid gap-4 md:grid-cols-2">
                <template x-for="item in detailProvinsiItems" :key="item.id">
                    <article class="flex flex-col justify-between rounded-[20px] border border-[#E6E1D6] bg-[#F8F7F4] p-4 shadow-2xs transition hover:border-[#1D4ED8]/60 hover:bg-[#FCFBF8] hover:shadow-md">
                        <div>
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex min-w-0 items-center gap-3">
                                    <img :src="item.logo_url" :alt="item.ins_nm" loading="lazy" class="h-10 w-10 shrink-0 rounded-xl border border-[#EDE8DC] bg-[#FCFBF8] object-contain p-1">
                                    <div class="min-w-0">
                                        <div class="truncate text-[11px] font-semibold text-[#1D4ED8]" x-text="item.ins_nm"></div>
                                        <h5 class="line-clamp-2 font-display text-sm font-bold leading-snug text-[#0B1F42]" x-text="item.jp_nama"></h5>
                                    </div>
                                </div>
                                <span class="shrink-0 rounded-lg bg-[#FEF9EC] px-2.5 py-1 text-[11px] font-bold tabular text-[#8B5E15]" x-text="'Kuota ' + item.jml_formasi"></span>
                            </div>

                            <div class="mt-2.5 flex flex-wrap gap-1.5 text-[10.5px]">
                                <span x-show="item.kabupaten_kota" class="inline-flex items-center gap-1 rounded-md bg-[#E8EFFA] px-2 py-0.5 font-semibold text-[#0B1F42]">
                                    <i data-lucide="map-pin" class="h-3 w-3 text-[#1D4ED8]"></i>
                                    <span x-text="item.kabupaten_kota"></span>
                                </span>
                                <span class="rounded-md bg-[#ECE8DE] px-2 py-0.5 font-medium text-slate-700" x-text="item.jenis_formasi"></span>
                                <span x-show="item.is_eksklusif_jurusan" class="rounded-md bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-800 ring-1 ring-emerald-200">
                                    Eksklusif <span x-text="item.jumlah_jurusan"></span> Jurusan
                                </span>
                                <span x-show="item.is_butuh_str" class="rounded-md bg-rose-50 px-2 py-0.5 font-semibold text-rose-700">Wajib STR</span>
                            </div>

                            <div class="mt-2.5 rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] px-3 py-2 text-[11px] text-slate-700">
                                <span class="font-semibold text-[#0B1F42]">Unit Penempatan:</span>
                                <span x-text="item.lokasi_nm"></span>
                            </div>

                            <p class="mt-2 line-clamp-2 text-[11px] text-slate-600" x-text="item.pendidikan_nm"></p>
                            <p class="mt-1 text-xs font-semibold text-[#8B5E15]" x-text="item.gaji_label"></p>
                        </div>

                        <div class="mt-3.5 flex flex-wrap items-center gap-2 border-t border-[#E6E1D6] pt-3">
                            <button type="button" @click="bukaDetail(item.id)"
                                class="inline-flex flex-1 items-center justify-center gap-1 rounded-xl border border-[#C9D8EE] bg-[#EEF3FB] px-3 py-2 text-xs font-semibold text-[#0B1F42] transition hover:border-[#1D4ED8]">
                                <span>Detail &amp; Ambang 2024</span>
                            </button>
                            <button type="button" @click="toggleBandingkan(item.id)"
                                class="inline-flex items-center justify-center gap-1 rounded-xl border px-3 py-2 text-xs font-semibold transition"
                                :class="daftarBandingkan.includes(item.id) ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white' : 'border-[#D8D1C2] bg-[#FCFBF8] text-[#0B1F42] hover:bg-[#F4F2EC]'">
                                <i data-lucide="scale" class="h-3.5 w-3.5"></i>
                                <span x-text="daftarBandingkan.includes(item.id) ? 'Dipilih' : 'Bandingkan'"></span>
                            </button>
                            <form method="POST" action="{{ route('dashboard.formasi') }}">
                                @csrf
                                <input type="hidden" name="jalur_slug" :value="jalurSlug">
                                <input type="hidden" name="formasi_pilihan_id" :value="item.id">
                                <input type="hidden" name="kembali_ke" value="formasi">
                                <button type="submit" class="inline-flex items-center justify-center gap-1 rounded-xl bg-[#0B1F42] px-3.5 py-2 text-xs font-semibold text-white transition hover:bg-[#D97706]">
                                    <span x-text="formasiTerpilihId === item.id ? 'Target Aktif' : 'Pilih Target'"></span>
                                </button>
                            </form>
                        </div>
                    </article>
                </template>
            </div>

            {{-- Navigasi Halaman --}}
            <div x-show="!memuatDetailProvinsi && detailProvinsiPagination.last_page > 1"
                class="mt-5 flex flex-wrap items-center justify-between gap-3 border-t border-[#EDE8DC] pt-4 text-xs">
                <span class="font-medium text-slate-600">
                    Menampilkan halaman <strong class="tabular text-[#0B1F42]" x-text="detailProvinsiPagination.current_page"></strong>
                    dari <strong class="tabular text-[#0B1F42]" x-text="detailProvinsiPagination.last_page"></strong>
                    (<span class="tabular font-semibold" x-text="fmt(detailProvinsiPagination.total)"></span> formasi)
                </span>
                <div class="flex items-center gap-2">
                    <button type="button" :disabled="detailProvinsiPagination.current_page <= 1"
                        @click="muatDetailProvinsi(detailProvinsiPagination.current_page - 1)"
                        class="rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3.5 py-2 font-semibold text-[#0B1F42] transition hover:bg-[#F4F2EC] disabled:cursor-not-allowed disabled:opacity-40">
                        ← Sebelumnya
                    </button>
                    <button type="button" :disabled="detailProvinsiPagination.current_page >= detailProvinsiPagination.last_page"
                        @click="muatDetailProvinsi(detailProvinsiPagination.current_page + 1)"
                        class="rounded-xl border border-[#0B1F42] bg-[#0B1F42] px-3.5 py-2 font-semibold text-white transition hover:bg-[#1D4ED8] disabled:cursor-not-allowed disabled:opacity-40">
                        Berikutnya →
                    </button>
                </div>
            </div>
        </div>

        {{-- Tabel Rekap Pelamar Formasi Sama per Provinsi + Status Aman (2024) --}}
        <div class="overflow-hidden rounded-[26px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs">
            {{-- Banner Ringkasan Status Aman Personal (Acuan 2024) --}}
            @if ($formasiPilihan && $ambangAmanAktif)
                @php
                    $statusBannerAman = ($skorAsliTersedia ?? false) && ((float) ($skorTerbaikAsli ?? 0) >= $ambang2024Aktif);
                    $statusBannerPg = ($skorAsliTersedia ?? false) && ((float) ($skorTerbaikAsli ?? 0) >= $pgMinAktif);
                    $selisihBanner = ($skorAsliTersedia ?? false) ? round((float) ($skorTerbaikAsli ?? 0) - $ambang2024Aktif, 1) : 0;
                @endphp
                <div class="flex flex-col justify-between gap-3 border-b border-[#E6E1D6] px-5 py-4 sm:flex-row sm:items-center sm:px-6 {{ $statusBannerAman ? 'bg-emerald-50/80' : ($statusBannerPg ? 'bg-amber-50/80' : 'bg-[#EEF3FB]/90') }}">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-display text-sm font-bold text-[#0B1F42]">Status Aman Kamu (Acuan 2024)</span>
                            @if ($skorAsliTersedia ?? false)
                                <span class="rounded-full px-2.5 py-0.5 text-[10.5px] font-bold {{ $statusBannerAman ? 'bg-emerald-600 text-white' : ($statusBannerPg ? 'bg-[#D97706] text-white' : 'bg-rose-600 text-white') }}">
                                    {{ $statusBannerAman ? 'Zona Aman' : ($statusBannerPg ? 'Lulus PG · Kejar Aman' : 'Belum Lulus PG') }}
                                </span>
                            @else
                                <span class="rounded-full bg-[#0B1F42] px-2.5 py-0.5 text-[10.5px] font-bold text-amber-300">Belum Ada Skor TO</span>
                            @endif
                        </div>
                        <p class="mt-0.5 text-xs text-slate-600">
                            @if ($skorAsliTersedia ?? false)
                                Skor terbaikmu <strong class="tabular text-[#0B1F42]">{{ rtrim(rtrim(number_format((float) ($skorTerbaikAsli ?? 0), 1, '.', ''), '0'), '.') }}</strong>
                                vs ambang aman 2024 <strong class="tabular text-[#0B1F42]">{{ $ambang2024Aktif }}</strong>
                                (<strong class="tabular {{ $selisihBanner >= 0 ? 'text-emerald-700' : 'text-[#B45309]' }}">{{ $selisihBanner >= 0 ? '+'.$selisihBanner : $selisihBanner }} poin</strong>)
                                · Rasio 2024 <strong class="tabular text-[#0B1F42]">~1:{{ $rasioEstAktif }}</strong>
                                · Estimasi <strong class="tabular text-[#0B1F42]">±{{ number_format($estimasiPelamar2024, 0, ',', '.') }}</strong> pelamar
                            @else
                                Kerjakan 1 tryout untuk mengunci posisi amanmu terhadap ambang <strong class="tabular text-[#0B1F42]">{{ $ambang2024Aktif }}</strong> (rasio 2024 ~1:{{ $rasioEstAktif }}).
                            @endif
                        </p>
                    </div>
                    <div class="shrink-0 text-right text-xs">
                        <div class="text-[10.5px] font-medium text-slate-500">Total Pelamar Live Formasi Ini</div>
                        <div class="font-display text-lg font-bold tabular text-[#1D4ED8]" x-text="fmt(totalPesaingFormasi) + ' org'"></div>
                    </div>
                </div>
            @endif

            <div class="p-5 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h4 class="font-display text-base font-bold text-[#0B1F42]">Rekap Pelamar Formasi Sama per Provinsi</h4>
                        <p class="mt-0.5 text-[11px] text-slate-500">Urut dari konsentrasi pelamar terbanyak · Klik baris untuk sorot di peta 3D</p>
                    </div>
                    <input x-model="cariProvinsiTabel" type="text" placeholder="Cari Aceh, Sumatera Utara, DKI..."
                        class="w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3.5 py-2 text-xs sm:w-64 focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                </div>

                <div class="mt-4 overflow-x-auto">
                    <table class="w-full min-w-[780px] text-left text-xs">
                        <thead>
                            <tr class="border-b border-[#E6E1D6] font-semibold text-slate-500">
                                <th class="pb-2.5 pr-3">Provinsi</th>
                                <th class="pb-2.5 pr-3">Pelamar Formasi Sama</th>
                                <th class="pb-2.5 pr-3">Pangsa (%)</th>
                                <th class="pb-2.5 pr-3">Rasio &amp; Kuota (2024)</th>
                                <th class="pb-2.5 pr-3">Status Aman (2024)</th>
                                <th class="pb-2.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EDE8DC]">
                            <template x-for="row in provinsiTabelTerfilter" :key="row.provinsi">
                                <tr @click="fokusProvinsiDariTabel(row.provinsi)"
                                    class="cursor-pointer transition hover:bg-[#EEF3FB]/60"
                                    :class="provinsiTerpilihPeta?.provinsi === row.provinsi ? 'bg-[#FEF9EC]/85' : ''">
                                    <td class="py-3 pr-3">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="font-semibold text-[#0B1F42]" x-text="row.provinsi"></span>
                                            <span x-show="provinsiDomisili && row.provinsi.toLowerCase() === provinsiDomisili.toLowerCase()"
                                                class="rounded-md bg-[#1D4ED8] px-1.5 py-0.5 text-[9.5px] font-bold text-white">Domisili Kamu</span>
                                            <span x-show="row.provinsi === 'Pusat / Nasional'"
                                                class="rounded-md bg-[#0B1F42] px-1.5 py-0.5 text-[9.5px] font-bold text-amber-300">Pusat</span>
                                        </div>
                                        <div class="mt-0.5 text-[10.5px] text-slate-500" x-text="row.region + ' · ' + fmt(row.jumlah_formasi) + ' formasi · ' + fmt(row.jumlah_pesaing_instansi || 0) + ' satu instansi'"></div>
                                    </td>
                                    <td class="py-3 pr-3">
                                        <div class="flex items-center gap-2.5">
                                            <span class="w-16 font-bold tabular" :class="Number(row.jumlah_pesaing_formasi || 0) > 0 ? 'text-[#1D4ED8]' : 'text-slate-400'"
                                                x-text="fmt(row.jumlah_pesaing_formasi || 0) + ' org'"></span>
                                            <div class="hidden h-2 w-24 overflow-hidden rounded-full bg-[#E6E1D6] sm:block">
                                                <div class="h-full rounded-full bg-gradient-to-r from-[#0B1F42] via-[#1D4ED8] to-[#38BDF8]"
                                                    :style="`width: ${totalPesaingFormasi > 0 ? Math.max(Number(row.jumlah_pesaing_formasi || 0) > 0 ? 6 : 0, persenPangsa(row)) : 0}%`"></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="py-3 pr-3">
                                        <span class="inline-flex rounded-md border px-2 py-0.5 font-bold tabular"
                                            :class="persenPangsa(row) >= 20 ? 'border-amber-200 bg-amber-50 text-[#8B5E15]' : (persenPangsa(row) > 0 ? 'border-[#C9D8EE] bg-[#EEF3FB] text-[#1D4ED8]' : 'border-[#E6E1D6] bg-[#F4F2EC] text-slate-400')"
                                            x-text="persenPangsa(row).toFixed(persenPangsa(row) > 0 && persenPangsa(row) < 10 ? 1 : 0) + '%'"></span>
                                    </td>
                                    <td class="py-3 pr-3">
                                        <div class="font-bold tabular text-[#0B1F42]" x-text="rasioProvinsi2024Label(row)"></div>
                                        <div class="mt-0.5 text-[10.5px] text-[#8B5E15]" x-text="'Kuota ' + fmt(row.total_kuota) + ' kursi'"></div>
                                    </td>
                                    <td class="py-3 pr-3">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10.5px] font-bold"
                                            :class="statusAmanProvinsi(row).kelas"
                                            x-text="statusAmanProvinsi(row).label"></span>
                                        <div class="mt-0.5 text-[10px] text-slate-500" x-text="statusAmanProvinsi(row).ket"></div>
                                    </td>
                                    <td class="py-3 text-right">
                                        <button type="button" @click.stop="filterDariPeta(row.provinsi)" class="font-semibold text-[#1D4ED8] hover:underline">Buka Formasi →</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    {{-- MODAL DETAIL FORMASI (SATU TAMPILAN LENGKAP — TANPA TAB) --}}
    <div x-show="modalDetail" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-3 backdrop-blur-xs sm:p-5" @click.self="modalDetail = false">
        <div x-show="modalDetail" x-transition class="flex max-h-[90vh] w-full max-w-3xl flex-col overflow-hidden rounded-[26px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-2xl">
            <div class="flex shrink-0 items-center justify-between gap-4 bg-gradient-to-r from-[#081733] via-[#0B1F42] to-[#173B7A] px-6 py-5 text-white">
                <div class="flex min-w-0 items-center gap-3">
                    <template x-if="detailData?.logo_url">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-[#FCFBF8] p-1.5 shadow-sm">
                            <img :src="detailData.logo_url" :alt="detailData.ins_nm" class="max-h-full max-w-full object-contain">
                        </div>
                    </template>
                    <div class="min-w-0">
                        <div class="truncate text-xs font-semibold text-amber-300" x-text="detailData?.ins_nm || 'Memuat...'"></div>
                        <h3 class="truncate font-display text-lg font-bold" x-text="detailData?.jp_nama || 'Detail Formasi'"></h3>
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    <a x-show="detailData?.portal_url" x-cloak :href="detailData?.portal_url" target="_blank" rel="noopener"
                        class="rounded-lg bg-white/15 px-3 py-1.5 text-xs font-semibold text-amber-200 hover:bg-white/25">Portal Resmi ↗</a>
                    <button type="button" @click="modalDetail = false" class="rounded-xl bg-white/15 p-2 hover:bg-white/25" aria-label="Tutup">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>
            </div>

            <div class="flex-1 space-y-5 overflow-y-auto p-6 text-xs">
                <div x-show="!detailData" class="py-12 text-center text-slate-600">Memuat informasi lengkap formasi...</div>

                <template x-if="detailData">
                    <div class="space-y-6">
                        {{-- 1. Ringkasan & Ambang Aman 2024 --}}
                        <section class="space-y-3">
                            <h4 class="font-display text-sm font-bold text-[#0B1F42]">Ringkasan &amp; Ambang Aman 2024</h4>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3">
                                    <div class="text-[11px] font-medium text-emerald-800">Ambang Aman 2024</div>
                                    <div class="mt-0.5 font-display text-xl font-bold tabular text-[#0B1F42]" x-text="detailData?.ambang_aman_2024?.ambang_aman || '-'"></div>
                                </div>
                                <div class="rounded-xl border border-amber-200 bg-[#FEF9EC] p-3">
                                    <div class="text-[11px] font-medium text-[#8B5E15]">Rasio Estimasi</div>
                                    <div class="mt-0.5 font-display text-base font-bold text-[#0B1F42]" x-text="detailData?.ambang_aman_2024?.rasio_label || '-'"></div>
                                </div>
                                <div class="rounded-xl border border-[#D9E4F5] bg-[#EEF3FB] p-3">
                                    <div class="text-[11px] font-medium text-[#1D4ED8]">Kuota / Batas SKB</div>
                                    <div class="mt-0.5 font-display text-base font-bold tabular text-[#0B1F42]" x-text="(detailData?.jml_formasi || 0) + ' / ' + ((detailData?.jml_formasi || 0) * 3)"></div>
                                </div>
                                <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC] p-3">
                                    <div class="text-[11px] font-medium text-slate-600">Gaji &amp; Usia</div>
                                    <div class="mt-0.5 text-[11px] font-bold text-[#0B1F42]" x-text="detailData?.rentang_gaji || '-'"></div>
                                    <div class="text-[10px] text-slate-600" x-text="detailData?.rentang_usia || ''"></div>
                                </div>
                            </div>
                            <p class="rounded-xl border border-[#C9D8EE] bg-[#EEF3FB]/60 p-3 text-[11px] text-[#0B1F42]" x-text="detailData?.ambang_aman_2024?.sumber_acuan"></p>
                            <template x-if="(detailData?.ambang_aman_2024?.red_flags || []).length > 0">
                                <div class="space-y-2">
                                    <div class="font-bold text-[#8B5E15]">Catatan Penting (Red-Flag Radar)</div>
                                    <template x-for="f in detailData.ambang_aman_2024.red_flags" :key="f.kode">
                                        <div class="rounded-xl border border-amber-300 bg-[#FEF9EC] p-3">
                                            <div class="font-bold text-[#78350F]" x-text="f.judul"></div>
                                            <div class="text-[11px] text-[#78350F]/90" x-text="f.keterangan"></div>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </section>

                        {{-- 2. Unit Penempatan, Pendidikan & Jobdesc --}}
                        <section class="space-y-3 border-t border-[#E6E1D6] pt-5">
                            <h4 class="font-display text-sm font-bold text-[#0B1F42]">Penempatan, Pendidikan &amp; Uraian Tugas</h4>
                            <div class="rounded-2xl border border-[#E6E1D6] bg-[#F8F7F4] p-4 space-y-3">
                                <div>
                                    <div class="font-bold text-[#0B1F42]">Unit Kerja &amp; Lokasi Penempatan</div>
                                    <p class="mt-0.5 leading-relaxed text-slate-700" x-text="detailData?.lokasi_nm || '-'"></p>
                                </div>
                                <div>
                                    <div class="font-bold text-[#0B1F42]">Kualifikasi Pendidikan</div>
                                    <p class="mt-0.5 leading-relaxed text-slate-700" x-text="detailData?.pendidikan_nm || '-'"></p>
                                </div>
                                <template x-if="detailData?.jobdesc">
                                    <div>
                                        <div class="font-bold text-[#0B1F42]">Uraian Tugas (Jobdesc)</div>
                                        <p class="mt-0.5 leading-relaxed text-slate-700" x-text="detailData.jobdesc"></p>
                                    </div>
                                </template>
                            </div>
                        </section>

                        {{-- 3. Checklist Persyaratan Dokumen --}}
                        <template x-if="(detailData?.persyaratan || []).length > 0">
                            <section class="space-y-3 border-t border-[#E6E1D6] pt-5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h4 class="font-display text-sm font-bold text-[#0B1F42]">
                                        Checklist Persyaratan Dokumen (<span x-text="detailData.persyaratan.length"></span>)
                                    </h4>
                                    <span x-show="detailData?.is_butuh_str" class="rounded-md bg-amber-100 px-2 py-0.5 text-[11px] font-bold text-[#8B5E15]">Wajib STR</span>
                                </div>
                                <ul class="space-y-2">
                                    <template x-for="(sy, idx) in detailData.persyaratan" :key="idx">
                                        <li class="flex items-start gap-2.5 rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] p-3">
                                            <span class="mt-0.5 flex h-4 w-4 shrink-0 items-center justify-center rounded-full"
                                                :class="sy.wajib ? 'bg-[#0B1F42] text-white' : 'bg-[#ECE8DE] text-slate-600'">✓</span>
                                            <span class="flex-1 leading-relaxed text-slate-700" x-text="sy.nama"></span>
                                            <span class="shrink-0 rounded px-2 py-0.5 text-[10px] font-bold"
                                                :class="sy.wajib ? 'bg-[#E8EFFA] text-[#1D4ED8]' : 'bg-[#F4F2EC] text-slate-600'"
                                                x-text="sy.wajib ? 'Wajib' : 'Opsional'"></span>
                                        </li>
                                    </template>
                                </ul>
                            </section>
                        </template>

                        {{-- 4. Peringkat & Sebaran Pesaing Live --}}
                        <section class="space-y-3 border-t border-[#E6E1D6] pt-5">
                            <h4 class="font-display text-sm font-bold text-[#0B1F42]">Peringkat &amp; Sebaran Pesaing Live</h4>
                            <div class="grid grid-cols-3 gap-2.5">
                                <div class="rounded-xl bg-[#EEF3FB] p-3">
                                    <div class="text-[#1D4ED8]">Jabatan Ini</div>
                                    <div class="mt-0.5 font-display text-xl font-bold tabular text-[#0B1F42]" x-text="detailData?.statistik_persaingan?.total_pemilih || 0"></div>
                                </div>
                                <div class="rounded-xl bg-[#F4F2EC] p-3">
                                    <div class="text-slate-600">Instansi Sama</div>
                                    <div class="mt-0.5 font-display text-xl font-bold tabular text-[#0B1F42]" x-text="detailData?.statistik_persaingan?.total_pemilih_instansi || 0"></div>
                                </div>
                                <div class="rounded-xl bg-[#FEF9EC] p-3">
                                    <div class="text-[#8B5E15]">Provinsi Sama</div>
                                    <div class="mt-0.5 font-display text-xl font-bold tabular text-[#0B1F42]" x-text="detailData?.statistik_persaingan?.total_pemilih_provinsi || 0"></div>
                                </div>
                            </div>
                            <p class="text-[11px] text-slate-600" x-text="detailData?.statistik_persaingan?.label_sumber_data"></p>
                            <div class="space-y-2" x-show="(detailData?.statistik_persaingan?.sebaran_provinsi || []).length > 0">
                                <template x-for="sp in (detailData?.statistik_persaingan?.sebaran_provinsi || [])" :key="sp.provinsi">
                                    <div>
                                        <div class="flex justify-between font-semibold text-[#0B1F42]">
                                            <span x-text="sp.provinsi"></span>
                                            <span x-text="sp.jumlah + ' orang (' + sp.persen + '%)'"></span>
                                        </div>
                                        <div class="mt-1 h-2 rounded-full bg-[#ECE8DE]">
                                            <div class="h-full rounded-full bg-[#1D4ED8]" :style="`width: ${Math.max(4, sp.persen)}%`"></div>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </section>

                        {{-- 5. Riwayat P/L 2024 & Perbandingan BKN 2026 --}}
                        <template x-if="detailData?.riwayat_2024 || detailData?.statistik_bkn_2026">
                            <section class="space-y-3 border-t border-[#E6E1D6] pt-5">
                                <h4 class="font-display text-sm font-bold text-[#0B1F42]">Data Historis P/L 2024 &amp; Perbandingan BKN 2026</h4>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    <template x-if="detailData?.riwayat_2024">
                                        <div class="rounded-xl border border-[#C9D8EE] bg-[#EEF3FB]/70 p-3.5">
                                            <div class="font-bold text-[#1D4ED8]" x-text="'Skor P/L 2024 — ' + (detailData.riwayat_2024.jabatan_acuan || '')"></div>
                                            <div class="mt-2 grid grid-cols-3 gap-2 text-center">
                                                <div class="rounded-lg bg-[#FCFBF8] p-2"><div class="text-[10px] text-slate-500">Terendah</div><div class="font-display text-base font-bold tabular text-[#0B1F42]" x-text="detailData.riwayat_2024.pl_terendah"></div></div>
                                                <div class="rounded-lg bg-[#FCFBF8] p-2"><div class="text-[10px] text-slate-500">Median</div><div class="font-display text-base font-bold tabular text-[#1D4ED8]" x-text="detailData.riwayat_2024.pl_median"></div></div>
                                                <div class="rounded-lg bg-[#FCFBF8] p-2"><div class="text-[10px] text-slate-500">Tertinggi</div><div class="font-display text-base font-bold tabular text-emerald-700" x-text="detailData.riwayat_2024.pl_tertinggi"></div></div>
                                            </div>
                                            <p class="mt-2 text-[10.5px] text-slate-600" x-text="detailData.riwayat_2024.sumber"></p>
                                        </div>
                                    </template>
                                    <template x-if="detailData?.statistik_bkn_2026">
                                        <div class="rounded-xl border border-[#E6D5B3] bg-[#FEF9EC] p-3.5">
                                            <div class="font-bold text-[#8B5E15]">Snapshot Kuota &amp; Rasio (2024 → 2026)</div>
                                            <dl class="mt-2 space-y-1 text-[11px]">
                                                <div class="flex justify-between"><dt class="text-slate-600">Kuota 2024</dt><dd class="font-bold tabular text-[#0B1F42]" x-text="detailData.statistik_bkn_2026.kuota_2024 ? fmt(detailData.statistik_bkn_2026.kuota_2024) + ' kursi' : '—'"></dd></div>
                                                <div class="flex justify-between"><dt class="text-slate-600">Kuota 2026 (SSCASN)</dt><dd class="font-bold tabular text-[#1D4ED8]" x-text="fmt(detailData.statistik_bkn_2026.kuota_2026 || 0) + ' kursi'"></dd></div>
                                                <div class="flex justify-between"><dt class="text-slate-600">Rasio BKN 2026</dt><dd class="font-bold tabular text-[#8B5E15]" x-text="detailData.statistik_bkn_2026.rasio_2026 ? '~1 : ' + Math.round(detailData.statistik_bkn_2026.rasio_2026) : 'Menunggu rilis akhir'"></dd></div>
                                                <div class="flex justify-between"><dt class="text-slate-600">Target Proyeksi 2027</dt><dd class="font-bold tabular text-emerald-700" x-text="detailData?.proyeksi_2027?.skor_target || '-'"></dd></div>
                                            </dl>
                                        </div>
                                    </template>
                                </div>
                            </section>
                        </template>

                        {{-- 6. Simulasi THP Real Masa CPNS vs Biaya Hidup BPS --}}
                        <template x-if="detailData?.simulasi_thp_bps">
                            <section class="space-y-3 border-t border-[#E6E1D6] pt-5">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h4 class="font-display text-sm font-bold text-[#0B1F42]">Simulasi THP Real Masa CPNS vs Biaya Hidup BPS</h4>
                                    <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 text-[10.5px] font-bold text-emerald-800" x-text="detailData.simulasi_thp_bps.status_kenyamanan"></span>
                                </div>
                                <div class="grid gap-3 sm:grid-cols-3">
                                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3">
                                        <div class="text-[10.5px] font-semibold text-emerald-800" x-text="'THP Masa CPNS (80% Gol. ' + detailData.simulasi_thp_bps.golongan + ')'"></div>
                                        <div class="mt-0.5 font-display text-lg font-bold tabular text-[#0B1F42]" x-text="'Rp' + fmt(detailData.simulasi_thp_bps.thp_cpns)"></div>
                                        <div class="text-[10px] text-slate-600" x-text="'PNS penuh: Rp' + fmt(detailData.simulasi_thp_bps.thp_pns_penuh)"></div>
                                    </div>
                                    <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC] p-3">
                                        <div class="text-[10.5px] font-semibold text-slate-600" x-text="'Biaya Hidup Lajang (' + detailData.simulasi_thp_bps.bps_provinsi + ')'"></div>
                                        <div class="mt-0.5 font-display text-lg font-bold tabular text-[#0B1F42]" x-text="'Rp' + fmt(detailData.simulasi_thp_bps.biaya_lajang_kota)"></div>
                                        <div class="text-[10px] text-slate-600" x-text="'BPS 2025: Rp' + fmt(detailData.simulasi_thp_bps.bps_2025) + ' · Est 2026: Rp' + fmt(detailData.simulasi_thp_bps.bps_estimasi_2026)"></div>
                                    </div>
                                    <div class="rounded-xl border p-3" :class="detailData.simulasi_thp_bps.surplus_cpns >= 0 ? 'border-[#C9D8EE] bg-[#EEF3FB]' : 'border-rose-200 bg-rose-50'">
                                        <div class="text-[10.5px] font-semibold" :class="detailData.simulasi_thp_bps.surplus_cpns >= 0 ? 'text-[#1D4ED8]' : 'text-rose-700'">Estimasi Sisa / Bulan</div>
                                        <div class="mt-0.5 font-display text-lg font-bold tabular" :class="detailData.simulasi_thp_bps.surplus_cpns >= 0 ? 'text-[#0B1F42]' : 'text-rose-800'" x-text="(detailData.simulasi_thp_bps.surplus_cpns >= 0 ? '+Rp' : '-Rp') + fmt(Math.abs(detailData.simulasi_thp_bps.surplus_cpns))"></div>
                                        <div class="text-[10px] text-slate-600" x-text="'Termasuk uang makan Rp' + fmt(detailData.simulasi_thp_bps.uang_makan_bulanan)"></div>
                                    </div>
                                </div>
                                <p class="text-[10.5px] text-slate-500" x-text="detailData.simulasi_thp_bps.regulasi_gapok + ' · ' + detailData.simulasi_thp_bps.perpres_tukin + ' · ' + detailData.simulasi_thp_bps.sumber_bps"></p>
                            </section>
                        </template>

                        {{-- 7. Kisi-kisi & Persiapan SKB Resmi PANRB B/5457 --}}
                        <section class="space-y-3 border-t border-[#E6E1D6] pt-5" x-show="detailData?.kisi_skb">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <h4 class="font-display text-sm font-bold text-[#0B1F42]">Kisi-kisi &amp; Persiapan SKB</h4>
                                <span class="rounded-md px-2 py-0.5 text-[10.5px] font-bold"
                                    :class="detailData?.kisi_skb?.skb_menggugurkan ? 'bg-rose-100 text-rose-800' : 'bg-emerald-100 text-emerald-800'"
                                    x-text="detailData?.kisi_skb?.format_skb_label || detailData?.kisi_skb?.bobot_label"></span>
                            </div>
                            <div class="rounded-xl bg-[#FEF9EC] p-3.5 text-[#78350F]" x-text="detailData?.kisi_skb?.ringkasan"></div>
                            <template x-if="detailData?.kisi_skb?.nomor_surat">
                                <div class="grid gap-3 rounded-xl border border-[#C9D8EE] bg-[#EEF3FB]/60 p-3.5 sm:grid-cols-2">
                                    <div>
                                        <div class="font-bold text-[#0B1F42]" x-text="'Kemampuan Umum (' + detailData.kisi_skb.nomor_surat + ')'"></div>
                                        <ul class="mt-1.5 space-y-1 text-[11px] text-slate-700">
                                            <template x-for="u in (detailData.kisi_skb.kemampuan_umum || [])" :key="u">
                                                <li class="flex items-start gap-1.5"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#1D4ED8]"></span><span x-text="u"></span></li>
                                            </template>
                                        </ul>
                                    </div>
                                    <div>
                                        <div class="font-bold text-[#0B1F42]">Kemampuan Khusus</div>
                                        <ul class="mt-1.5 space-y-1 text-[11px] text-slate-700">
                                            <template x-for="kh in (detailData.kisi_skb.kemampuan_khusus || [])" :key="kh">
                                                <li class="flex items-start gap-1.5"><span class="mt-1 h-1.5 w-1.5 shrink-0 rounded-full bg-[#D97706]"></span><span x-text="kh"></span></li>
                                            </template>
                                        </ul>
                                    </div>
                                </div>
                            </template>
                            <div class="space-y-2">
                                <template x-for="k in (detailData?.kisi_skb?.komponen || [])" :key="k.judul">
                                    <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC]/60 p-3">
                                        <div class="font-bold text-[#0B1F42]" x-text="k.judul"></div>
                                        <div class="mt-0.5 text-slate-600" x-text="k.keterangan"></div>
                                    </div>
                                </template>
                            </div>
                        </section>
                    </div>
                </template>
            </div>
        </div>
    </div>

    {{-- MODAL KOMPARATOR 3 FORMASI SIDE-BY-SIDE --}}
    <div x-show="modalKomparator" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs" @click.self="modalKomparator = false">
        <div class="flex max-h-[88vh] w-full max-w-5xl flex-col overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-2xl">
            <div class="flex items-center justify-between bg-[#0B1F42] px-6 py-4 text-white">
                <h3 class="font-display text-lg font-bold">Adu Formasi Side-by-Side (Maks. 3)</h3>
                <button type="button" @click="modalKomparator = false" class="rounded-lg bg-white/15 p-1.5 hover:bg-white/25" aria-label="Tutup">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>
            <div class="overflow-auto p-6">
                <div class="grid gap-4 md:grid-cols-3">
                    <template x-for="k in hasilKomparator" :key="k.id">
                        <div class="rounded-2xl border border-[#E6E1D6] bg-[#F4F2EC]/50 p-4 text-xs">
                            <div class="flex items-center gap-2.5">
                                <img :src="k.logo_url" :alt="k.ins_nm" class="h-9 w-9 rounded-lg bg-[#FCFBF8] object-contain p-1">
                                <div class="min-w-0">
                                    <div class="truncate text-[11px] font-semibold text-[#1D4ED8]" x-text="k.ins_nm"></div>
                                    <div class="truncate font-display text-sm font-bold text-[#0B1F42]" x-text="k.jp_nama"></div>
                                </div>
                            </div>
                            <dl class="mt-3 space-y-2 border-t border-[#E6E1D6] pt-3">
                                <div class="flex justify-between"><dt class="text-slate-500">Ambang Aman 2024</dt><dd class="font-bold tabular text-emerald-700" x-text="k.ambang_aman_2024?.ambang_aman"></dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">P/L 2024 (Min–Maks)</dt><dd class="font-bold tabular text-[#1D4ED8]" x-text="k.riwayat_2024 ? k.riwayat_2024.pl_terendah + '–' + k.riwayat_2024.pl_tertinggi : 'Estimasi'"></dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Kuota 2024 → 2026</dt><dd class="font-bold tabular text-[#0B1F42]" x-text="(k.statistik_bkn_2026?.kuota_2024 ? fmt(k.statistik_bkn_2026.kuota_2024) : '—') + ' → ' + (k.statistik_bkn_2026?.kuota_2026 ? fmt(k.statistik_bkn_2026.kuota_2026) : fmt(k.jml_formasi))"></dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Target Proyeksi 2027</dt><dd class="font-bold tabular text-[#1D4ED8]" x-text="k.proyeksi_2027?.skor_target || '-'"></dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Format SKB</dt><dd class="text-right font-bold" :class="k.skb_menggugurkan ? 'text-rose-700' : 'text-emerald-700'" x-text="k.format_skb_label || k.bobot_skb"></dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">THP CPNS vs BPS</dt><dd class="text-right font-bold tabular text-[#0B1F42]" x-text="k.simulasi_thp_bps ? 'Rp' + fmt(k.simulasi_thp_bps.thp_cpns) : k.rentang_gaji"></dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Rasio Estimasi</dt><dd class="font-bold text-[#8B5E15]" x-text="k.ambang_aman_2024?.rasio_label"></dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Kuota / SKB (3×)</dt><dd class="font-bold text-[#0B1F42]" x-text="k.jml_formasi + ' / ' + k.batas_skb"></dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Pemilih Live</dt><dd class="font-bold text-[#1D4ED8]" x-text="k.total_pemilih + ' orang'"></dd></div>
                                <div class="flex justify-between"><dt class="text-slate-500">Lokasi</dt><dd class="text-right font-medium text-[#0B1F42]" x-text="k.provinsi"></dd></div>
                            </dl>
                            <form method="POST" action="{{ route('dashboard.formasi') }}" class="mt-4">
                                @csrf
                                <input type="hidden" name="jalur_slug" :value="jalurSlug">
                                <input type="hidden" name="formasi_pilihan_id" :value="k.id">
                                <input type="hidden" name="kembali_ke" value="formasi">
                                <button type="submit" class="w-full rounded-xl bg-[#0B1F42] py-2 font-semibold text-white hover:bg-[#D97706]">Pilih Sebagai Target</button>
                            </form>
                        </div>
                    </template>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function halamanFormasi3d(cfg) {
    return {
        modalGantiFormasi: false,
        tampilkanDetailProvinsi: false,
        sudahMuatKatalog: false,
        jalurSlug: cfg.jalurTerkunci,
        formasiTerpilihId: cfg.formasiTerpilihId,
        instansiAktif: cfg.instansiAwal,
        cariInstansi: '',
        kataKunci: '',
        provinsiFilter: cfg.provinsiAwal || '',
        jenjangFilter: cfg.jenjangAwal || '',
        jurusanFilter: cfg.jurusanAwal || '',
        eksklusifJurusan: false,
        daftarInstansi: [],
        daftarProvinsi: [],
        hasilFormasi: [],
        totalFormasiMeta: 0,
        totalKuotaMeta: 0,
        memuatMeta: false,
        memuatFormasi: false,
        modalDetail: false,
        detailData: null,
        daftarBandingkan: [],
        modalKomparator: false,
        hasilKomparator: [],
        sebaranProvinsiData: cfg.sebaranAwal?.provinsi || [],
        petaSebaranMap: {},
        maksNilaiPeta: 1,
        totalPesertaJalur: Number(cfg.sebaranAwal?.total_peserta_jalur || 0),
        totalPesaingFormasi: Number(cfg.sebaranAwal?.total_pesaing_formasi || 0),
        totalPesaingInstansi: Number(cfg.sebaranAwal?.total_pesaing_instansi || 0),
        cacheDetailProvinsi: {},
        abortDetailProvinsi: null,
        tampilLabelPeta: true,
        wilayahAktifPeta: 'nasional',
        daftarWilayahPeta: [
            { kode: 'nasional', label: 'Nasional', zoom: 1, cx: 600, cy: 230 },
            { kode: 'sumatera', label: 'Sumatera', zoom: 1.9, cx: 185, cy: 175 },
            { kode: 'jawa', label: 'Jawa', zoom: 2.35, cx: 380, cy: 348 },
            { kode: 'bali_nusra', label: 'Bali-Nusra', zoom: 2.2, cx: 600, cy: 384 },
            { kode: 'kalimantan', label: 'Kalimantan', zoom: 2.0, cx: 500, cy: 175 },
            { kode: 'sulawesi', label: 'Sulawesi', zoom: 2.05, cx: 685, cy: 205 },
            { kode: 'maluku', label: 'Maluku', zoom: 2.1, cx: 870, cy: 195 },
            { kode: 'papua', label: 'Papua', zoom: 2.0, cx: 1065, cy: 255 },
        ],
        rotasiX: 55,
        zoomLevel: 1,
        panX: 0,
        panY: 0,
        sedangGeser: false,
        geserAwalX: 0,
        geserAwalY: 0,
        provinsiHover: null,
        provinsiTerpilihPeta: null,
        detailProvinsiRingkasan: { jumlah_formasi: 0, total_kuota: 0, jumlah_instansi: 0, jumlah_kabupaten: 0, jumlah_peserta: 0 },
        detailProvinsiInstansi: [],
        detailProvinsiKabupaten: [],
        detailProvinsiItems: [],
        detailProvinsiPagination: { current_page: 1, last_page: 1, total: 0, per_page: 24 },
        memuatDetailProvinsi: false,
        instansiDetailProvinsi: '',
        kabupatenDetailProvinsi: '',
        cariDetailProvinsi: '',
        cariProvinsiTabel: '',
        skorSimulasi: cfg.skorAwal || 390,
        qSimulasi: '',
        hasilSimulasi: [],
        tampilSimulasiRingkas: false,
        provinsiDomisili: cfg.provinsiAwal || '',
        skorTerbaikAsli: Number(cfg.skorTerbaikAsli || 0),
        skorAsliTersedia: Boolean(cfg.skorAsliTersedia),
        ambangAman2024: Number(cfg.ambangAman2024 || 390),
        targetSkd2027: Number(cfg.targetSkd2027 || 405),
        passingGradeMin2024: Number(cfg.passingGradeMin2024 || 311),
        skorMaks: Number(cfg.skorMaks || 550),
        kuotaFormasi: Number(cfg.kuotaFormasi || 0),
        rasioEstimasi2024: Number(cfg.rasioEstimasi2024 || 0),
        estimasiPelamar2024: Number(cfg.estimasiPelamar2024 || 0),
        subtesPg: Array.isArray(cfg.subtesPg) ? cfg.subtesPg : [],
        kalkSkd: Number(cfg.targetSkd2027 || cfg.skorAwal || 405),
        kalkSkb: 380,
        kalkSkdLawan: Number(cfg.ambangAman2024 || 400),
        kalkSkbLawan: 350,

        async init() {
            this.hitungIndeksSebaran();
            if (this.sebaranProvinsiData.length > 0 && !this.provinsiTerpilihPeta) {
                const target = (this.provinsiFilter && this.provinsiFilter !== 'Pusat / Nasional') ? this.provinsiFilter : 'Aceh';
                this.provinsiTerpilihPeta = this.dataProvinsiByNama(target);
            }
            // 0 AJAX request awal! Seluruh data Hero & Peta 3D pre-hydrated dari server
            this.$nextTick(() => window.renderLucideIcons && window.renderLucideIcons());
        },
        async muatKatalogJikaPerlu() {
            if (this.sudahMuatKatalog) return;
            this.sudahMuatKatalog = true;
            await Promise.all([this.muatMeta(), this.muatFormasi()]);
        },
        async bukaModalGantiFormasi() {
            this.modalGantiFormasi = true;
            await this.muatKatalogJikaPerlu();
            this.$nextTick(() => window.renderLucideIcons && window.renderLucideIcons());
        },
        fmt(n) {
            return new Intl.NumberFormat('id-ID').format(Number(n || 0));
        },
        nilaiPetaRow(r) {
            return Number(r?.jumlah_pesaing_formasi || 0);
        },
        hitungIndeksSebaran() {
            const map = {};
            let maks = 0;
            for (const r of this.sebaranProvinsiData) {
                const key = String(r.provinsi || '').toLowerCase().trim();
                map[key] = {
                    provinsi: r.provinsi,
                    region: r.region || 'Indonesia',
                    jumlah_formasi: Number(r.jumlah_formasi || 0),
                    total_kuota: Number(r.total_kuota || 0),
                    jumlah_instansi: Number(r.jumlah_instansi || 0),
                    jumlah_peserta: Number(r.jumlah_peserta || 0),
                    jumlah_pesaing_formasi: Number(r.jumlah_pesaing_formasi || 0),
                    jumlah_pesaing_instansi: Number(r.jumlah_pesaing_instansi || 0),
                };
                if (key !== 'pusat / nasional') {
                    const v = this.nilaiPetaRow(map[key]);
                    if (v > maks) maks = v;
                }
            }
            this.petaSebaranMap = map;
            this.maksNilaiPeta = Math.max(1, maks);
        },
        get instansiTerfilter() {
            const q = this.cariInstansi.trim().toLowerCase();
            if (!q) return this.daftarInstansi;
            return this.daftarInstansi.filter(i => i.nama.toLowerCase().includes(q));
        },
        dataProvinsiByNama(nama) {
            const key = String(nama || '').toLowerCase().trim();
            return this.petaSebaranMap[key] || {
                provinsi: nama,
                region: 'Indonesia',
                jumlah_formasi: 0,
                total_kuota: 0,
                jumlah_instansi: 0,
                jumlah_peserta: 0,
                jumlah_pesaing_formasi: 0,
                jumlah_pesaing_instansi: 0,
            };
        },
        warnaProvinsi(nama) {
            if (this.provinsiTerpilihPeta?.provinsi === nama) {
                return '#7DD3FC';
            }
            const p = this.dataProvinsiByNama(nama);
            const nilai = this.nilaiPetaRow(p);
            if (nilai <= 0) return '#1B355C';
            const rasio = Math.pow(nilai / this.maksNilaiPeta, 0.55);
            if (rasio >= 0.78) return '#7DD3FC';
            if (rasio >= 0.52) return '#38BDF8';
            if (rasio >= 0.28) return '#2563EB';
            return '#1D4ED8';
        },
        hoverProvinsiNama(nama) {
            this.provinsiHover = this.dataProvinsiByNama(nama);
        },
        angkaSingkatProvinsi(nama) {
            const p = this.dataProvinsiByNama(nama);
            const n = this.nilaiPetaRow(p);
            if (n >= 1000) return (n / 1000).toFixed(1).replace('.', ',') + 'rb';
            return String(n);
        },
        pilihProvinsiNama(nama) {
            this.provinsiTerpilihPeta = this.dataProvinsiByNama(nama);
            this.instansiDetailProvinsi = '';
            this.kabupatenDetailProvinsi = '';
            this.cariDetailProvinsi = '';
            if (this.tampilkanDetailProvinsi) {
                this.muatDetailProvinsi(1);
            }
        },
        async muatDetailProvinsi(page = 1) {
            const namaProvinsi = this.provinsiTerpilihPeta?.provinsi;
            if (!namaProvinsi) {
                this.detailProvinsiItems = [];
                return;
            }
            const cacheKey = `${namaProvinsi}|${this.instansiDetailProvinsi}|${this.kabupatenDetailProvinsi}|${this.cariDetailProvinsi}|${page}`;
            if (this.cacheDetailProvinsi[cacheKey]) {
                const cached = this.cacheDetailProvinsi[cacheKey];
                this.terapkanDetailProvinsi(cached);
                return;
            }
            if (this.abortDetailProvinsi) {
                this.abortDetailProvinsi.abort();
            }
            this.abortDetailProvinsi = new AbortController();
            this.memuatDetailProvinsi = true;
            try {
                const p = new URLSearchParams({
                    jalur: this.jalurSlug,
                    provinsi: namaProvinsi,
                    page: String(page),
                    per_page: '24',
                });
                if (this.instansiDetailProvinsi) p.set('instansi', this.instansiDetailProvinsi);
                if (this.kabupatenDetailProvinsi) p.set('kabupaten', this.kabupatenDetailProvinsi);
                if (this.cariDetailProvinsi) p.set('q', this.cariDetailProvinsi);
                const r = await fetch(`${cfg.apiProvinsiDetailUrl}?${p.toString()}`, { signal: this.abortDetailProvinsi.signal });
                const j = await r.json();
                if (j.success && j.data) {
                    this.cacheDetailProvinsi[cacheKey] = j.data;
                    this.terapkanDetailProvinsi(j.data);
                }
            } catch (err) {
                if (err?.name !== 'AbortError') {
                    this.detailProvinsiItems = [];
                }
            } finally {
                this.memuatDetailProvinsi = false;
                this.$nextTick(() => window.renderLucideIcons && window.renderLucideIcons());
            }
        },
        terapkanDetailProvinsi(data) {
            this.detailProvinsiRingkasan = data.ringkasan || this.detailProvinsiRingkasan;
            this.detailProvinsiInstansi = data.instansi || [];
            this.detailProvinsiKabupaten = data.kabupaten || [];
            this.detailProvinsiItems = data.items || [];
            this.detailProvinsiPagination = data.pagination || { current_page: 1, last_page: 1, total: 0, per_page: 24 };
            // Sinkronkan ringkasan jika provinsiTerpilihPeta belum sempat terisi
            if (this.provinsiTerpilihPeta && data.ringkasan && this.provinsiTerpilihPeta.provinsi === data.ringkasan.provinsi) {
                this.provinsiTerpilihPeta = {
                    ...this.provinsiTerpilihPeta,
                    region: data.ringkasan.region || this.provinsiTerpilihPeta.region,
                    jumlah_formasi: Number(data.ringkasan.jumlah_formasi || this.provinsiTerpilihPeta.jumlah_formasi || 0),
                    total_kuota: Number(data.ringkasan.total_kuota || this.provinsiTerpilihPeta.total_kuota || 0),
                    jumlah_instansi: Number(data.ringkasan.jumlah_instansi || this.provinsiTerpilihPeta.jumlah_instansi || 0),
                };
            }
        },
        pilihInstansiDetailProvinsi(nama, scrollKeBawah = false) {
            this.instansiDetailProvinsi = this.instansiDetailProvinsi === nama ? '' : nama;
            this.muatDetailProvinsi(1);
            if (scrollKeBawah) this.gulirKeDetailProvinsi();
        },
        resetFilterDetailProvinsi() {
            this.instansiDetailProvinsi = '';
            this.kabupatenDetailProvinsi = '';
            this.cariDetailProvinsi = '';
            this.muatDetailProvinsi(1);
        },
        gulirKeDetailProvinsi() {
            const el = document.getElementById('detail-formasi-provinsi');
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
        get maksKuotaTabel() {
            return Math.max(1, ...this.sebaranProvinsiData.map(r => Number(r.total_kuota || 0)));
        },
        fokusWilayahPeta(kode) {
            const w = this.daftarWilayahPeta.find(x => x.kode === kode);
            if (!w) return;
            this.wilayahAktifPeta = w.kode;
            this.zoomLevel = w.zoom;
            if (w.kode === 'nasional') {
                this.panX = 0;
                this.panY = 0;
                return;
            }
            const rect = this.$refs.panggungPeta;
            const boxW = rect && rect.clientWidth > 0 ? rect.clientWidth : 740;
            const boxH = boxW * (460 / 1200);
            const scaleTotal = w.zoom * 0.94;
            const cosTilt = Math.cos((Number(this.rotasiX || 55) * Math.PI) / 180);
            const rawX = (600 - w.cx) * (boxW / 1200) * scaleTotal;
            const rawY = (230 - w.cy) * (boxH / 460) * scaleTotal * Math.max(0.55, cosTilt);
            this.panX = Math.max(-540, Math.min(540, Math.round(rawX)));
            this.panY = Math.max(-280, Math.min(280, Math.round(rawY)));
        },
        fokusProvinsiDariTabel(nama) {
            this.pilihProvinsiNama(nama);
            const el = document.getElementById('kanvas-peta-3d');
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
        },
        zoomPeta(delta) {
            const baru = Math.max(1, Math.min(3, Math.round((this.zoomLevel + delta) * 100) / 100));
            this.zoomLevel = baru;
            if (baru === 1) {
                this.panX = 0;
                this.panY = 0;
            }
        },
        resetPeta3d() {
            this.rotasiX = 55;
            this.zoomLevel = 1;
            this.panX = 0;
            this.panY = 0;
            this.wilayahAktifPeta = 'nasional';
        },
        mulaiGeserPeta(ev) {
            if (this.zoomLevel <= 1) return;
            this.sedangGeser = true;
            this.geserAwalX = ev.clientX - this.panX;
            this.geserAwalY = ev.clientY - this.panY;
        },
        geserPeta(ev) {
            if (!this.sedangGeser) return;
            this.panX = Math.max(-540, Math.min(540, ev.clientX - this.geserAwalX));
            this.panY = Math.max(-280, Math.min(280, ev.clientY - this.geserAwalY));
        },
        selesaiGeserPeta() {
            this.sedangGeser = false;
        },
        get provinsiTabelTerfilter() {
            const q = this.cariProvinsiTabel.trim().toLowerCase();
            const list = [...this.sebaranProvinsiData];
            list.sort((a, b) => (Number(b.jumlah_pesaing_formasi || 0) - Number(a.jumlah_pesaing_formasi || 0)) || (Number(b.total_kuota || 0) - Number(a.total_kuota || 0)));
            return q ? list.filter(r => r.provinsi.toLowerCase().includes(q)) : list;
        },
        geserSlider(px) {
            if (this.$refs.sliderInstansi) this.$refs.sliderInstansi.scrollLeft += px;
        },
        async muatMeta() {
            this.memuatMeta = true;
            try {
                const r = await fetch(`${cfg.apiMetaUrl}?jalur=${encodeURIComponent(this.jalurSlug)}`);
                const j = await r.json();
                if (j.success && j.data) {
                    this.daftarInstansi = j.data.instansi || [];
                    this.daftarProvinsi = j.data.provinsi || [];
                    this.totalFormasiMeta = j.data.total_formasi || 0;
                    this.totalKuotaMeta = j.data.total_kuota || 0;
                }
            } finally {
                this.memuatMeta = false;
            }
        },
        async muatFormasi() {
            this.memuatFormasi = true;
            try {
                const p = new URLSearchParams({
                    jalur: this.jalurSlug,
                    include_meta: '0',
                    limit: '30',
                });
                if (this.instansiAktif) p.set('instansi', this.instansiAktif);
                if (this.kataKunci) p.set('q', this.kataKunci);
                if (this.provinsiFilter) p.set('provinsi', this.provinsiFilter);
                if (this.jenjangFilter) p.set('jenjang', this.jenjangFilter);
                if (this.jurusanFilter) p.set('jurusan', this.jurusanFilter);
                if (this.eksklusifJurusan) p.set('eksklusif_jurusan', '1');
                const r = await fetch(`${cfg.apiFormasiUrl}?${p.toString()}`);
                const j = await r.json();
                this.hasilFormasi = j.data || [];
            } finally {
                this.memuatFormasi = false;
                this.$nextTick(() => window.renderLucideIcons && window.renderLucideIcons());
            }
        },
        async muatSebaran() {
            try {
                const fParam = this.formasiTerpilihId ? `&formasi_id=${encodeURIComponent(String(this.formasiTerpilihId))}` : '';
                const r = await fetch(`${cfg.apiSebaranUrl}?jalur=${encodeURIComponent(this.jalurSlug)}${fParam}`);
                const j = await r.json();
                if (j.success && j.data) {
                    this.sebaranProvinsiData = j.data.provinsi || [];
                    this.totalPesertaJalur = Number(j.data.total_peserta_jalur || 0);
                    this.totalPesaingFormasi = Number(j.data.total_pesaing_formasi || 0);
                    this.totalPesaingInstansi = Number(j.data.total_pesaing_instansi || 0);
                    this.hitungIndeksSebaran();
                    const namaAktif = this.provinsiTerpilihPeta?.provinsi || ((this.provinsiFilter && this.provinsiFilter !== 'Pusat / Nasional') ? this.provinsiFilter : 'Aceh');
                    this.provinsiTerpilihPeta = this.dataProvinsiByNama(namaAktif);
                    this.muatDetailProvinsi(1);
                }
            } catch (err) {
                // Tetap gunakan data pre-hydrated server bila jaringan sementara lambat
            }
        },
        pilihProvinsiPeta(titik) {
            this.provinsiTerpilihPeta = titik;
            this.instansiDetailProvinsi = '';
            this.kabupatenDetailProvinsi = '';
            this.cariDetailProvinsi = '';
            this.muatDetailProvinsi(1);
        },
        filterDariPeta(namaProvinsi) {
            this.provinsiFilter = namaProvinsi;
            this.instansiAktif = '';
            this.modalGantiFormasi = true;
            this.sudahMuatKatalog = true;
            this.muatFormasi();
            if (this.daftarInstansi.length === 0) this.muatMeta();
        },
        resetFilter() {
            this.instansiAktif = '';
            this.kataKunci = '';
            this.provinsiFilter = '';
            this.jenjangFilter = '';
            this.jurusanFilter = '';
            this.eksklusifJurusan = false;
            this.muatFormasi();
        },
        async bukaDetail(id) {
            this.modalDetail = true;
            this.detailData = null;
            const r = await fetch(`${cfg.apiDetailBaseUrl}/${id}`);
            const j = await r.json();
            if (j.success && j.data) this.detailData = j.data;
        },
        toggleBandingkan(id) {
            if (this.daftarBandingkan.includes(id)) {
                this.daftarBandingkan = this.daftarBandingkan.filter(x => x !== id);
            } else if (this.daftarBandingkan.length < 3) {
                this.daftarBandingkan.push(id);
            } else if (window.JebolinModal) {
                window.JebolinModal.toastGalat('Maksimal 3 formasi dapat dibandingkan sekaligus.');
            }
        },
        async bukaKomparator() {
            if (this.daftarBandingkan.length === 0) return;
            const r = await fetch(`${cfg.apiBandingkanUrl}?ids=${this.daftarBandingkan.join(',')}`);
            const j = await r.json();
            if (j.success) {
                this.hasilKomparator = j.data || [];
                this.modalKomparator = true;
            }
        },
        async jalankanSimulasi() {
            const p = new URLSearchParams({ jalur: this.jalurSlug, skor: String(this.skorSimulasi || 0), limit: '12' });
            if (this.qSimulasi) p.set('q', this.qSimulasi);
            const r = await fetch(`${cfg.apiSimulasiUrl}?${p.toString()}`);
            const j = await r.json();
            this.hasilSimulasi = j.data || [];
        },
        nilaiAkhirKamu() {
            const maks = this.skorMaks || 550;
            return ((Math.min(maks, Math.max(0, Number(this.kalkSkd || 0))) / maks) * 40) + ((Math.min(500, Math.max(0, Number(this.kalkSkb || 0))) / 500) * 60);
        },
        nilaiAkhirLawan() {
            const maks = this.skorMaks || 550;
            return ((Math.min(maks, Math.max(0, Number(this.kalkSkdLawan || 0))) / maks) * 40) + ((Math.min(500, Math.max(0, Number(this.kalkSkbLawan || 0))) / 500) * 60);
        },
        skbMinimalMenyalip() {
            const skdKamu = (Math.min(this.skorMaks || 550, Math.max(0, Number(this.kalkSkd || 0))) / (this.skorMaks || 550)) * 40;
            const butuh = ((this.nilaiAkhirLawan() - skdKamu) / 60) * 500;
            return Math.min(500, Math.max(0, Math.ceil(butuh)));
        },
        statusTargetSkd() {
            const skor = Math.max(0, Number(this.kalkSkd || 0));
            const diffAman = Math.round(skor - this.ambangAman2024);
            if (skor >= this.targetSkd2027) {
                return {
                    judul: 'Status Target',
                    angka: diffAman >= 0 ? '+' + diffAman + ' poin' : String(diffAman),
                    pill: 'Zona Aman',
                    badge: 'bg-emerald-100 text-emerald-800',
                    kelasBox: 'border-emerald-300/40 bg-emerald-500/20',
                    kelasLabel: 'text-emerald-200',
                };
            }
            if (skor >= this.ambangAman2024) {
                return {
                    judul: 'Status Target',
                    angka: '+' + diffAman + ' aman',
                    pill: 'Zona Lolos SKB',
                    badge: 'bg-amber-100 text-[#8B5E15]',
                    kelasBox: 'border-amber-300/40 bg-amber-500/20',
                    kelasLabel: 'text-amber-200',
                };
            }
            if (skor >= this.passingGradeMin2024) {
                const kurang = Math.max(1, Math.ceil(this.ambangAman2024 - skor));
                return {
                    judul: 'Perlu Kejar',
                    angka: '+' + kurang + ' poin',
                    pill: 'Lulus PG · Belum Aman',
                    badge: 'bg-amber-100 text-[#8B5E15]',
                    kelasBox: 'border-amber-300/40 bg-amber-500/20',
                    kelasLabel: 'text-amber-200',
                };
            }
            const kurangPg = Math.max(1, Math.ceil(this.passingGradeMin2024 - skor));
            return {
                judul: 'Kejar PG Min.',
                angka: '+' + kurangPg + ' poin',
                pill: 'Belum Lulus PG',
                badge: 'bg-rose-100 text-rose-700',
                kelasBox: 'border-rose-300/40 bg-rose-500/20',
                kelasLabel: 'text-rose-200',
            };
        },
        rekomendasiSubtes(totalTarget) {
            const list = this.subtesPg.length > 0 ? this.subtesPg : [
                { kode: 'TWK', pg: 65, maks: 150 },
                { kode: 'TIU', pg: 80, maks: 175 },
                { kode: 'TKP', pg: 166, maks: 225 },
            ];
            const totalMaks = list.reduce((s, x) => s + Number(x.maks || 100), 0) || 550;
            const totalPg = list.reduce((s, x) => s + Number(x.pg || 0), 0);
            const target = Math.max(0, Math.min(totalMaks, Math.round(Number(totalTarget || 0))));
            const excess = target - totalPg;
            const totalHeadroom = list.reduce((s, x) => s + Math.max(1, Number(x.maks || 100) - Number(x.pg || 0)), 0);
            let sisa = target;
            return list.map((x, idx) => {
                const pg = Number(x.pg || 0);
                const maks = Number(x.maks || 100);
                let val;
                if (idx === list.length - 1) {
                    val = Math.max(0, Math.min(maks, sisa));
                } else if (excess >= 0) {
                    const share = (maks - pg) / Math.max(1, totalHeadroom);
                    val = Math.min(maks, Math.round(pg + excess * share));
                } else {
                    const share = pg / Math.max(1, totalPg);
                    val = Math.max(0, Math.round(target * share));
                }
                sisa -= val;
                return { kode: x.kode, pg, maks, target: val };
            });
        },
        persenPangsa(row) {
            const total = Number(this.totalPesaingFormasi || 0);
            const n = Number(row?.jumlah_pesaing_formasi || 0);
            if (total <= 0 || n <= 0) return 0;
            return Math.round((n / total) * 1000) / 10;
        },
        rasioProvinsi2024Label(row) {
            const kuota = Number(row?.total_kuota || 0);
            const base = this.rasioEstimasi2024 > 0 ? this.rasioEstimasi2024 : 20;
            const pesaingProv = Number(row?.jumlah_pesaing_formasi || 0);
            if (kuota <= 0) return '—';
            if (this.kuotaFormasi > 0 && pesaingProv > 0) {
                const estProv = Math.max(base, Math.round(base * (1 + (this.persenPangsa(row) / 100) * 0.35)));
                return '~1 : ' + estProv;
            }
            return '~1 : ' + base;
        },
        statusAmanProvinsi(row) {
            const skorUji = this.skorAsliTersedia ? this.skorTerbaikAsli : Number(this.kalkSkd || 0);
            const pangsa = this.persenPangsa(row);
            const tambahanPadat = pangsa >= 25 ? 8 : (pangsa >= 10 ? 4 : 0);
            const ambangLokal = this.ambangAman2024 + tambahanPadat;
            const selisih = Math.round(skorUji - ambangLokal);
            const basis = this.skorAsliTersedia ? 'vs skor terbaik' : 'simulasi target';
            if (selisih >= 0) {
                return {
                    label: 'Aman (+' + selisih + ')',
                    kelas: 'bg-emerald-100 text-emerald-800',
                    ket: 'Target lokal ' + ambangLokal + ' · ' + basis,
                };
            }
            if (skorUji >= this.passingGradeMin2024) {
                return {
                    label: 'Kejar +' + Math.abs(selisih),
                    kelas: 'bg-amber-100 text-[#8B5E15]',
                    ket: 'Target lokal ' + ambangLokal + ' · ' + basis,
                };
            }
            return {
                label: 'Belum PG (' + selisih + ')',
                kelas: 'bg-rose-100 text-rose-700',
                ket: 'PG min. ' + this.passingGradeMin2024 + ' · ' + basis,
            };
        }
    };
}
</script>
@endsection
