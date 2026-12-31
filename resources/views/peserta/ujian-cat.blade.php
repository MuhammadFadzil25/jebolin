@extends('layouts.utama')

@section('judul', 'Simulasi CAT BKN — '.$sesi->paketTryout->judul)

@section('konten')
<div x-data="mesinCatGame({
    daftarSoal: @js($daftarSoal),
    sisaDetikAwal: {{ $sisaDetik }},
    simpanUrl: '{{ route('ujian.simpan-jawaban', $sesi) }}',
    pelanggaranUrl: '{{ route('ujian.pelanggaran', $sesi) }}',
    jumlahPelanggaranAwal: {{ $sesi->jumlah_pelanggaran }},
    maksPelanggaran: {{ $sesi->maks_pelanggaran }},
    warnaPrimer: '{{ $jalur->warna_primer }}'
})"
    :class="modeGelapUjian ? 'bg-[#071122] text-slate-100' : 'bg-[#F4F2EC] text-[#0B1F42]'"
    class="min-h-screen select-none transition-colors duration-200">

    <!-- RUANG TUNGGU / BRIEFING CAT BKN -->
    <div x-show="!sudahMasukGame" class="fixed inset-0 z-50 flex items-center justify-center bg-gradient-to-br from-[#081733] via-[#0E2759] to-[#133A85] p-4 text-white">
        <div class="w-full max-w-2xl overflow-hidden rounded-[26px] border border-white/15 bg-[#0B1F42]/90 shadow-2xl backdrop-blur-md">
            <div class="flex h-[5px] w-full" aria-hidden="true">
                <span class="w-[56%] bg-[#1D4ED8]"></span>
                <span class="w-[26%] bg-[#38BDF8]"></span>
                <span class="w-[18%] bg-[#D97706]"></span>
            </div>

            <div class="p-7 sm:p-9">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-3.5">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-[#D97706] text-white shadow-md">
                            <i data-lucide="monitor-check" class="h-6 w-6"></i>
                        </span>
                        <div>
                            <h1 class="font-display text-2xl font-bold tracking-tight text-white">Ruang Ujian CAT BKN</h1>
                            <p class="mt-0.5 text-sm text-sky-200">{{ $sesi->paketTryout->judul }}</p>
                        </div>
                    </div>
                    <span class="rounded-xl border border-white/20 bg-white/10 px-3.5 py-1.5 text-xs font-semibold text-amber-200">
                        {{ $sesi->user?->name ?? 'Peserta' }}
                    </span>
                </div>

                <div class="mt-6 grid grid-cols-3 gap-3 text-center text-xs sm:text-sm">
                    <div class="rounded-2xl border border-white/15 bg-white/[0.08] p-3.5">
                        <div class="text-[11px] font-medium text-sky-200">Jumlah Soal</div>
                        <div class="mt-1 font-display text-2xl font-bold tabular text-white" x-text="daftarSoal.length"></div>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/[0.08] p-3.5">
                        <div class="text-[11px] font-medium text-sky-200">Batas Waktu</div>
                        <div class="mt-1 font-display text-2xl font-bold tabular text-amber-300">{{ $sesi->paketTryout->durasi_menit }} mnt</div>
                    </div>
                    <div class="rounded-2xl border border-white/15 bg-white/[0.08] p-3.5">
                        <div class="text-[11px] font-medium text-sky-200">Batas Pelanggaran</div>
                        <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $sesi->maks_pelanggaran }}×</div>
                    </div>
                </div>

                @if ($sesi->formasiSeleksi)
                    <div class="mt-4 rounded-xl border border-sky-300/25 bg-sky-500/10 px-4 py-2.5 text-xs text-sky-100">
                        Target Formasi: <strong class="text-white">{{ $sesi->formasiSeleksi->nama_instansi }}</strong> — {{ $sesi->formasiSeleksi->nama_jabatan }}
                    </div>
                @endif

                <div class="mt-5 space-y-2.5 rounded-2xl border border-white/10 bg-[#061228]/70 p-5 text-sm leading-relaxed text-sky-50">
                    <div class="flex items-start gap-3"><span class="mt-0.5 font-bold text-amber-300">1.</span><span>Layar otomatis masuk <strong>Mode Layar Penuh</strong> menyerupai layar ujian CAT BKN asli.</span></div>
                    <div class="flex items-start gap-3"><span class="mt-0.5 font-bold text-amber-300">2.</span><span>Gunakan tombol <strong>Simpan dan Lanjutkan</strong> atau pintasan keyboard (<strong>A–E</strong>, <strong>← / →</strong>, <strong>R</strong>).</span></div>
                    <div class="flex items-start gap-3"><span class="mt-0.5 font-bold text-amber-300">3.</span><span>Pindah tab, keluar layar penuh, atau klik kanan tercatat sebagai pelanggaran.</span></div>
                    <div class="flex items-start gap-3"><span class="mt-0.5 font-bold text-amber-300">4.</span><span>Pelanggaran ke-<strong>{{ $sesi->maks_pelanggaran }}</strong> otomatis menghentikan &amp; mengumpulkan seluruh jawaban.</span></div>
                </div>

                <button @click="mulaiGame()"
                    class="mt-6 w-full rounded-2xl bg-[#D97706] py-4 text-base font-bold text-white shadow-lg transition hover:bg-[#B45309]">
                    Masuk Layar Penuh &amp; Mulai Ujian
                </button>
            </div>
        </div>
    </div>

    <!-- OVERLAY PERINGATAN PELANGGARAN -->
    <div x-show="tampilPeringatan" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-red-950/90 p-4 text-white">
        <div class="w-full max-w-md rounded-2xl bg-[#FCFBF8] p-7 text-center text-[#0B1F42] shadow-2xl">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-red-100 text-red-700">
                <i data-lucide="shield-alert" class="h-7 w-7"></i>
            </div>
            <h2 class="mt-4 font-display text-2xl font-bold text-[#0B1F42]">Peringatan Integritas</h2>
            <p class="mt-2 text-base leading-relaxed text-slate-600" x-text="pesanPeringatan"></p>
            <div class="mt-4 rounded-xl bg-red-50 px-4 py-2.5 text-base font-bold text-red-700 tabular">
                Pelanggaran <span x-text="jumlahPelanggaran"></span> dari <span x-text="maksPelanggaran"></span>
            </div>
            <button @click="kembaliKeFullscreen()"
                class="mt-5 w-full rounded-xl bg-red-700 py-3 text-base font-semibold text-white hover:bg-red-800">
                Kembali ke Layar Penuh
            </button>
        </div>
    </div>

    <!-- HEADER CAT BKN: BARIS 1 (Identitas, Font, Tema, Timer HH:MM:SS, Selesai) -->
    <header class="sticky top-0 z-30 shadow-sm">
        <div class="flex h-[4px] w-full" aria-hidden="true">
            <span class="w-[56%] bg-[#1D4ED8]"></span>
            <span class="w-[26%] bg-[#38BDF8]"></span>
            <span class="w-[18%] bg-[#D97706]"></span>
        </div>

        <div class="bg-gradient-to-r from-[#081733] via-[#0E2759] to-[#133A85] text-white">
            <div class="mx-auto flex max-w-[1440px] flex-wrap items-center justify-between gap-3 px-4 py-3 sm:px-6 lg:px-8">
                <div class="min-w-0">
                    <h2 class="truncate font-display text-base font-bold text-white sm:text-lg">{{ $sesi->paketTryout->judul }}</h2>
                    <div class="truncate text-xs font-medium text-sky-200">
                        {{ $sesi->user?->name ?? 'Peserta' }}
                        @if ($sesi->formasiSeleksi)
                            · {{ $sesi->formasiSeleksi->nama_instansi }} — {{ $sesi->formasiSeleksi->nama_jabatan }}
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 sm:gap-2.5">
                    <!-- Ukuran Font Lebih Lengkap & Default Besar -->
                    <div class="hidden items-center gap-0.5 rounded-xl border border-white/20 bg-white/10 p-1 text-xs font-bold sm:flex">
                        <button type="button" @click="ukuranFont = 'sm'" class="rounded-lg px-2 py-1 transition"
                            :class="ukuranFont === 'sm' ? 'bg-amber-400 text-[#0B1F42]' : 'text-sky-100 hover:bg-white/15'" title="Ukuran Kecil">A-</button>
                        <button type="button" @click="ukuranFont = 'lg'" class="rounded-lg px-2.5 py-1 transition"
                            :class="ukuranFont === 'lg' ? 'bg-amber-400 text-[#0B1F42]' : 'text-sky-100 hover:bg-white/15'" title="Ukuran Nyaman (Default)">A</button>
                        <button type="button" @click="ukuranFont = 'xl'" class="rounded-lg px-2.5 py-1 transition"
                            :class="ukuranFont === 'xl' ? 'bg-amber-400 text-[#0B1F42]' : 'text-sky-100 hover:bg-white/15'" title="Ukuran Besar">A+</button>
                        <button type="button" @click="ukuranFont = '2xl'" class="rounded-lg px-2.5 py-1 transition"
                            :class="ukuranFont === '2xl' ? 'bg-amber-400 text-[#0B1F42]' : 'text-sky-100 hover:bg-white/15'" title="Ukuran Ekstra Besar">A++</button>
                    </div>

                    <button type="button" @click="modeGelapUjian = !modeGelapUjian"
                        class="rounded-xl border border-white/20 bg-white/10 px-3 py-2 text-xs font-semibold text-white transition hover:bg-white/20"
                        x-text="modeGelapUjian ? 'Mode Terang' : 'Mode Gelap'"></button>

                    <!-- Timer Besar HH:MM:SS Gaya CAT BKN -->
                    <div class="flex items-center gap-2 rounded-xl border px-3.5 py-1.5 font-mono-tech text-lg font-bold tabular shadow-inner sm:text-xl"
                        :class="sisaDetik <= 300 ? 'border-rose-300 bg-rose-600 text-white animate-pulse' : 'border-amber-300/60 bg-[#061228] text-amber-300'">
                        <i data-lucide="clock" class="h-4 w-4 shrink-0 sm:h-5 sm:w-5"></i>
                        <span x-text="formatTimer(sisaDetik)"></span>
                    </div>

                    <form method="POST" action="{{ route('ujian.selesai', $sesi) }}" x-ref="formSelesai">
                        @csrf
                        <button type="button" @click="konfirmasiSelesai()"
                            class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-500">
                            Selesai Ujian
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- HEADER CAT BKN: BARIS 2 (Status Ringkas Ikonik BKN) -->
        <div :class="modeGelapUjian ? 'border-[#1D3054] bg-[#0B1830] text-slate-200' : 'border-[#DDD6C7] bg-[#FCFBF8] text-[#0B1F42]'"
            class="border-b transition-colors">
            <div class="mx-auto flex max-w-[1440px] flex-wrap items-center justify-between gap-2.5 px-4 py-2.5 text-xs sm:px-6 sm:text-sm lg:px-8">
                <div class="flex flex-wrap items-center gap-2 sm:gap-3">
                    <span class="rounded-lg border px-2.5 py-1 font-semibold"
                        :class="modeGelapUjian ? 'border-[#253C66] bg-[#102140] text-sky-200' : 'border-[#E6E1D6] bg-[#F4F2EC] text-[#0B1F42]'">
                        Batas Waktu: <strong class="tabular">{{ $sesi->paketTryout->durasi_menit }} Menit</strong>
                    </span>
                    <span class="rounded-lg border px-2.5 py-1 font-semibold"
                        :class="modeGelapUjian ? 'border-[#253C66] bg-[#102140] text-slate-100' : 'border-[#E6E1D6] bg-[#F4F2EC] text-[#0B1F42]'">
                        Jumlah Soal: <strong class="tabular" x-text="daftarSoal.length"></strong>
                    </span>
                    <span class="rounded-lg bg-emerald-600/15 px-2.5 py-1 font-bold text-emerald-700"
                        :class="modeGelapUjian ? 'bg-emerald-500/20 text-emerald-300' : 'bg-emerald-100 text-emerald-800'">
                        Soal Dijawab: <span class="tabular" x-text="jumlahDijawab"></span>
                    </span>
                    <span class="rounded-lg px-2.5 py-1 font-bold"
                        :class="modeGelapUjian ? 'bg-rose-500/20 text-rose-300' : 'bg-rose-100 text-rose-800'">
                        Belum Dijawab: <span class="tabular" x-text="jumlahBelumDijawab"></span>
                    </span>
                    <span class="rounded-lg px-2.5 py-1 font-bold"
                        :class="modeGelapUjian ? 'bg-amber-500/20 text-amber-300' : 'bg-amber-100 text-[#8B5E15]'">
                        Ragu-Ragu: <span class="tabular" x-text="jumlahRagu"></span>
                    </span>
                </div>

                <div class="flex items-center gap-3 text-xs font-semibold">
                    <span :class="jumlahPelanggaran > 0 ? 'text-rose-500' : (modeGelapUjian ? 'text-emerald-300' : 'text-emerald-700')">
                        Pelanggaran: <span class="tabular" x-text="jumlahPelanggaran + '/' + maksPelanggaran"></span>
                    </span>
                    <span x-show="statusSimpan"
                        class="rounded-md px-2 py-0.5"
                        :class="statusSimpan === 'Gagal menyimpan' ? 'bg-rose-100 text-rose-700' : (modeGelapUjian ? 'bg-[#13294D] text-sky-200' : 'bg-[#EEF3FB] text-[#1D4ED8]')"
                        x-text="statusSimpan"></span>
                </div>
            </div>

            <!-- Progress Bar Tipis Persentase Dijawab -->
            <div class="h-1 w-full" :class="modeGelapUjian ? 'bg-[#152544]' : 'bg-[#E6E1D6]'">
                <div class="h-full bg-gradient-to-r from-[#1D4ED8] via-emerald-500 to-emerald-600 transition-all duration-300"
                    :style="`width: ${persenDijawab}%`"></div>
            </div>
        </div>
    </header>

    <!-- AREA UTAMA UJIAN CAT BKN (LEGA & BESAR) -->
    <main class="mx-auto grid max-w-[1440px] gap-6 px-4 py-6 sm:px-6 lg:grid-cols-12 lg:px-8">
        <!-- PANEL SOAL UTAMA (9 Kolom) -->
        <section :class="modeGelapUjian ? 'border-[#1D3054] bg-[#0E1B33]' : 'border-[#DDD6C7] bg-[#FCFBF8]'"
            class="flex flex-col justify-between rounded-[24px] border p-6 shadow-sm sm:p-9 lg:col-span-9">
            <div>
                <!-- Header Soal No. X + Subtes + Sorot -->
                <div class="flex flex-wrap items-center justify-between gap-3 border-b pb-5"
                    :class="modeGelapUjian ? 'border-[#1D3054]' : 'border-[#EDE8DC]'">
                    <div class="flex flex-wrap items-center gap-2.5 sm:gap-3">
                        <span class="rounded-xl px-4 py-1.5 font-display text-base font-bold text-white shadow-xs sm:text-lg"
                            :style="'background-color:' + warnaPrimer"
                            x-text="'Soal No. ' + (indexSoal + 1)"></span>
                        <span class="rounded-xl border px-3.5 py-1.5 text-sm font-bold sm:text-base"
                            :class="modeGelapUjian ? 'border-sky-400/35 bg-sky-500/15 text-sky-200' : 'border-[#C9D8EE] bg-[#EEF3FB] text-[#0B1F42]'"
                            x-text="soalSaatIni.subtes"></span>
                        <span class="text-sm font-semibold sm:text-base"
                            :class="modeGelapUjian ? 'text-slate-300' : 'text-slate-600'"
                            x-text="soalSaatIni.topik"></span>
                    </div>

                    <div class="flex items-center gap-2">
                        <!-- Mobile Font Switcher -->
                        <div class="flex items-center gap-0.5 rounded-lg border p-0.5 text-xs font-bold sm:hidden"
                            :class="modeGelapUjian ? 'border-[#253C66] bg-[#0B1830]' : 'border-[#DDD6C7] bg-[#F4F2EC]'">
                            <button type="button" @click="ukuranFont = 'lg'" class="rounded px-2 py-1" :class="ukuranFont === 'lg' ? 'bg-[#1D4ED8] text-white' : ''">A</button>
                            <button type="button" @click="ukuranFont = 'xl'" class="rounded px-2 py-1" :class="ukuranFont === 'xl' ? 'bg-[#1D4ED8] text-white' : ''">A+</button>
                        </div>

                        <button type="button" @click="sorotAktif = !sorotAktif"
                            class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition sm:text-sm"
                            :class="sorotAktif
                                ? 'border-amber-400 bg-amber-100 text-[#78350F]'
                                : (modeGelapUjian ? 'border-[#253C66] bg-[#132342] text-slate-200 hover:bg-[#1A2F57]' : 'border-[#DDD6C7] bg-[#F4F2EC] text-[#0B1F42] hover:bg-[#ECE7DC]')">
                            <i data-lucide="highlighter" class="h-4 w-4"></i>
                            <span x-text="sorotAktif ? 'Sorotan Aktif' : 'Sorot Kata Kunci'"></span>
                        </button>
                    </div>
                </div>

                <!-- Teks Pertanyaan Besar & Sangat Nyaman Dibaca -->
                <div class="mt-6 font-medium leading-[1.85] tracking-[0.005em]"
                    :class="[
                        modeGelapUjian ? 'text-slate-100' : 'text-[#0B1F42]',
                        kelasFontSoal
                    ]"
                    x-html="sorotAktif ? soalSaatIni.teks_sorot : soalSaatIni.teks"></div>

                <!-- Pilihan Jawaban A–E Besar, Jelas & Friendly -->
                <div class="mt-8 space-y-3.5">
                    <template x-for="opsi in soalSaatIni.opsi" :key="opsi.id">
                        <div class="flex items-stretch gap-2.5">
                            <button type="button" @click="pilihOpsi(opsi.id)"
                                class="group flex flex-1 items-start gap-4 rounded-2xl border-2 px-5 py-4 text-left transition-all duration-150"
                                :class="kelasOpsi(opsi)">
                                <span class="mt-0.5 flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-base font-bold transition-colors"
                                    :class="soalSaatIni.opsi_terpilih_id === opsi.id
                                        ? 'bg-emerald-600 text-white shadow-xs'
                                        : (modeGelapUjian
                                            ? 'bg-[#172B4F] text-sky-200 group-hover:bg-[#1D4ED8] group-hover:text-white'
                                            : 'bg-[#EDE8DC] text-[#0B1F42] group-hover:bg-[#0B1F42] group-hover:text-white')"
                                    x-text="opsi.label"></span>
                                <span class="flex-1 pt-1 leading-[1.65]"
                                    :class="[
                                        kelasFontOpsi,
                                        isDicoret(opsi.label) ? 'line-through opacity-55' : ''
                                    ]"
                                    x-text="opsi.teks"></span>
                            </button>
                            <button type="button" @click="toggleCoret(opsi.label)"
                                title="Coret / eliminasi opsi ini"
                                class="flex w-12 shrink-0 items-center justify-center rounded-2xl border-2 transition"
                                :class="isDicoret(opsi.label)
                                    ? (modeGelapUjian ? 'border-slate-400 bg-slate-700 text-white' : 'border-slate-400 bg-slate-200 text-slate-800')
                                    : (modeGelapUjian ? 'border-[#1D3054] bg-[#0B1830] text-slate-400 hover:border-sky-400 hover:text-sky-200' : 'border-[#E6E1D6] bg-[#F8F7F4] text-slate-400 hover:border-[#0B1F42]/30 hover:text-[#0B1F42]')">
                                <i data-lucide="strikethrough" class="h-4 w-4"></i>
                            </button>
                        </div>
                    </template>
                </div>
            </div>

            <!-- BARIS TOMBOL AKSI KHAS CAT BKN -->
            <div class="mt-9 border-t pt-6" :class="modeGelapUjian ? 'border-[#1D3054]' : 'border-[#EDE8DC]'">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button" @click="pindah(indexSoal - 1)" :disabled="indexSoal === 0"
                            class="inline-flex items-center gap-2 rounded-xl border-2 px-4 py-3 text-sm font-bold transition disabled:cursor-not-allowed disabled:opacity-40"
                            :class="modeGelapUjian
                                ? 'border-[#253C66] bg-[#132342] text-slate-100 hover:bg-[#1A2F57]'
                                : 'border-[#D8D1C2] bg-[#FCFBF8] text-[#0B1F42] hover:bg-[#F4F2EC]'">
                            <i data-lucide="arrow-left" class="h-4 w-4"></i>
                            <span>Sebelumnya</span>
                        </button>

                        <button type="button" @click="toggleRagu()"
                            class="inline-flex items-center gap-2 rounded-xl border-2 px-4 py-3 text-sm font-bold transition"
                            :class="soalSaatIni.ditandai_ragu
                                ? 'border-amber-400 bg-amber-300 text-[#0B1F42] shadow-xs'
                                : (modeGelapUjian ? 'border-amber-400/40 bg-amber-500/15 text-amber-200 hover:bg-amber-500/25' : 'border-amber-300 bg-[#FEF9EC] text-[#8B5E15] hover:bg-amber-100')">
                            <i data-lucide="flag" class="h-4 w-4"></i>
                            <span x-text="soalSaatIni.ditandai_ragu ? 'Ditandai Ragu-Ragu' : 'Tandai Ragu-Ragu'"></span>
                        </button>
                    </div>

                    <div class="flex flex-wrap items-center gap-2.5">
                        <button type="button" x-show="indexSoal < daftarSoal.length - 1" @click="lewatkanSoal()"
                            class="inline-flex items-center gap-2 rounded-xl border-2 px-4 py-3 text-sm font-bold transition"
                            :class="modeGelapUjian
                                ? 'border-rose-400/40 bg-rose-500/15 text-rose-200 hover:bg-rose-500/25'
                                : 'border-rose-200 bg-rose-50 text-rose-800 hover:bg-rose-100'">
                            <span>Lewatkan Soal Ini</span>
                        </button>

                        <button type="button" x-show="indexSoal < daftarSoal.length - 1" @click="simpanDanLanjutkan()"
                            class="inline-flex items-center gap-2 rounded-xl bg-emerald-600 px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 sm:text-base">
                            <span>Simpan dan Lanjutkan</span>
                            <i data-lucide="arrow-right" class="h-4 w-4"></i>
                        </button>

                        <button type="button" x-show="indexSoal === daftarSoal.length - 1" @click="konfirmasiSelesai()"
                            class="inline-flex items-center gap-2 rounded-xl bg-[#D97706] px-6 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-[#B45309] sm:text-base">
                            <i data-lucide="check-circle-2" class="h-4 w-4"></i>
                            <span>Selesai &amp; Kumpulkan</span>
                        </button>
                    </div>
                </div>

                <p class="mt-4 text-xs" :class="modeGelapUjian ? 'text-slate-400' : 'text-slate-500'">
                    Pintasan Keyboard: <strong :class="modeGelapUjian ? 'text-slate-200' : 'text-[#0B1F42]'">A–E</strong> pilih jawaban ·
                    <strong :class="modeGelapUjian ? 'text-slate-200' : 'text-[#0B1F42]'">← / →</strong> pindah soal ·
                    <strong :class="modeGelapUjian ? 'text-slate-200' : 'text-[#0B1F42]'">R</strong> tandai ragu-ragu
                </p>
            </div>
        </section>

        <!-- PANEL NAVIGASI NOMOR KHAS CAT BKN (3 Kolom, Sticky Desktop) -->
        <aside class="lg:col-span-3">
            <div :class="modeGelapUjian ? 'border-[#1D3054] bg-[#0E1B33]' : 'border-[#DDD6C7] bg-[#FCFBF8]'"
                class="space-y-4 rounded-[24px] border p-5 shadow-sm lg:sticky lg:top-[132px]">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="font-display text-base font-bold" :class="modeGelapUjian ? 'text-white' : 'text-[#0B1F42]'">Navigasi Nomor</h3>
                    <button type="button" @click="bukaNavMobile = !bukaNavMobile"
                        class="rounded-lg border px-2.5 py-1 text-xs font-semibold lg:hidden"
                        :class="modeGelapUjian ? 'border-[#253C66] text-sky-200' : 'border-[#DDD6C7] text-[#0B1F42]'"
                        x-text="bukaNavMobile ? 'Sembunyikan' : 'Tampilkan'"></button>
                </div>

                <div :class="bukaNavMobile ? 'block' : 'hidden lg:block'" class="space-y-4">
                    <!-- Quick-Jump Filter Subtes (TWK / TIU / TKP) -->
                    <div class="flex flex-wrap gap-1.5" x-show="daftarSubtesUnik.length > 1">
                        <button type="button" @click="pilihFilterSubtes('SEMUA')"
                            class="rounded-lg px-2.5 py-1 text-xs font-bold transition"
                            :class="filterSubtes === 'SEMUA'
                                ? 'bg-[#0B1F42] text-white'
                                : (modeGelapUjian ? 'bg-[#132342] text-sky-200 hover:bg-[#1B315C]' : 'bg-[#F4F2EC] text-[#0B1F42] hover:bg-[#E6E1D6]')">
                            Semua
                        </button>
                        <template x-for="sub in daftarSubtesUnik" :key="sub.kode">
                            <button type="button" @click="pilihFilterSubtes(sub.kode)"
                                class="rounded-lg px-2.5 py-1 text-xs font-bold transition"
                                :class="filterSubtes === sub.kode
                                    ? 'bg-[#1D4ED8] text-white'
                                    : (modeGelapUjian ? 'bg-[#132342] text-sky-200 hover:bg-[#1B315C]' : 'bg-[#EEF3FB] text-[#0B1F42] hover:bg-[#DCE7F8]')"
                                x-text="sub.kode + ' ' + sub.dijawab + '/' + sub.total"></button>
                        </template>
                    </div>

                    <!-- Grid Kotak Nomor CAT BKN (Hijau = Dijawab, Merah Lembut = Belum, Kuning = Ragu) -->
                    <div class="max-h-[440px] overflow-y-auto pr-1">
                        <div class="grid grid-cols-5 gap-2">
                            <template x-for="item in daftarNomorTerfilter" :key="item.soal.id">
                                <button type="button" @click="pindah(item.idx)"
                                    class="flex h-11 items-center justify-center rounded-lg border-2 text-sm font-bold tabular transition"
                                    :class="kelasNomor(item.soal, item.idx)"
                                    x-text="item.idx + 1"></button>
                            </template>
                        </div>
                    </div>

                    <!-- Legenda Warna Ikonik CAT BKN -->
                    <div class="space-y-2 border-t pt-4 text-xs font-semibold"
                        :class="modeGelapUjian ? 'border-[#1D3054] text-slate-300' : 'border-[#EDE8DC] text-slate-700'">
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded bg-emerald-600"></span> Dijawab</span>
                            <span class="tabular" x-text="jumlahDijawab + ' soal'"></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded border border-rose-300 bg-rose-100"></span> Belum Dijawab</span>
                            <span class="tabular" x-text="jumlahBelumDijawab + ' soal'"></span>
                        </div>
                        <div class="flex items-center justify-between">
                            <span class="flex items-center gap-2"><span class="h-3.5 w-3.5 rounded bg-amber-300"></span> Ragu-Ragu</span>
                            <span class="tabular" x-text="jumlahRagu + ' soal'"></span>
                        </div>
                    </div>

                    <div class="rounded-xl border p-3.5 text-xs leading-relaxed"
                        :class="modeGelapUjian ? 'border-amber-400/30 bg-amber-500/10 text-amber-200' : 'border-amber-200 bg-[#FEF9EC] text-[#78350F]'">
                        Hanya sesi bersih <strong>0 pelanggaran</strong> yang masuk puncak Leaderboard Formasi, Provinsi &amp; Nasional.
                    </div>
                </div>
            </div>
        </aside>
    </main>
