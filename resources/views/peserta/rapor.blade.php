@extends('layouts.dashboard')

@section('judul', 'Rapor - '.$sesi->paketTryout->judul)
@section('judul_halaman', 'Rapor - '.$sesi->paketTryout->judul)

@section('konten')
@php
    $skorTampil = rtrim(rtrim(number_format($sesi->total_skor, 1, '.', ''), '0'), '.');
    $maksTampil = rtrim(rtrim(number_format($sesi->skor_maksimal, 1, '.', ''), '0'), '.');
    $statusPg = $sesi->lulus_ambang_batas ? 'Lulus Passing Grade' : 'Belum Lulus PG';
    $p3 = $peringkatTigaLapis;

    $hitungPersenRank = static function (?int $rank, int $total): int {
        if (! $rank || $total <= 0) {
            return 0;
        }

        return (int) max(8, min(100, round((($total - $rank + 1) / $total) * 100)));
    };

    $persenFormasi = $hitungPersenRank($p3['peringkat_formasi'] ?? null, (int) ($p3['total_formasi'] ?? 0));
    $persenProvinsi = $hitungPersenRank($p3['peringkat_provinsi'] ?? null, (int) ($p3['total_provinsi'] ?? 0));
    $persenNasional = $hitungPersenRank($p3['peringkat_indonesia'] ?? null, (int) ($p3['total_indonesia'] ?? 0));
@endphp

