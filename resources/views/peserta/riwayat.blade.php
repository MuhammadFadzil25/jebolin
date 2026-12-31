@extends('layouts.dashboard')

@section('judul', 'Rapor & Analitik — jebolin.com')
@section('judul_halaman', 'Rapor & Analitik')

@section('konten')
@php
    $suffixAktif = match ($jalurAktif?->slug ?? 'cpns') {
        'bumn' => 'BUMN',
        'pppk' => 'PPPK',
        'kedinasan' => 'Kedinasan',
        'utbk' => 'PTN',
        default => 'ASN',
    };
    $targetSkorAcuan = $ambangAmanAktif
        ? (int) ($ambangAmanAktif['proyeksi_2027']['skor_target'] ?? $ambangAmanAktif['ambang_aman'] ?? 0)
        : null;
@endphp

<div x-data="{ modalUlasan: false, filterPg: 'semua' }" class="space-y-6">

    {{-- SECTION 1: HERO GAYA DASHBOARD (Executive Navy + 3-Color Hairline + Greeting WIB) --}}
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
                        Rapor &amp; Analitik Performa
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-sky-100/90">
                        {{ $salamWaktu ?? 'Halo' }}, <strong class="text-white">{{ $namaPanggilan ?? $user->name }}</strong>!
                        @if ($tryoutSelesai->isEmpty())
                            Belum ada tryout selesai. Mulai dari paket gratis untuk membuka kartu rapor, peringkat 3 lapis, dan cetak rapor siap share.
                        @elseif ($formasiPilihan && $targetSkorAcuan)
                            Pantau perkembangan skormu menuju <strong class="text-white">{{ $formasiPilihan->nama_instansi }}</strong> (target aman 2027: <strong class="tabular text-amber-300">{{ $targetSkorAcuan }}</strong>). Klik kartu rapor di bawah untuk membuka detail lengkap.
                        @else
                            Seluruh hasil tryout reguler tersimpan di bawah. Klik setiap kartu rapor untuk melihat rincian benar/salah per subtes, peringkat 3 lapis, dan cetak rapor siap share.
                        @endif
                    </p>
                </div>

                <div class="relative flex shrink-0 flex-wrap items-center gap-2.5">
                    <button type="button" @click="modalUlasan = true"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#D97706] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#B45309]">
                        <i data-lucide="star" class="h-4 w-4"></i>
                        <span>{{ $sudahBeriUlasan ? 'Perbarui Ulasan' : 'Tulis Ulasan' }}</span>
                    </button>
                    <a href="{{ route('buku-kesalahan.index') }}"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#FCFBF8] px-5 text-sm font-semibold text-[#0B1F42] shadow-sm transition hover:bg-[#F4F2EC]">
                        <i data-lucide="rotate-ccw" class="h-4 w-4 text-[#1D4ED8]"></i>
                        <span>Klinik Evaluasi</span>
                    </a>
                    <a href="{{ route('peserta.paket.index') }}"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl border border-white/25 bg-white/12 px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-white/20">
                        <i data-lucide="play" class="h-4 w-4 text-amber-300"></i>
                        <span>Paket Tryout</span>
                    </a>
                </div>
            </div>

            <div class="relative mt-6 grid grid-cols-2 gap-3 border-t border-white/15 pt-5 lg:grid-cols-4">
                <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3.5">
                    <p class="text-[11px] font-medium text-sky-200">Tryout Selesai</p>
                    <p class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $statistik['total_selesai'] }}</p>
                </div>
                <div class="rounded-2xl border border-amber-300/35 bg-amber-500/15 px-4 py-3.5">
                    <p class="text-[11px] font-medium text-amber-200">Skor Terbaik</p>
                    <p class="mt-1 font-display text-2xl font-bold tabular text-white">
                        {{ $statistik['skor_terbaik'] }}@if($statistik['skor_maks']) <span class="font-sans text-xs font-medium text-amber-100/80">/ {{ $statistik['skor_maks'] }}</span>@endif
                    </p>
                </div>
                <div class="rounded-2xl border border-emerald-300/35 bg-emerald-500/15 px-4 py-3.5">
                    <p class="text-[11px] font-medium text-emerald-200">Integritas Bersih</p>
                    <p class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $statistik['integritas_bersih'] }}</p>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3.5">
                    <p class="text-[11px] font-medium text-sky-200">Perlu Diperbaiki</p>
                    <p class="mt-1 font-display text-2xl font-bold tabular text-amber-300">{{ $statistik['buku_kesalahan'] }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- SECTION 2 (TEPAT DI BAWAH HERO): CARD RAPOR TRYOUT YANG SUDAH DIIKUTI --}}
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h3 class="font-display text-lg font-bold text-[#0B1F42] sm:text-xl">Rapor Tryout yang Sudah Diikuti</h3>
                <p class="mt-0.5 text-xs text-slate-600">Klik salah satu kartu rapor untuk membuka rincian benar/salah per subtes, peringkat 3 lapis, dan cetak rapor siap share.</p>
            </div>
            @if ($tryoutSelesai->isNotEmpty())
                <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
                    <button type="button" @click="filterPg = 'semua'"
                        class="rounded-xl px-3.5 py-2 transition"
                        :class="filterPg === 'semua' ? 'bg-[#0B1F42] text-white' : 'border border-[#DDD6C7] bg-[#FCFBF8] text-[#0B1F42] hover:bg-[#ECE8DE]'">
                        Semua ({{ $tryoutSelesai->count() }})
                    </button>
                    <button type="button" @click="filterPg = 'lulus'"
                        class="rounded-xl px-3.5 py-2 transition"
                        :class="filterPg === 'lulus' ? 'bg-emerald-700 text-white' : 'border border-[#DDD6C7] bg-[#FCFBF8] text-emerald-800 hover:bg-emerald-50'">
                        Lulus PG ({{ $tryoutSelesai->filter(fn ($r) => $r['sesi']->lulus_ambang_batas)->count() }})
                    </button>
                    <button type="button" @click="filterPg = 'belum'"
                        class="rounded-xl px-3.5 py-2 transition"
                        :class="filterPg === 'belum' ? 'bg-[#C27803] text-white' : 'border border-[#DDD6C7] bg-[#FCFBF8] text-[#8B5E15] hover:bg-[#FEF9EC]'">
                        Belum Lulus PG ({{ $tryoutSelesai->filter(fn ($r) => ! $r['sesi']->lulus_ambang_batas)->count() }})
                    </button>
                </div>
            @endif
        </div>

        @if ($tryoutSelesai->isNotEmpty())
            <div class="grid gap-5 md:grid-cols-2">
                @foreach ($tryoutSelesai as $row)
                    @php
                        $s = $row['sesi'];
                        $p = $row['peringkat'];
                        $persenSkor = $s->skor_maksimal > 0 ? min(100, (int) round(($s->total_skor / $s->skor_maksimal) * 100)) : 0;
                        $subtesCard = is_array($s->rincian_subtes_json) ? array_values($s->rincian_subtes_json) : [];
                        $jmlBenar = (int) ($s->jawaban_benar_count ?? 0);
                        $jmlKosong = (int) ($s->jawaban_kosong_count ?? 0);
                        $jmlTotal = (int) ($s->total_jawaban_count ?? 0);
                        $jmlSalah = max(0, $jmlTotal - $jmlBenar - $jmlKosong);
                    @endphp
                    <a href="{{ route('rapor.tampil', $s) }}"
                        x-show="filterPg === 'semua' || (filterPg === 'lulus' && {{ $s->lulus_ambang_batas ? 'true' : 'false' }}) || (filterPg === 'belum' && {{ $s->lulus_ambang_batas ? 'false' : 'true' }})"
                        class="group flex flex-col justify-between overflow-hidden rounded-[24px] border border-[#DDD6C7] bg-[#FCFBF8] shadow-xs transition hover:-translate-y-0.5 hover:border-[#1D4ED8] hover:shadow-md">
                        <div class="h-1.5 w-full {{ $s->lulus_ambang_batas ? 'bg-gradient-to-r from-emerald-500 via-emerald-600 to-[#1D4ED8]' : 'bg-gradient-to-r from-[#0B1F42] via-[#1D4ED8] to-[#D97706]' }}"></div>

                        <div class="flex flex-1 flex-col justify-between p-5 sm:p-6">
                            <div>
                                <div class="flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="rounded-md px-2 py-0.5 text-[10.5px] font-bold {{ $s->lulus_ambang_batas ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-[#8B5E15]' }}">
                                                {{ $s->lulus_ambang_batas ? 'Lulus Passing Grade' : 'Belum Lulus PG' }}
                                            </span>
                                            <span class="rounded-md bg-[#EEF3FB] px-2 py-0.5 text-[10.5px] font-bold text-[#1D4ED8]">
                                                Top {{ (int) $s->persentil_nasional }}%
                                            </span>
                                        </div>
                                        <h4 class="mt-2 font-display text-lg font-bold text-[#0B1F42] group-hover:text-[#1D4ED8]">
                                            {{ $s->paketTryout?->judul }}
                                        </h4>
                                        <p class="mt-0.5 text-xs text-slate-500">
                                            {{ $s->formasiSeleksi?->nama_instansi ?? 'Target Umum' }} · {{ $s->selesai_pada?->translatedFormat('d M Y, H:i') }} WIB
                                        </p>
                                    </div>
                                    <div class="shrink-0 rounded-2xl bg-[#0B1F42] px-3.5 py-2 text-center text-white">
                                        <div class="font-display text-xl font-bold tabular leading-none">
                                            {{ rtrim(rtrim(number_format($s->total_skor, 1, '.', ''), '0'), '.') }}
                                        </div>
                                        <div class="mt-0.5 text-[10px] font-medium text-sky-200 tabular">
                                            / {{ rtrim(rtrim(number_format($s->skor_maksimal, 1, '.', ''), '0'), '.') }}
                                        </div>
                                    </div>
                                </div>

                                <div class="mt-3.5 h-2 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                                    <div class="h-full rounded-full {{ $s->lulus_ambang_batas ? 'bg-gradient-to-r from-emerald-500 to-[#1D4ED8]' : 'bg-gradient-to-r from-[#0B1F42] to-[#D97706]' }}" style="width: {{ max(4, $persenSkor) }}%"></div>
                                </div>

                                {{-- Rincian Skor per Subtes langsung di Card --}}
                                @if (count($subtesCard) > 0)
                                    <div class="mt-3.5 flex flex-wrap gap-2 text-[11px]">
                                        @foreach ($subtesCard as $sub)
                                            @php $subAman = ((float) ($sub['skor'] ?? 0)) >= ((float) ($sub['pg'] ?? 0)); @endphp
                                            <span class="rounded-lg border px-2.5 py-1 font-semibold tabular {{ $subAman ? 'border-emerald-200 bg-emerald-50 text-emerald-900' : 'border-rose-200 bg-rose-50 text-rose-800' }}">
                                                {{ $sub['kode'] ?? '-' }}:
                                                <strong>{{ rtrim(rtrim(number_format((float) ($sub['skor'] ?? 0), 1, '.', ''), '0'), '.') }}</strong>
                                                <span class="opacity-70">/ PG {{ $sub['pg'] ?? 0 }}</span>
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                {{-- Peringkat 3 Lapis --}}
                                <div class="mt-4 grid grid-cols-3 gap-2.5 text-xs">
                                    <div class="rounded-xl border border-amber-200 bg-[#FEF9EC] p-2.5">
                                        <div class="text-[10.5px] font-medium text-[#8B5E15]">Rank Formasi</div>
                                        <div class="mt-0.5 font-display text-sm font-bold tabular text-[#0B1F42]">
                                            {{ $p['peringkat_formasi'] ? '#'.$p['peringkat_formasi'].'/'.$p['total_formasi'] : '-' }}
                                        </div>
                                    </div>
                                    <div class="rounded-xl border border-[#D9E4F5] bg-[#EEF3FB] p-2.5">
                                        <div class="text-[10.5px] font-medium text-[#1D4ED8]">Rank Provinsi</div>
                                        <div class="mt-0.5 font-display text-sm font-bold tabular text-[#0B1F42]">
                                            {{ $p['peringkat_provinsi'] ? '#'.$p['peringkat_provinsi'].'/'.$p['total_provinsi'] : '-' }}
                                        </div>
                                    </div>
                                    <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC] p-2.5">
                                        <div class="text-[10.5px] font-medium text-slate-600">Rank Indonesia</div>
                                        <div class="mt-0.5 font-display text-sm font-bold tabular text-[#0B1F42]">
                                            {{ $p['peringkat_indonesia'] ? '#'.$p['peringkat_indonesia'].'/'.$p['total_indonesia'] : '-' }}
                                        </div>
                                    </div>
                                </div>

                                @if ($jmlTotal > 0)
                                    <div class="mt-3 flex flex-wrap items-center gap-3 text-[11px] font-semibold text-slate-600">
                                        <span class="text-emerald-700">Benar: <strong class="tabular">{{ $jmlBenar }}</strong></span>
                                        <span class="text-rose-700">Salah: <strong class="tabular">{{ $jmlSalah }}</strong></span>
                                        <span class="text-amber-700">Kosong: <strong class="tabular">{{ $jmlKosong }}</strong></span>
                                    </div>
                                @endif
                            </div>

                            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 border-t border-[#EDE8DC] pt-3.5 text-xs">
                                <span class="inline-flex items-center gap-1.5 font-semibold {{ $s->integritas_bersih ? 'text-emerald-700' : 'text-[#C27803]' }}">
                                    <i data-lucide="{{ $s->integritas_bersih ? 'shield-check' : 'alert-triangle' }}" class="h-3.5 w-3.5"></i>
                                    <span>{{ $s->integritas_bersih ? 'Integritas bersih' : $s->jumlah_pelanggaran.' pelanggaran' }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1 font-bold text-[#1D4ED8] group-hover:underline">
                                    <span>Buka Detail Rapor &amp; Pembahasan</span>
                                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                                </span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        @else
            <div class="rounded-[24px] border border-dashed border-[#D8D1C2] bg-[#FCFBF8] p-10 text-center">
                <h3 class="font-display text-lg font-bold text-[#0B1F42]">Belum ada tryout selesai</h3>
                <p class="mt-1 text-sm text-slate-600">Mulai dari paket gratis pada halaman Paket Tryout untuk melihat kartu rapor dan analitik Anda.</p>
                <a href="{{ route('peserta.paket.index') }}" class="mt-5 inline-flex rounded-xl bg-[#0B1F42] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#1D4ED8]">
                    Buka Paket Tryout
                </a>
            </div>
        @endif
    </section>

    {{-- SECTION 3: ANALITIK GRAFIS (Tren Skor & Sebaran Kuota 2026) --}}
    <div class="grid gap-6 lg:grid-cols-12">
        <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-6 shadow-xs lg:col-span-6">
            <h3 class="font-display text-base font-bold text-[#0B1F42]">Tren Skor &amp; Kesiapan Subtes</h3>
            @if (count($trenSkor) > 0)
                <div class="mt-5 flex h-36 items-end gap-3 border-b border-[#E6E1D6] pb-2">
                    @foreach ($trenSkor as $titik)
                        <div class="flex flex-1 flex-col items-center gap-1.5">
                            <span class="text-[11px] font-bold tabular text-[#1D4ED8]">{{ $titik['persen'] }}%</span>
                            <div class="w-full max-w-[48px] rounded-t-lg bg-gradient-to-t from-[#0B1F42] to-[#1D4ED8] transition-all"
                                style="height: {{ max(14, $titik['persen']) }}%;"
                                title="{{ $titik['judul'] }}: {{ $titik['skor'] }}/{{ $titik['maks'] }}"></div>
                            <span class="text-[10px] font-semibold text-slate-600">{{ $titik['label'] }}</span>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="mt-4 rounded-xl bg-[#F4F2EC] p-4 text-xs text-slate-600">Kerjakan minimal 1 tryout untuk melihat grafik perkembangan skor Anda.</p>
            @endif

            @if (count($rincianSubtesTerbaru) > 0)
                <div class="mt-5 space-y-3">
                    @foreach ($rincianSubtesTerbaru as $sub)
                        @php
                            $sSkor = (float) ($sub['skor'] ?? 0);
                            $sMaks = max(1, (float) ($sub['maks'] ?? 1));
                            $sPg = (float) ($sub['pg'] ?? 0);
                            $persen = min(100, (int) round(($sSkor / $sMaks) * 100));
                            $lulus = $sSkor >= $sPg;
                        @endphp
                        <div>
                            <div class="flex items-center justify-between text-xs">
                                <span class="font-semibold text-[#0B1F42]">{{ $sub['kode'] ?? '-' }} · {{ $sub['nama'] ?? '' }}</span>
                                <span class="tabular font-bold {{ $lulus ? 'text-emerald-700' : 'text-[#C27803]' }}">{{ $sSkor }} / {{ $sMaks }} (PG {{ $sPg }})</span>
                            </div>
                            <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-[#E6E1D6]">
                                <div class="h-full rounded-full {{ $lulus ? 'bg-[#1D4ED8]' : 'bg-[#C27803]' }}" style="width: {{ $persen }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-6 shadow-xs lg:col-span-6">
            <h3 class="font-display text-base font-bold text-[#0B1F42]">Sebaran Kuota Terbesar SSCASN 2026</h3>
            <p class="mt-0.5 text-xs text-slate-600">Dihitung langsung dari 30.695 formasi resmi yang tersimpan.</p>
            <div class="mt-4 space-y-3">
                @foreach ($topInstansiKuota as $ins)
                    @php
                        $namaIns = is_array($ins) ? ($ins['nama_instansi'] ?? '-') : ($ins->nama_instansi ?? '-');
                        $kuotaIns = (int) (is_array($ins) ? ($ins['total_kuota'] ?? 0) : ($ins->total_kuota ?? 0));
                        $lebar = min(100, (int) round(($kuotaIns / max(1, $maksKuotaTop)) * 100));
                    @endphp
                    <div>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="truncate font-semibold text-[#0B1F42]">{{ $namaIns }}</span>
                            <span class="shrink-0 font-bold tabular text-[#8B5E15]">{{ number_format($kuotaIns, 0, ',', '.') }} kursi</span>
                        </div>
                        <div class="mt-1 h-2.5 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                            <div class="h-full rounded-full bg-gradient-to-r from-[#0B1F42] via-[#1D4ED8] to-[#C27803]" style="width: {{ max(4, $lebar) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    </div>

    @if (isset($sesiAutoDrill) && $sesiAutoDrill->isNotEmpty())
        <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="font-display text-base font-bold text-[#0B1F42]">Riwayat Latihan Perbaikan (Auto-Drill)</h3>
                    <p class="text-xs text-slate-600">Dipisahkan agar tidak memengaruhi grafik tren skor Tryout reguler.</p>
                </div>
                <span class="rounded-lg bg-[#FEF9EC] px-2.5 py-1 text-xs font-semibold text-[#8B5E15]">{{ $sesiAutoDrill->count() }} sesi</span>
            </div>
            <div class="mt-3 divide-y divide-[#EDE8DC] text-xs">
                @foreach ($sesiAutoDrill->take(5) as $drill)
                    <a href="{{ route('rapor.tampil', $drill) }}" class="flex items-center justify-between py-2.5 hover:text-[#1D4ED8]">
                        <span class="font-semibold">{{ $drill->paketTryout?->judul ?? 'Auto-Drill' }} · {{ $drill->selesai_pada?->translatedFormat('d M Y, H:i') }} WIB</span>
                        <span class="font-bold tabular text-[#0B1F42]">{{ rtrim(rtrim(number_format($drill->total_skor, 1, '.', ''), '0'), '.') }} / {{ rtrim(rtrim(number_format($drill->skor_maksimal, 1, '.', ''), '0'), '.') }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Sweet Modal Ulasan --}}
    <div x-show="modalUlasan" x-cloak x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        @click.self="modalUlasan = false">
        <div x-show="modalUlasan" x-transition
            class="w-full max-w-md overflow-hidden rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-2xl">
            <div class="flex items-center justify-between bg-[#0B1F42] px-6 py-4 text-white">
                <h2 class="font-display text-lg font-bold">{{ $sudahBeriUlasan ? 'Perbarui Ulasan Anda' : 'Tulis Ulasan Tryout' }}</h2>
                <button type="button" @click="modalUlasan = false" class="rounded-lg bg-white/15 p-1 text-white hover:bg-white/25" aria-label="Tutup">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>
            <form method="POST" action="{{ route('dashboard.ulasan') }}" class="space-y-4 p-6">
                @csrf
                <div>
                    <label for="rating" class="block text-xs font-semibold text-[#0B1F42]">Rating</label>
                    <select id="rating" name="rating" class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2.5 text-sm font-medium focus:border-[#1D4ED8] focus:outline-none">
                        <option value="5">★★★★★ (5 — Sangat membantu)</option>
                        <option value="4">★★★★ (4 — Membantu)</option>
                        <option value="3">★★★ (3 — Cukup)</option>
                        <option value="2">★★ (2 — Perlu ditingkatkan)</option>
                        <option value="1">★ (1 — Kurang)</option>
                    </select>
                </div>
                <div>
                    <label for="komentar" class="block text-xs font-semibold text-[#0B1F42]">Cerita singkat</label>
                    <textarea id="komentar" name="komentar" rows="3" required placeholder="Ceritakan pengalaman tryout Anda..."
                        class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2.5 text-sm focus:border-[#1D4ED8] focus:outline-none"></textarea>
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#1D4ED8] py-2.5 text-sm font-semibold text-white transition hover:bg-[#0B1F42]">
                    Kirim Ulasan
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