</div>

<script>
function mesinCatGame(config) {
    return {
        daftarSoal: config.daftarSoal,
        sisaDetik: config.sisaDetikAwal,
        simpanUrl: config.simpanUrl,
        pelanggaranUrl: config.pelanggaranUrl,
        jumlahPelanggaran: config.jumlahPelanggaranAwal,
        maksPelanggaran: config.maksPelanggaran,
        warnaPrimer: config.warnaPrimer,
        sudahMasukGame: false,
        sedangSubmit: false,
        tampilPeringatan: false,
        pesanPeringatan: '',
        indexSoal: 0,
        sorotAktif: false,
        ukuranFont: 'lg',
        modeGelapUjian: false,
        bukaNavMobile: false,
        filterSubtes: 'SEMUA',
        statusSimpan: '',
        timerHandle: null,
        terakhirPelanggaranMs: 0,

        get soalSaatIni() {
            return this.daftarSoal[this.indexSoal];
        },
        get jumlahDijawab() {
            return this.daftarSoal.filter(s => s.opsi_terpilih_id !== null).length;
        },
        get jumlahBelumDijawab() {
            return this.daftarSoal.length - this.jumlahDijawab;
        },
        get jumlahRagu() {
            return this.daftarSoal.filter(s => s.ditandai_ragu).length;
        },
        get persenDijawab() {
            if (!this.daftarSoal.length) return 0;
            return Math.round((this.jumlahDijawab / this.daftarSoal.length) * 100);
        },
        get kelasFontSoal() {
            return {
                'sm': 'text-[17px]',
                'lg': 'text-[19px] sm:text-[21px]',
                'xl': 'text-[22px] sm:text-[24px]',
                '2xl': 'text-[25px] sm:text-[27px]',
            }[this.ukuranFont] || 'text-[19px] sm:text-[21px]';
        },
        get kelasFontOpsi() {
            return {
                'sm': 'text-[15.5px]',
                'lg': 'text-[17px] sm:text-[18px]',
                'xl': 'text-[19px] sm:text-[20px]',
                '2xl': 'text-[21px] sm:text-[23px]',
            }[this.ukuranFont] || 'text-[17px] sm:text-[18px]';
        },
        get daftarSubtesUnik() {
            const peta = {};
            for (const s of this.daftarSoal) {
                const kode = s.subtes || 'UMUM';
                if (!peta[kode]) {
                    peta[kode] = { kode, total: 0, dijawab: 0 };
                }
                peta[kode].total++;
                if (s.opsi_terpilih_id !== null) peta[kode].dijawab++;
            }
            return Object.values(peta);
        },
        get daftarNomorTerfilter() {
            const hasil = [];
            for (let i = 0; i < this.daftarSoal.length; i++) {
                const s = this.daftarSoal[i];
                if (this.filterSubtes === 'SEMUA' || (s.subtes || 'UMUM') === this.filterSubtes) {
                    hasil.push({ soal: s, idx: i });
                }
            }
            return hasil;
        },
        pilihFilterSubtes(kode) {
            this.filterSubtes = kode;
            if (kode !== 'SEMUA') {
                const pertama = this.daftarSoal.findIndex(s => (s.subtes || 'UMUM') === kode);
                if (pertama >= 0) this.pindah(pertama);
            }
        },
        async mulaiGame() {
            try {
                if (document.documentElement.requestFullscreen) {
                    await document.documentElement.requestFullscreen();
                }
            } catch (e) { /* Tetap izinkan mulai jika browser menolak API fullscreen */ }

            this.sudahMasukGame = true;
            this.pasangLockdown();
            this.mulaiTimer();
            this.$nextTick(() => window.renderLucideIcons && window.renderLucideIcons());
        },
        pasangLockdown() {
            document.addEventListener('contextmenu', e => e.preventDefault());
            document.addEventListener('keydown', e => {
                const keyLower = e.key.toLowerCase();
                if ((e.ctrlKey || e.metaKey) && ['c', 'v', 'x', 'u', 'p', 's'].includes(keyLower)) {
                    e.preventDefault();
                    return;
                }
                if (e.key === 'F12') {
                    e.preventDefault();
                    return;
                }

                // Pintasan keyboard ramah CAT BKN
                if (!this.sudahMasukGame || this.tampilPeringatan || this.sedangSubmit) return;
                if (e.ctrlKey || e.metaKey || e.altKey) return;
                const tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
                if (['input', 'textarea', 'select'].includes(tag)) return;

                if (['a', 'b', 'c', 'd', 'e'].includes(keyLower)) {
                    const opsi = (this.soalSaatIni.opsi || []).find(o => String(o.label).toLowerCase() === keyLower);
                    if (opsi) {
                        e.preventDefault();
                        this.pilihOpsi(opsi.id);
                    }
                } else if (e.key === 'ArrowRight') {
                    e.preventDefault();
                    this.pindah(this.indexSoal + 1);
                } else if (e.key === 'ArrowLeft') {
                    e.preventDefault();
                    this.pindah(this.indexSoal - 1);
                } else if (keyLower === 'r') {
                    e.preventDefault();
                    this.toggleRagu();
                }
            });
            document.addEventListener('visibilitychange', () => {
                if (document.hidden && this.sudahMasukGame && !this.sedangSubmit) {
                    this.laporPelanggaran('pindah_tab', 'Anda berpindah tab saat ujian berlangsung.');
                }
            });
            window.addEventListener('blur', () => {
                if (this.sudahMasukGame && !this.sedangSubmit && !this.tampilPeringatan) {
                    this.laporPelanggaran('kehilangan_fokus', 'Jendela ujian kehilangan fokus.');
                }
            });
            document.addEventListener('fullscreenchange', () => {
                if (!document.fullscreenElement && this.sudahMasukGame && !this.sedangSubmit) {
                    this.laporPelanggaran('keluar_fullscreen', 'Anda keluar dari mode layar penuh.');
                }
            });
            window.addEventListener('beforeunload', e => {
                if (this.sudahMasukGame && !this.sedangSubmit) {
                    e.preventDefault();
                    e.returnValue = '';
                }
            });
            history.pushState({ ujianTerkunci: true }, '', window.location.href);
            window.addEventListener('popstate', () => {
                if (this.sudahMasukGame && !this.sedangSubmit) {
                    history.pushState({ ujianTerkunci: true }, '', window.location.href);
                    this.laporPelanggaran('kehilangan_fokus', 'Anda tidak dapat keluar sebelum ujian selesai atau waktu habis.');
                }
            });
        },
        async laporPelanggaran(jenis, keterangan) {
            const sekarang = Date.now();
            if (sekarang - this.terakhirPelanggaranMs < 2500) return;
            this.terakhirPelanggaranMs = sekarang;

            try {
                const resp = await fetch(this.pelanggaranUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({ jenis, keterangan })
                });
                const data = await resp.json();
                if (resp.ok && data.success) {
                    this.jumlahPelanggaran = data.jumlah_pelanggaran;
                    if (data.auto_selesai && data.redirect_url) {
                        this.sedangSubmit = true;
                        window.location.href = data.redirect_url;
                        return;
                    }
                    this.pesanPeringatan = keterangan + ' Tetap berada di layar ujian agar tidak otomatis dikumpulkan.';
                    this.tampilPeringatan = true;
                }
            } catch (e) {}
        },
        async kembaliKeFullscreen() {
            this.tampilPeringatan = false;
            try {
                if (!document.fullscreenElement && document.documentElement.requestFullscreen) {
                    await document.documentElement.requestFullscreen();
                }
            } catch (e) {}
        },
        mulaiTimer() {
            if (this.timerHandle) clearInterval(this.timerHandle);
            this.timerHandle = setInterval(() => {
                if (this.sisaDetik > 0) {
                    this.sisaDetik--;
                    this.soalSaatIni.durasi_detik = (this.soalSaatIni.durasi_detik || 0) + 1;
                } else {
                    clearInterval(this.timerHandle);
                    this.sedangSubmit = true;
                    this.$refs.formSelesai.submit();
                }
            }, 1000);
        },
        konfirmasiSelesai() {
            const belum = this.jumlahBelumDijawab;
            const ragu = this.jumlahRagu;
            let pesan = 'Semua soal telah dijawab. Yakin ingin mengumpulkan dan melihat rapor?';
            if (belum > 0) {
                pesan = `Masih ada ${belum} soal belum dijawab` + (ragu > 0 ? ` dan ${ragu} ditandai ragu-ragu` : '') + '. Yakin ingin mengumpulkan sekarang?';
            } else if (ragu > 0) {
                pesan = `Semua soal terisi, tetapi ada ${ragu} soal ditandai ragu-ragu. Yakin ingin mengumpulkan sekarang?`;
            }

            if (window.Swal) {
                window.Swal.fire({
                    title: 'Kumpulkan Jawaban Ujian?',
                    text: pesan,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Kumpulkan',
                    cancelButtonText: 'Lanjutkan Ujian',
                    confirmButtonColor: '#059669',
                    cancelButtonColor: '#0B1F42'
                }).then(res => {
                    if (res.isConfirmed) {
                        this.sedangSubmit = true;
                        this.$refs.formSelesai.submit();
                    }
                });
            } else {
                this.sedangSubmit = true;
                this.$refs.formSelesai.submit();
            }
        },
        formatTimer(detik) {
            const h = Math.floor(detik / 3600);
            const m = Math.floor((detik % 3600) / 60);
            const s = detik % 60;
            return String(h).padStart(2, '0') + ':' + String(m).padStart(2, '0') + ':' + String(s).padStart(2, '0');
        },
        async simpanKeServer(soal) {
            this.statusSimpan = 'Menyimpan...';
            try {
                const resp = await fetch(this.simpanUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                    },
                    body: JSON.stringify({
                        soal_id: soal.id,
                        opsi_id: soal.opsi_terpilih_id,
                        ditandai_ragu: Boolean(soal.ditandai_ragu),
                        opsi_dicoret: soal.opsi_dicoret || [],
                        durasi_detik: soal.durasi_detik || 0
                    })
                });
                const data = await resp.json();
                if (resp.ok && data.success) {
                    this.statusSimpan = 'Tersimpan';
                    if (typeof data.sisa_detik === 'number') this.sisaDetik = data.sisa_detik;
                } else {
                    this.statusSimpan = 'Gagal menyimpan';
                }
            } catch (e) {
                this.statusSimpan = 'Gagal menyimpan';
            }
        },
        pilihOpsi(opsiId) {
            this.soalSaatIni.opsi_terpilih_id = opsiId;
            this.simpanKeServer(this.soalSaatIni);
        },
        toggleRagu() {
            this.soalSaatIni.ditandai_ragu = !this.soalSaatIni.ditandai_ragu;
            this.simpanKeServer(this.soalSaatIni);
        },
        toggleCoret(label) {
            const list = this.soalSaatIni.opsi_dicoret || [];
            this.soalSaatIni.opsi_dicoret = list.includes(label) ? list.filter(l => l !== label) : [...list, label];
            this.simpanKeServer(this.soalSaatIni);
        },
        isDicoret(label) {
            return (this.soalSaatIni.opsi_dicoret || []).includes(label);
        },
        pindah(target) {
            if (target >= 0 && target < this.daftarSoal.length) {
                this.simpanKeServer(this.soalSaatIni);
                this.indexSoal = target;
            }
        },
        simpanDanLanjutkan() {
            this.simpanKeServer(this.soalSaatIni);
            if (this.indexSoal < this.daftarSoal.length - 1) {
                this.indexSoal++;
            }
        },
        lewatkanSoal() {
            if (this.indexSoal < this.daftarSoal.length - 1) {
                this.indexSoal++;
            }
        },
        kelasOpsi(opsi) {
            const terpilih = this.soalSaatIni.opsi_terpilih_id === opsi.id;
            const dicoret = this.isDicoret(opsi.label);
            if (terpilih) {
                return (this.modeGelapUjian
                    ? 'border-emerald-400 bg-emerald-500/15 text-white shadow-xs'
                    : 'border-emerald-600 bg-emerald-50 text-[#0B1F42] shadow-xs') + (dicoret ? ' opacity-70' : '');
            }
            return (this.modeGelapUjian
                ? 'border-[#1D3054] bg-[#0B1830] text-slate-100 hover:border-sky-400/60 hover:bg-[#132547]'
                : 'border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#1D4ED8]/50 hover:bg-[#F2F6FC]') + (dicoret ? ' opacity-55' : '');
        },
        kelasNomor(s, idx) {
            const aktif = idx === this.indexSoal
                ? (this.modeGelapUjian ? ' ring-2 ring-sky-400 ring-offset-2 ring-offset-[#0E1B33]' : ' ring-2 ring-[#1D4ED8] ring-offset-2 ring-offset-[#FCFBF8]')
                : '';
            if (s.ditandai_ragu) {
                return 'border-amber-400 bg-amber-300 text-[#0B1F42]' + aktif;
            }
            if (s.opsi_terpilih_id !== null) {
                return 'border-emerald-600 bg-emerald-600 text-white' + aktif;
            }
            return (this.modeGelapUjian
                ? 'border-rose-500/40 bg-rose-950/50 text-rose-200 hover:bg-rose-900/50'
                : 'border-rose-200 bg-rose-50 text-rose-800 hover:bg-rose-100') + aktif;
        }
    };
}
</script>
@endsection