<div x-data="raporRingkas({
    subBrand: @js($jalur->nama_sub_brand),
    jalurLabel: @js($jalur->label),
    paketJudul: @js($sesi->paketTryout->judul),
    namaPeserta: @js($sesi->user?->name ?? 'Peserta'),
    instansi: @js($sesi->formasiSeleksi?->nama_instansi ?? 'Target Umum'),
    jabatan: @js($sesi->formasiSeleksi?->nama_jabatan ?? ''),
    tanggalSelesai: @js($sesi->selesai_pada?->translatedFormat('d M Y, H:i') ?? now()->translatedFormat('d M Y, H:i')),
    skor: @js($skorTampil),
    maks: @js($maksTampil),
    benar: {{ (int) $ringkasanEvaluasi['benar'] }},
    salah: {{ (int) $ringkasanEvaluasi['salah'] }},
    terjawab: {{ (int) $ringkasanEvaluasi['terjawab'] }},
    totalPaket: {{ (int) $ringkasanEvaluasi['total_paket'] }},
    statusPg: @js($statusPg),
    lulusPg: {{ $sesi->lulus_ambang_batas ? 'true' : 'false' }},
    persentil: {{ (int) $sesi->persentil_nasional }},
    rankFormasi: @js($p3['peringkat_formasi'] ? '#'.$p3['peringkat_formasi'].' / '.$p3['total_formasi'] : '-'),
    rankProvinsi: @js($p3['peringkat_provinsi'] ? '#'.$p3['peringkat_provinsi'].' / '.$p3['total_provinsi'] : '-'),
    namaProvinsi: @js($p3['nama_provinsi']),
    rankNasional: @js($p3['peringkat_indonesia'] ? '#'.$p3['peringkat_indonesia'].' / '.$p3['total_indonesia'] : '-'),
    kodeVerifikasi: @js($sesi->kode_verifikasi ?? ''),
    urlVerifikasi: @js($sesi->kode_verifikasi ? route('verifikasi.rapor', $sesi->kode_verifikasi) : ''),
    subtes: @js(is_array($rekapSubtes) ? array_values($rekapSubtes) : []),
    sesiId: {{ $sesi->id }}
})" @keydown.escape.window="modalCetak = false" class="space-y-6">

    {{-- HERO SERAGAM DASHBOARD (Bersih tanpa pill status/integritas/verifikasi) --}}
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
                    <a href="{{ route('peserta.riwayat.index') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-200 transition hover:text-amber-200">
                        <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                        <span>Semua Rapor</span>
                    </a>
                    <h1 class="mt-2 font-display text-2xl font-bold leading-tight tracking-tight text-white sm:text-[2rem]">
                        Rapor - {{ $sesi->paketTryout->judul }}
                    </h1>
                    <p class="mt-1.5 text-sm leading-relaxed text-sky-100/90">
                        Selesai {{ $sesi->selesai_pada?->translatedFormat('d M Y, H:i') }} WIB
                        @if ($sesi->formasiSeleksi)
                            · <strong class="text-white">{{ $sesi->formasiSeleksi->nama_instansi }}</strong>
                        @endif
                    </p>
                </div>

                <div class="relative flex shrink-0 flex-wrap items-center gap-2.5">
                    <a href="{{ route('peserta.materi.pembahasan', $sesi) }}"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#D97706] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#B45309]">
                        <i data-lucide="book-open" class="h-4 w-4"></i>
                        <span>Ngulik Soal di Materi</span>
                    </a>
                    <button type="button" @click="bukaModalCetak()"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#FCFBF8] px-5 text-sm font-semibold text-[#0B1F42] shadow-sm transition hover:bg-[#F4F2EC]">
                        <i data-lucide="printer" class="h-4 w-4 text-[#1D4ED8]"></i>
                        <span>Cetak Rapor</span>
                    </button>
                </div>
            </div>

            {{-- 4 KPI Utama: Soal Terjawab · Benar · Salah · Skor --}}
            <div class="relative mt-6 grid grid-cols-2 gap-3 border-t border-white/15 pt-5 lg:grid-cols-4">
                <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3.5">
                    <div class="text-[11px] font-medium text-sky-200">Soal Terjawab</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">
                        {{ $ringkasanEvaluasi['terjawab'] }}/{{ $ringkasanEvaluasi['total_paket'] }}
                    </div>
                </div>
                <div class="rounded-2xl border border-emerald-300/35 bg-emerald-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-emerald-200">Benar</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">
                        {{ $ringkasanEvaluasi['benar'] }}
                    </div>
                </div>
                <div class="rounded-2xl border border-rose-300/35 bg-rose-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-rose-200">Salah</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">
                        {{ $ringkasanEvaluasi['salah'] }}
                    </div>
                </div>
                <div class="rounded-2xl border border-amber-300/35 bg-amber-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-amber-200">Skor</div>
                    <div class="mt-1 flex items-baseline gap-1.5">
                        <span class="font-display text-2xl font-bold tabular text-white">{{ $skorTampil }}</span>
                        <span class="text-xs font-medium text-amber-100/80">/ {{ $maksTampil }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- RINCIAN BENAR / SALAH / KOSONG PER SUBTES (TWK · TIU · TKP) --}}
    @if (! empty($rekapSubtes))
        <section class="space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-display text-lg font-bold text-[#0B1F42] sm:text-xl">Rincian Hasil per Subtes</h2>
                    <p class="mt-0.5 text-xs text-slate-600">Jumlah jawaban benar, salah, dan kosong untuk masing-masing subtes tryout ini.</p>
                </div>
                <a href="{{ route('peserta.materi.pembahasan', $sesi) }}" class="text-xs font-bold text-[#1D4ED8] hover:underline">
                    Buka Semua Pembahasan di Materi →
                </a>
            </div>

            <div class="grid gap-4 md:grid-cols-3">
                @foreach ($rekapSubtes as $sub)
                    <article class="flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#DDD6C7] bg-[#FCFBF8] shadow-xs transition hover:-translate-y-0.5 hover:border-[#1D4ED8]/50 hover:shadow-md">
                        <div class="h-1.5 w-full {{ ($sub['lulus_pg'] ?? false) ? 'bg-gradient-to-r from-emerald-500 to-emerald-600' : 'bg-gradient-to-r from-[#0B1F42] via-[#1D4ED8] to-[#D97706]' }}"></div>
                        <div class="p-5 sm:p-6">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h3 class="font-display text-lg font-bold text-[#0B1F42]">{{ $sub['kode'] }}</h3>
                                    <p class="truncate text-xs text-slate-500">{{ $sub['nama'] }}</p>
                                </div>
                                <div class="shrink-0 rounded-xl bg-[#0B1F42] px-3 py-1.5 text-right text-white">
                                    <div class="font-display text-base font-bold tabular leading-none">
                                        {{ rtrim(rtrim(number_format((float) $sub['skor'], 1, '.', ''), '0'), '.') }}
                                    </div>
                                    <div class="mt-0.5 text-[10px] tabular text-sky-200">
                                        / {{ rtrim(rtrim(number_format((float) $sub['maks'], 1, '.', ''), '0'), '.') }}
                                    </div>
                                </div>
                            </div>

                            <div class="mt-4 grid grid-cols-3 gap-2 text-center text-xs">
                                <div class="rounded-xl border border-emerald-200 bg-emerald-50/80 p-3">
                                    <div class="text-[10.5px] font-semibold text-emerald-800">Benar</div>
                                    <div class="mt-0.5 font-display text-xl font-bold tabular text-emerald-900">{{ $sub['benar'] }}</div>
                                </div>
                                <div class="rounded-xl border border-rose-200 bg-rose-50/80 p-3">
                                    <div class="text-[10.5px] font-semibold text-rose-800">Salah</div>
                                    <div class="mt-0.5 font-display text-xl font-bold tabular text-rose-900">{{ $sub['salah'] }}</div>
                                </div>
                                <div class="rounded-xl border border-amber-200 bg-[#FEF9EC] p-3">
                                    <div class="text-[10.5px] font-semibold text-[#8B5E15]">Kosong</div>
                                    <div class="mt-0.5 font-display text-xl font-bold tabular text-[#0B1F42]">{{ $sub['kosong'] }}</div>
                                </div>
                            </div>

                            <div class="mt-4">
                                <div class="flex items-center justify-between text-[11px] font-semibold text-slate-600">
                                    <span>Akurasi {{ $sub['kode'] }}</span>
                                    <span class="tabular text-[#0B1F42]">{{ $sub['akurasi_persen'] }}% ({{ $sub['benar'] }}/{{ $sub['total_soal'] }})</span>
                                </div>
                                <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                                    <div class="h-full rounded-full {{ ($sub['lulus_pg'] ?? false) ? 'bg-emerald-600' : 'bg-[#1D4ED8]' }}"
                                        style="width: {{ max(4, $sub['akurasi_persen']) }}%"></div>
                                </div>
                            </div>

                            <a href="{{ route('peserta.materi.pembahasan', ['sesi' => $sesi, 'subtes' => $sub['kode']]) }}"
                                class="mt-4 inline-flex w-full items-center justify-center gap-1.5 rounded-xl border border-[#C9D8EE] bg-[#EEF3FB] py-2.5 text-xs font-bold text-[#0B1F42] transition hover:border-[#1D4ED8] hover:bg-[#1D4ED8] hover:text-white">
                                <span>Ngulik Soal {{ $sub['kode'] }}</span>
                                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- POSISI PERINGKAT 3 LAPIS (Full-Width Upgrade) --}}
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-display text-lg font-bold text-[#0B1F42] sm:text-xl">Posisi Peringkat 3 Lapis</h2>
                <p class="mt-0.5 text-xs text-slate-600">Perbandingan skormu terhadap sesama pemilih formasi, provinsi, dan seluruh peserta sesi bersih.</p>
            </div>
            <a href="{{ route('peserta.formasi.index') }}" class="text-xs font-bold text-[#1D4ED8] hover:underline">
                Lihat Peta &amp; Pesaing Formasi →
            </a>
        </div>

        <div class="grid gap-4 md:grid-cols-3">
            {{-- 1. Peringkat Formasi --}}
            <article class="flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#E6C98E] bg-[#FCFBF8] shadow-xs transition hover:-translate-y-0.5 hover:border-[#C27803] hover:shadow-md">
                <div class="h-1.5 w-full bg-gradient-to-r from-[#C27803] to-[#F59E0B]"></div>
                <div class="flex flex-1 flex-col justify-between p-5 sm:p-6">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#FEF9EC] text-[#C27803] ring-1 ring-amber-200">
                                <i data-lucide="target" class="h-5 w-5"></i>
                            </span>
                            <span class="rounded-full bg-[#FEF9EC] px-2.5 py-1 text-[11px] font-semibold text-[#8B5E15] ring-1 ring-amber-200">
                                Saingan Langsung
                            </span>
                        </div>

                        <div class="mt-4 text-xs font-semibold text-[#8B5E15]">Peringkat Formasi</div>
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span class="font-display text-3xl font-bold tabular text-[#0B1F42]">
                                {{ $p3['peringkat_formasi'] ? '#'.$p3['peringkat_formasi'] : '-' }}
                            </span>
                            @if ($p3['peringkat_formasi'])
                                <span class="text-xs font-semibold tabular text-slate-500">/ {{ $p3['total_formasi'] }} peserta</span>
                            @endif
                        </div>

                        <div class="mt-4">
                            <div class="flex items-center justify-between text-[11px] font-semibold text-slate-600">
                                <span>Posisi Relatif</span>
                                <span class="tabular text-[#8B5E15]">{{ $p3['peringkat_formasi'] ? $persenFormasi.'%' : '—' }}</span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#C27803] to-[#F59E0B]" style="width: {{ $persenFormasi }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 border-t border-[#EDE8DC] pt-3 text-xs text-slate-600">
                        <div class="truncate font-semibold text-[#0B1F42]">{{ $sesi->formasiSeleksi?->nama_instansi ?? 'Belum memilih formasi' }}</div>
                        @if ($sesi->formasiSeleksi?->nama_jabatan)
                            <div class="mt-0.5 truncate text-[11px] text-slate-500">{{ $sesi->formasiSeleksi->nama_jabatan }}</div>
                        @endif
                    </div>
                </div>
            </article>

            {{-- 2. Peringkat Provinsi --}}
            <article class="flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#C9D8EE] bg-[#FCFBF8] shadow-xs transition hover:-translate-y-0.5 hover:border-[#1D4ED8] hover:shadow-md">
                <div class="h-1.5 w-full bg-gradient-to-r from-[#1D4ED8] to-[#38BDF8]"></div>
                <div class="flex flex-1 flex-col justify-between p-5 sm:p-6">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#EEF3FB] text-[#1D4ED8] ring-1 ring-[#C9D8EE]">
                                <i data-lucide="map-pin" class="h-5 w-5"></i>
                            </span>
                            <span class="rounded-full bg-[#EEF3FB] px-2.5 py-1 text-[11px] font-semibold text-[#1D4ED8] ring-1 ring-[#C9D8EE]">
                                Skala Regional
                            </span>
                        </div>

                        <div class="mt-4 text-xs font-semibold text-[#1D4ED8]">Peringkat Provinsi</div>
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span class="font-display text-3xl font-bold tabular text-[#0B1F42]">
                                {{ $p3['peringkat_provinsi'] ? '#'.$p3['peringkat_provinsi'] : '-' }}
                            </span>
                            @if ($p3['peringkat_provinsi'])
                                <span class="text-xs font-semibold tabular text-slate-500">/ {{ $p3['total_provinsi'] }} peserta</span>
                            @endif
                        </div>

                        <div class="mt-4">
                            <div class="flex items-center justify-between text-[11px] font-semibold text-slate-600">
                                <span>Posisi Relatif</span>
                                <span class="tabular text-[#1D4ED8]">{{ $p3['peringkat_provinsi'] ? $persenProvinsi.'%' : '—' }}</span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#1D4ED8] to-[#38BDF8]" style="width: {{ $persenProvinsi }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 border-t border-[#EDE8DC] pt-3 text-xs text-slate-600">
                        <div class="truncate font-semibold text-[#0B1F42]">{{ $p3['nama_provinsi'] }}</div>
                        <div class="mt-0.5 truncate text-[11px] text-slate-500">Wilayah {{ $p3['nama_regional'] }}</div>
                    </div>
                </div>
            </article>

            {{-- 3. Peringkat Nasional --}}
            <article class="flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#DDD6C7] bg-[#FCFBF8] shadow-xs transition hover:-translate-y-0.5 hover:border-[#0B1F42] hover:shadow-md">
                <div class="h-1.5 w-full bg-gradient-to-r from-[#081733] via-[#0E2759] to-[#1D4ED8]"></div>
                <div class="flex flex-1 flex-col justify-between p-5 sm:p-6">
                    <div>
                        <div class="flex items-center justify-between gap-2">
                            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-[#0B1F42] text-amber-300">
                                <i data-lucide="globe" class="h-5 w-5"></i>
                            </span>
                            <span class="rounded-full bg-[#F4F2EC] px-2.5 py-1 text-[11px] font-semibold text-[#0B1F42] ring-1 ring-[#DDD6C7]">
                                Skala Indonesia
                            </span>
                        </div>

                        <div class="mt-4 text-xs font-semibold text-slate-600">Peringkat Nasional</div>
                        <div class="mt-1 flex items-baseline gap-1.5">
                            <span class="font-display text-3xl font-bold tabular text-[#0B1F42]">
                                {{ $p3['peringkat_indonesia'] ? '#'.$p3['peringkat_indonesia'] : '-' }}
                            </span>
                            @if ($p3['peringkat_indonesia'])
                                <span class="text-xs font-semibold tabular text-slate-500">/ {{ $p3['total_indonesia'] }} peserta</span>
                            @endif
                        </div>

                        <div class="mt-4">
                            <div class="flex items-center justify-between text-[11px] font-semibold text-slate-600">
                                <span>Persentil Nasional</span>
                                <span class="tabular text-[#0B1F42]">{{ $p3['peringkat_indonesia'] ? $persenNasional.'%' : '—' }}</span>
                            </div>
                            <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#081733] to-[#1D4ED8]" style="width: {{ $persenNasional }}%"></div>
                            </div>
                        </div>
                    </div>

                    <div class="mt-4 border-t border-[#EDE8DC] pt-3 text-xs text-slate-600">
                        <div class="truncate font-semibold text-[#0B1F42]">Top {{ $sesi->persentil_nasional }}% sesi bersih</div>
                        <div class="mt-0.5 truncate text-[11px] text-slate-500">Seluruh peserta paket ini</div>
                    </div>
                </div>
            </article>
        </div>
    </section>

    {{-- MODAL CETAK RAPOR ESTETIK GEN-Z (STORY 9:16 & FLYER 4:5) --}}
    <div x-show="modalCetak" x-cloak
        class="fixed inset-0 z-50 flex items-center justify-center bg-[#081733]/75 p-4 backdrop-blur-xs"
        @click.self="modalCetak = false"
        x-transition.opacity.duration.180ms>
        <div class="relative flex max-h-[92vh] w-full max-w-4xl flex-col overflow-hidden rounded-[26px] border border-[#0B1F42]/20 bg-[#FCFBF8] shadow-2xl">
            <div class="flex h-[4px] w-full shrink-0" aria-hidden="true">
                <span class="w-[56%] bg-[#1D4ED8]"></span>
                <span class="w-[26%] bg-[#38BDF8]"></span>
                <span class="w-[18%] bg-[#D97706]"></span>
            </div>

            {{-- Header Modal --}}
            <div class="flex items-center justify-between gap-4 border-b border-[#0B1F42]/10 bg-gradient-to-r from-[#081733] via-[#0E2759] to-[#133A85] px-6 py-4 text-white">
                <div class="min-w-0">
                    <h2 class="font-display text-lg font-bold tracking-tight text-white">Cetak Rapor Siap Share</h2>
                    <p class="mt-0.5 text-xs text-sky-100/85">Pilih ukuran Story atau Flyer dengan desain editorial estetik, lalu unduh PNG resolusi tinggi.</p>
                </div>
                <button type="button" @click="modalCetak = false"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-white/12 text-white transition hover:bg-white/25"
                    aria-label="Tutup modal cetak rapor">
                    <i data-lucide="x" class="h-4 w-4"></i>
                </button>
            </div>

            {{-- Body Modal: Kontrol + Live Preview 1:1 --}}
            <div class="grid flex-1 gap-6 overflow-y-auto p-6 lg:grid-cols-12">
                {{-- Panel Kiri: Kontrol --}}
                <div class="flex flex-col justify-between gap-5 lg:col-span-6">
                    <div class="space-y-5">
                        {{-- Pilihan Format --}}
                        <div>
                            <div class="text-xs font-bold text-[#0B1F42]">1. Pilih Format Kartu</div>
                            <div class="mt-2.5 grid grid-cols-2 gap-3">
                                <button type="button" @click="gantiFormat('story')"
                                    class="flex flex-col items-start rounded-2xl border p-4 text-left transition"
                                    :class="formatCetak === 'story' ? 'border-[#1D4ED8] bg-[#EEF3FB] ring-2 ring-[#1D4ED8]/20' : 'border-[#DDD6C7] bg-[#F4F2EC]/60 hover:border-[#1D4ED8]/50'">
                                    <div class="flex w-full items-center justify-between">
                                        <span class="font-display text-sm font-bold text-[#0B1F42]">Story (9:16)</span>
                                        <span class="h-6 w-3.5 rounded-sm border-2"
                                            :class="formatCetak === 'story' ? 'border-[#1D4ED8] bg-[#1D4ED8]/20' : 'border-slate-400'"></span>
                                    </div>
                                    <span class="mt-1.5 text-[11px] font-medium text-slate-600">1080 × 1920 px</span>
                                    <span class="mt-0.5 text-[10.5px] text-slate-500">IG Story · TikTok · WA</span>
                                </button>

                                <button type="button" @click="gantiFormat('flyer')"
                                    class="flex flex-col items-start rounded-2xl border p-4 text-left transition"
                                    :class="formatCetak === 'flyer' ? 'border-[#1D4ED8] bg-[#EEF3FB] ring-2 ring-[#1D4ED8]/20' : 'border-[#DDD6C7] bg-[#F4F2EC]/60 hover:border-[#1D4ED8]/50'">
                                    <div class="flex w-full items-center justify-between">
                                        <span class="font-display text-sm font-bold text-[#0B1F42]">Flyer (4:5)</span>
                                        <span class="h-5 w-4 rounded-sm border-2"
                                            :class="formatCetak === 'flyer' ? 'border-[#1D4ED8] bg-[#1D4ED8]/20' : 'border-slate-400'"></span>
                                    </div>
                                    <span class="mt-1.5 text-[11px] font-medium text-slate-600">1080 × 1350 px</span>
                                    <span class="mt-0.5 text-[10.5px] text-slate-500">IG Feed · Threads · X</span>
                                </button>
                            </div>
                        </div>

                        {{-- Pilihan Tema Estetik Gen-Z --}}
                        <div>
                            <div class="text-xs font-bold text-[#0B1F42]">2. Pilih Tema Visual</div>
                            <div class="mt-2.5 grid gap-2.5">
                                <button type="button" @click="gantiTema('midnight')"
                                    class="flex items-center gap-3 rounded-2xl border px-4 py-3 text-left transition"
                                    :class="temaCetak === 'midnight' ? 'border-[#0B1F42] bg-[#EEF3FB] ring-2 ring-[#0B1F42]/15' : 'border-[#DDD6C7] bg-[#F4F2EC]/50 hover:border-[#0B1F42]/40'">
                                    <span class="h-9 w-9 shrink-0 rounded-xl bg-gradient-to-br from-[#07132A] via-[#0E2759] to-[#1D4ED8] ring-2 ring-amber-400/70"></span>
                                    <div class="min-w-0">
                                        <div class="font-display text-xs font-bold text-[#0B1F42]">Midnight Editorial</div>
                                        <div class="text-[11px] text-slate-500">Navy gelap, grid halus, aksen amber hangat</div>
                                    </div>
                                </button>

                                <button type="button" @click="gantiTema('cream')"
                                    class="flex items-center gap-3 rounded-2xl border px-4 py-3 text-left transition"
                                    :class="temaCetak === 'cream' ? 'border-[#C27803] bg-[#FEF9EC] ring-2 ring-[#C27803]/20' : 'border-[#DDD6C7] bg-[#F4F2EC]/50 hover:border-[#C27803]/50'">
                                    <span class="h-9 w-9 shrink-0 rounded-xl border border-[#0B1F42]/20 bg-gradient-to-br from-[#FCFBF8] via-[#F4F2EC] to-[#E9DFC9] ring-2 ring-[#0B1F42]/20"></span>
                                    <div class="min-w-0">
                                        <div class="font-display text-xs font-bold text-[#0B1F42]">Cream Zine</div>
                                        <div class="text-[11px] text-slate-500">Broken white editorial, stiker cobalt &amp; amber</div>
                                    </div>
                                </button>

                                <button type="button" @click="gantiTema('cobalt')"
                                    class="flex items-center gap-3 rounded-2xl border px-4 py-3 text-left transition"
                                    :class="temaCetak === 'cobalt' ? 'border-[#1D4ED8] bg-[#EEF3FB] ring-2 ring-[#1D4ED8]/20' : 'border-[#DDD6C7] bg-[#F4F2EC]/50 hover:border-[#1D4ED8]/50'">
                                    <span class="h-9 w-9 shrink-0 rounded-xl bg-gradient-to-br from-[#0E2759] via-[#1D4ED8] to-[#38BDF8] ring-2 ring-sky-300/60"></span>
                                    <div class="min-w-0">
                                        <div class="font-display text-xs font-bold text-[#0B1F42]">Cobalt Glow</div>
                                        <div class="text-[11px] text-slate-500">Gradasi biru elektrik &amp; kartu bento transparan</div>
                                    </div>
                                </button>
                            </div>
                        </div>

                        {{-- Toggle Privasi --}}
                        <label class="flex cursor-pointer items-center justify-between gap-3 rounded-2xl border border-[#DDD6C7] bg-[#F4F2EC]/70 px-4 py-3">
                            <div>
                                <div class="text-xs font-bold text-[#0B1F42]">Tampilkan Instansi Target</div>
                                <div class="text-[11px] text-slate-500">Matikan jika ingin menyembunyikan formasi incaran saat dibagikan.</div>
                            </div>
                            <input type="checkbox" x-model="tampilkanInstansi" @change="renderPreview()"
                                class="h-4 w-4 rounded border-slate-300 text-[#1D4ED8] focus:ring-[#1D4ED8]">
                        </label>
                    </div>

                    <div class="space-y-2.5 border-t border-[#E6E1D6] pt-4">
                        <button type="button" @click="unduhKartuPng()" :disabled="sedangRender"
                            class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-[#0B1F42] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1D4ED8] disabled:opacity-60">
                            <i data-lucide="download" class="h-4 w-4"></i>
                            <span x-text="sedangRender ? 'Menyiapkan PNG...' : ('Unduh PNG ' + (formatCetak === 'story' ? 'Story (9:16)' : 'Flyer (4:5)'))"></span>
                        </button>
                        <button type="button" @click="salin()"
                            class="inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl border border-[#DDD6C7] bg-[#F4F2EC] px-5 text-sm font-semibold text-[#0B1F42] transition hover:bg-[#ECE8DE]">
                            <i data-lucide="copy" class="h-4 w-4 text-[#1D4ED8]"></i>
                            <span>Salin Caption Threads / IG</span>
                        </button>
                    </div>
                </div>

                {{-- Panel Kanan: Live Preview Canvas 1:1 --}}
                <div class="flex flex-col items-center justify-center rounded-[22px] border border-[#E6E1D6] bg-[#F4F2EC] p-5 lg:col-span-6">
                    <div class="mb-3 flex w-full items-center justify-between text-[11px] font-semibold text-slate-600">
                        <span>Pratinjau Langsung</span>
                        <span class="tabular text-[#0B1F42]" x-text="formatCetak === 'story' ? '1080 × 1920 px (9:16)' : '1080 × 1350 px (4:5)'"></span>
                    </div>

                    <div class="flex w-full items-center justify-center">
                        <template x-if="previewDataUrl">
                            <img :src="previewDataUrl"
                                alt="Pratinjau kartu rapor siap share"
                                class="max-h-[430px] w-auto rounded-2xl border border-[#0B1F42]/10 shadow-[0_18px_38px_-18px_rgba(8,23,51,0.45)]"
                                :class="formatCetak === 'story' ? 'aspect-[9/16]' : 'aspect-[4/5]'">
                        </template>
                        <div x-show="!previewDataUrl" class="flex h-72 w-48 items-center justify-center rounded-2xl bg-[#ECE8DE] text-xs font-medium text-slate-500">
                            Menyiapkan pratinjau...
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
function raporRingkas(cfg) {
    return {
        modalCetak: false,
        formatCetak: 'story',
        temaCetak: 'midnight',
        tampilkanInstansi: true,
        sedangRender: false,
        previewDataUrl: '',

        bukaModalCetak() {
            this.modalCetak = true;
            this.$nextTick(() => {
                if (window.lucide) window.lucide.createIcons();
                this.renderPreview();
            });
        },

        gantiFormat(format) {
            this.formatCetak = format;
            this.renderPreview();
        },

        gantiTema(tema) {
            this.temaCetak = tema;
            this.renderPreview();
        },

        salin() {
            const infoInstansi = this.tampilkanInstansi && cfg.instansi ? ` (${cfg.instansi})` : '';
            const teks = `Baru selesai simulasi ${cfg.paketJudul}${infoInstansi} di jebolin.com ✨\nSkor: ${cfg.skor}/${cfg.maks} · ${cfg.benar} Benar · ${cfg.salah} Salah\nPeringkat: Formasi ${cfg.rankFormasi} · Provinsi ${cfg.rankProvinsi} · Nasional ${cfg.rankNasional}\n#PejuangASN #CPNS #JebolinASN`;
            if (navigator.clipboard) {
                navigator.clipboard.writeText(teks).then(() => {
                    if (window.JebolinModal) window.JebolinModal.toastSukses('Caption siap share berhasil disalin.');
                });
            }
        },

        gambarRoundedRect(ctx, x, y, w, h, r) {
            const radius = Math.min(r, w / 2, h / 2);
            ctx.beginPath();
            ctx.moveTo(x + radius, y);
            ctx.arcTo(x + w, y, x + w, y + h, radius);
            ctx.arcTo(x + w, y + h, x, y + h, radius);
            ctx.arcTo(x, y + h, x, y, radius);
            ctx.arcTo(x, y, x + w, y, radius);
            ctx.closePath();
        },

        potongTeks(ctx, teks, maxLebar) {
            const s = String(teks || '');
            if (ctx.measureText(s).width <= maxLebar) return s;
            let potong = s;
            while (potong.length > 1 && ctx.measureText(potong + '…').width > maxLebar) {
                potong = potong.slice(0, -1);
            }
            return potong + '…';
        },

        ambilPalet(tema) {
            if (tema === 'cream') {
                return {
                    isLight: true,
                    bgStops: ['#FCFBF8', '#F4F2EC', '#ECE5D5'],
                    gridColor: 'rgba(11,31,66,0.06)',
                    glowA: 'rgba(29,78,216,0.12)',
                    glowB: 'rgba(217,119,6,0.14)',
                    ink: '#0B1F42',
                    muted: '#475569',
                    accent: '#D97706',
                    accentAlt: '#1D4ED8',
                    cardBg: '#FFFFFF',
                    cardBorder: 'rgba(11,31,66,0.12)',
                    pillBg: '#0B1F42',
                    pillText: '#FCD34D',
                    barTrack: '#E6E1D6',
                    scoreColor: '#0B1F42',
                    rankBg: '#F4F2EC',
                    rankValue: '#1D4ED8',
                    qrDark: '#0B1F42',
                    qrLight: '#FFFFFF',
                };
            }
            if (tema === 'cobalt') {
                return {
                    isLight: false,
                    bgStops: ['#091A3C', '#1640A8', '#0EA5E9'],
                    gridColor: 'rgba(255,255,255,0.07)',
                    glowA: 'rgba(252,211,77,0.22)',
                    glowB: 'rgba(56,189,248,0.25)',
                    ink: '#FFFFFF',
                    muted: 'rgba(224,242,254,0.88)',
                    accent: '#FCD34D',
                    accentAlt: '#7DD3FC',
                    cardBg: 'rgba(255,255,255,0.12)',
                    cardBorder: 'rgba(255,255,255,0.24)',
                    pillBg: 'rgba(252,211,77,0.20)',
                    pillText: '#FDE68A',
                    barTrack: 'rgba(255,255,255,0.18)',
                    scoreColor: '#FFFFFF',
                    rankBg: 'rgba(8,23,51,0.34)',
                    rankValue: '#FCD34D',
                    qrDark: '#0B1F42',
                    qrLight: '#FCFBF8',
                };
            }
            return {
                isLight: false,
                bgStops: ['#061126', '#0E2759', '#133A85'],
                gridColor: 'rgba(148,163,184,0.09)',
                glowA: 'rgba(56,189,248,0.18)',
                glowB: 'rgba(217,119,6,0.20)',
                ink: '#FFFFFF',
                muted: 'rgba(203,213,225,0.88)',
                accent: '#F59E0B',
                accentAlt: '#38BDF8',
                cardBg: 'rgba(255,255,255,0.08)',
                cardBorder: 'rgba(255,255,255,0.16)',
                pillBg: 'rgba(245,158,11,0.18)',
                pillText: '#FCD34D',
                barTrack: 'rgba(255,255,255,0.14)',
                scoreColor: '#FFFFFF',
                rankBg: 'rgba(255,255,255,0.07)',
                rankValue: '#FCD34D',
                qrDark: '#0B1F42',
                qrLight: '#FCFBF8',
            };
        },

        async buatCanvas() {
            const isStory = this.formatCetak === 'story';
            const W = 1080;
            const H = isStory ? 1920 : 1350;
            const p = this.ambilPalet(this.temaCetak);

            const canvas = document.createElement('canvas');
            canvas.width = W;
            canvas.height = H;
            const ctx = canvas.getContext('2d');
            if (!ctx) return null;

            // Background Gradient
            const bg = ctx.createLinearGradient(0, 0, W, H);
            bg.addColorStop(0, p.bgStops[0]);
            bg.addColorStop(0.55, p.bgStops[1]);
            bg.addColorStop(1, p.bgStops[2]);
            ctx.fillStyle = bg;
            ctx.fillRect(0, 0, W, H);

            // Ambient Glow Orbs (estetik editorial)
            const orb1 = ctx.createRadialGradient(W - 140, 180, 20, W - 140, 180, 420);
            orb1.addColorStop(0, p.glowA);
            orb1.addColorStop(1, 'rgba(0,0,0,0)');
            ctx.fillStyle = orb1;
            ctx.fillRect(0, 0, W, H);

            const orb2 = ctx.createRadialGradient(180, H - 220, 20, 180, H - 220, 460);
            orb2.addColorStop(0, p.glowB);
            orb2.addColorStop(1, 'rgba(0,0,0,0)');
            ctx.fillStyle = orb2;
            ctx.fillRect(0, 0, W, H);

            // Editorial Dot/Line Grid
            ctx.strokeStyle = p.gridColor;
            ctx.lineWidth = 1;
            const step = 60;
            for (let gx = 0; gx <= W; gx += step) {
                ctx.beginPath();
                ctx.moveTo(gx, 0);
                ctx.lineTo(gx, H);
                ctx.stroke();
            }
            for (let gy = 0; gy <= H; gy += step) {
                ctx.beginPath();
                ctx.moveTo(0, gy);
                ctx.lineTo(W, gy);
                ctx.stroke();
            }

            // 3-color top hairline
            ctx.fillStyle = '#1D4ED8';
            ctx.fillRect(0, 0, W * 0.56, 14);
            ctx.fillStyle = '#38BDF8';
            ctx.fillRect(W * 0.56, 0, W * 0.26, 14);
            ctx.fillStyle = '#D97706';
            ctx.fillRect(W * 0.82, 0, W * 0.18, 14);

            const padX = 76;
            const innerW = W - padX * 2;
            let y = isStory ? 96 : 74;

            // Header Brand Row
            ctx.font = 'bold 34px "Plus Jakarta Sans", sans-serif';
            ctx.fillStyle = p.ink;
            ctx.fillText('jebolin.com', padX, y + 26);

            ctx.font = '600 22px "Figtree", sans-serif';
            const tagText = 'RAPOR · ' + String(cfg.subBrand || 'JebolinASN').toUpperCase();
            const tagW = ctx.measureText(tagText).width + 44;
            this.gambarRoundedRect(ctx, W - padX - tagW, y - 6, tagW, 48, 24);
            ctx.fillStyle = p.pillBg;
            ctx.fill();
            ctx.fillStyle = p.pillText;
            ctx.fillText(tagText, W - padX - tagW + 22, y + 26);

            y += isStory ? 96 : 72;

            // Editorial Title & Name
            ctx.font = '600 24px "Figtree", sans-serif';
            ctx.fillStyle = p.muted;
            ctx.fillText(this.potongTeks(ctx, cfg.paketJudul, innerW), padX, y);
            y += isStory ? 74 : 60;

            ctx.font = 'bold ' + (isStory ? '62px' : '50px') + ' "Plus Jakarta Sans", sans-serif';
            ctx.fillStyle = p.ink;
            ctx.fillText(this.potongTeks(ctx, cfg.namaPeserta, innerW), padX, y);
            y += isStory ? 44 : 36;

            const subMeta = this.tampilkanInstansi && cfg.instansi
                ? cfg.instansi + ' · ' + cfg.tanggalSelesai + ' WIB'
                : 'Selesai ' + cfg.tanggalSelesai + ' WIB';
            ctx.font = '500 24px "Figtree", sans-serif';
            ctx.fillStyle = p.accentAlt;
            ctx.fillText(this.potongTeks(ctx, subMeta, innerW), padX, y);
            y += isStory ? 56 : 40;

            // HERO BENTO SCORE CARD
            const scoreCardH = isStory ? 390 : 285;
            this.gambarRoundedRect(ctx, padX, y, innerW, scoreCardH, 38);
            ctx.fillStyle = p.cardBg;
            ctx.fill();
            ctx.lineWidth = 2;
            ctx.strokeStyle = p.cardBorder;
            ctx.stroke();

            // Corner Sticker Pill inside score card
            const stickerLabel = 'TOP ' + cfg.persentil + '% NASIONAL';
            ctx.font = 'bold 21px "Figtree", sans-serif';
            const sw = ctx.measureText(stickerLabel).width + 38;
            this.gambarRoundedRect(ctx, padX + innerW - sw - 38, y + 36, sw, 46, 23);
            ctx.fillStyle = p.accent;
            ctx.fill();
            ctx.fillStyle = p.isLight ? '#FFFFFF' : '#0B1F42';
            ctx.fillText(stickerLabel, padX + innerW - sw - 19, y + 66);

            ctx.font = '600 24px "Figtree", sans-serif';
            ctx.fillStyle = p.muted;
            ctx.fillText('TOTAL SKOR SIMULASI', padX + 46, y + 68);

            const scoreSize = isStory ? 176 : 132;
            ctx.font = 'bold ' + scoreSize + 'px "Plus Jakarta Sans", sans-serif';
            ctx.fillStyle = p.scoreColor;
            ctx.fillText(String(cfg.skor), padX + 44, y + (isStory ? 242 : 196));
            const scoreWidth = ctx.measureText(String(cfg.skor)).width;

            ctx.font = '600 ' + (isStory ? '46px' : '38px') + ' "Plus Jakarta Sans", sans-serif';
            ctx.fillStyle = p.muted;
            ctx.fillText('/ ' + cfg.maks, padX + 64 + scoreWidth, y + (isStory ? 236 : 190));

            // Mini Stat Chips inside score card
            const chipY = y + scoreCardH - (isStory ? 96 : 74);
            const miniChips = [
                { label: 'Terjawab ' + cfg.terjawab + '/' + cfg.totalPaket, bg: p.isLight ? '#EEF3FB' : 'rgba(255,255,255,0.12)', fg: p.isLight ? '#0B1F42' : '#E0F2FE' },
                { label: cfg.benar + ' Benar', bg: p.isLight ? '#ECFDF5' : 'rgba(16,185,129,0.22)', fg: p.isLight ? '#065F46' : '#A7F3D0' },
                { label: cfg.salah + ' Salah', bg: p.isLight ? '#FFF1F2' : 'rgba(244,63,94,0.22)', fg: p.isLight ? '#9F1239' : '#FECDD3' },
            ];
            let cx = padX + 44;
            ctx.font = 'bold 23px "Figtree", sans-serif';
            miniChips.forEach((chip) => {
                const cw = ctx.measureText(chip.label).width + 36;
                this.gambarRoundedRect(ctx, cx, chipY, cw, 50, 16);
                ctx.fillStyle = chip.bg;
                ctx.fill();
                ctx.fillStyle = chip.fg;
                ctx.fillText(chip.label, cx + 18, chipY + 33);
                cx += cw + 16;
            });

            y += scoreCardH + (isStory ? 44 : 30);

            // SUBTES BENTO ROW (TWK · TIU · TKP)
            const subList = (cfg.subtes || []).slice(0, 3);
            if (subList.length > 0) {
                ctx.font = 'bold 24px "Plus Jakarta Sans", sans-serif';
                ctx.fillStyle = p.ink;
                ctx.fillText('Rincian Subtes', padX, y + 20);
                y += 40;

                const gap = 22;
                const cardW = (innerW - gap * (subList.length - 1)) / subList.length;
                const cardH = isStory ? 236 : 182;

                subList.forEach((sub, idx) => {
                    const bx = padX + idx * (cardW + gap);
                    this.gambarRoundedRect(ctx, bx, y, cardW, cardH, 28);
                    ctx.fillStyle = p.cardBg;
                    ctx.fill();
                    ctx.lineWidth = 1.5;
                    ctx.strokeStyle = p.cardBorder;
                    ctx.stroke();

                    ctx.font = 'bold 24px "Plus Jakarta Sans", sans-serif';
                    ctx.fillStyle = p.accentAlt;
                    ctx.fillText(sub.kode || '-', bx + 28, y + 48);

                    const skorSub = String(Number(sub.skor ?? 0));
                    ctx.font = 'bold ' + (isStory ? '64px' : '50px') + ' "Plus Jakarta Sans", sans-serif';
                    ctx.fillStyle = p.ink;
                    ctx.fillText(skorSub, bx + 28, y + (isStory ? 122 : 102));

                    ctx.font = '600 20px "Figtree", sans-serif';
                    ctx.fillStyle = p.muted;
                    ctx.fillText((sub.benar ?? 0) + 'B · ' + (sub.salah ?? 0) + 'S', bx + 28, y + (isStory ? 162 : 134));

                    // Progress Bar
                    const barW = cardW - 56;
                    const barY = y + cardH - 36;
                    this.gambarRoundedRect(ctx, bx + 28, barY, barW, 12, 6);
                    ctx.fillStyle = p.barTrack;
                    ctx.fill();

                    const maksSub = Math.max(1, Number(sub.maks ?? 100));
                    const rasio = Math.max(0.06, Math.min(1, Number(sub.skor ?? 0) / maksSub));
                    this.gambarRoundedRect(ctx, bx + 28, barY, barW * rasio, 12, 6);
                    ctx.fillStyle = sub.lulus_pg ? '#10B981' : p.accent;
                    ctx.fill();
                });

                y += cardH + (isStory ? 48 : 30);
            }

            // PERINGKAT 3 LAPIS
            ctx.font = 'bold 24px "Plus Jakarta Sans", sans-serif';
            ctx.fillStyle = p.ink;
            ctx.fillText('Posisi Peringkat', padX, y + 20);
            y += 40;

            const rankRows = [
                { label: 'Peringkat Formasi', val: cfg.rankFormasi, sub: this.tampilkanInstansi ? cfg.instansi : 'Saingan Langsung' },
                { label: 'Peringkat Provinsi', val: cfg.rankProvinsi, sub: cfg.namaProvinsi || 'Regional' },
                { label: 'Peringkat Nasional', val: cfg.rankNasional, sub: 'Sesi Bersih' },
            ];

            if (isStory) {
                rankRows.forEach((row) => {
                    this.gambarRoundedRect(ctx, padX, y, innerW, 126, 26);
                    ctx.fillStyle = p.rankBg;
                    ctx.fill();
                    ctx.lineWidth = 1.5;
                    ctx.strokeStyle = p.cardBorder;
                    ctx.stroke();

                    ctx.font = 'bold 27px "Plus Jakarta Sans", sans-serif';
                    ctx.fillStyle = p.ink;
                    ctx.fillText(row.label, padX + 34, y + 54);

                    ctx.font = '500 22px "Figtree", sans-serif';
                    ctx.fillStyle = p.muted;
                    ctx.fillText(this.potongTeks(ctx, row.sub, 500), padX + 34, y + 92);

                    ctx.font = 'bold 42px "Plus Jakarta Sans", sans-serif';
                    ctx.fillStyle = p.rankValue;
                    ctx.textAlign = 'right';
                    ctx.fillText(row.val, padX + innerW - 34, y + 76);
                    ctx.textAlign = 'left';

                    y += 148;
                });
            } else {
                const gap = 20;
                const rW = (innerW - gap * 2) / 3;
                const rH = 148;
                rankRows.forEach((row, i) => {
                    const rx = padX + i * (rW + gap);
                    this.gambarRoundedRect(ctx, rx, y, rW, rH, 24);
                    ctx.fillStyle = p.rankBg;
                    ctx.fill();
                    ctx.lineWidth = 1.5;
                    ctx.strokeStyle = p.cardBorder;
                    ctx.stroke();

                    ctx.font = '600 19px "Figtree", sans-serif';
                    ctx.fillStyle = p.muted;
                    ctx.fillText(row.label.replace('Peringkat ', ''), rx + 24, y + 42);

                    ctx.font = 'bold 34px "Plus Jakarta Sans", sans-serif';
                    ctx.fillStyle = p.rankValue;
                    ctx.fillText(row.val, rx + 24, y + 92);

                    ctx.font = '500 17px "Figtree", sans-serif';
                    ctx.fillStyle = p.muted;
                    ctx.fillText(this.potongTeks(ctx, row.sub, rW - 48), rx + 24, y + 124);
                });
                y += rH + 34;
            }

            // FOOTER + QR VERIFIKASI
            const footerY = H - (isStory ? 260 : 210);
            this.gambarRoundedRect(ctx, padX, footerY, innerW, isStory ? 190 : 152, 30);
            ctx.fillStyle = p.isLight ? '#0B1F42' : 'rgba(6,17,38,0.52)';
            ctx.fill();

            ctx.font = 'bold 34px "Plus Jakarta Sans", sans-serif';
            ctx.fillStyle = '#FFFFFF';
            ctx.fillText('Yuk uji skormu juga', padX + 38, footerY + (isStory ? 74 : 58));

            ctx.font = '500 22px "Figtree", sans-serif';
            ctx.fillStyle = '#BAE6FD';
            ctx.fillText('Coba 3 level tryout gratis & cek formasi 2026', padX + 38, footerY + (isStory ? 114 : 94));

            ctx.font = 'bold 26px "Plus Jakarta Sans", sans-serif';
            ctx.fillStyle = '#FCD34D';
            ctx.fillText('jebolin.com', padX + 38, footerY + (isStory ? 156 : 128));

            if (window.JebolinQr && cfg.urlVerifikasi) {
                try {
                    const qrSize = isStory ? 142 : 114;
                    const qrUrl = await window.JebolinQr.renderDataUrl(cfg.urlVerifikasi, {
                        width: qrSize,
                        dark: p.qrDark,
                        light: p.qrLight,
                    });
                    const img = new Image();
                    await new Promise((resolve, reject) => {
                        img.onload = resolve;
                        img.onerror = reject;
                        img.src = qrUrl;
                    });
                    const qBox = qrSize + 18;
                    const qx = padX + innerW - qBox - 24;
                    const qy = footerY + ((isStory ? 190 : 152) - qBox) / 2;
                    this.gambarRoundedRect(ctx, qx, qy, qBox, qBox, 18);
                    ctx.fillStyle = p.qrLight;
                    ctx.fill();
                    ctx.drawImage(img, qx + 9, qy + 9, qrSize, qrSize);
                } catch (e) {}
            }

            return canvas;
        },

        async renderPreview() {
            this.sedangRender = true;
            try {
                const canvas = await this.buatCanvas();
                if (canvas) {
                    this.previewDataUrl = canvas.toDataURL('image/png');
                }
            } finally {
                this.sedangRender = false;
            }
        },

        async unduhKartuPng() {
            this.sedangRender = true;
            try {
                const canvas = await this.buatCanvas();
                if (!canvas) return;
                const dataUrl = canvas.toDataURL('image/png');
                this.previewDataUrl = dataUrl;
                const link = document.createElement('a');
                const tagFormat = this.formatCetak === 'story' ? 'story-9x16' : 'flyer-4x5';
                link.download = `rapor-${tagFormat}-${this.temaCetak}-jebolin-${cfg.sesiId}.png`;
                link.href = dataUrl;
                link.click();
                if (window.JebolinModal) window.JebolinModal.toastSukses('Kartu rapor siap dibagikan!');
            } finally {
                this.sedangRender = false;
            }
        }
    };
}
</script>
@endsection
