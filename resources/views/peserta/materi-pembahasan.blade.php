@extends('layouts.dashboard')

@section('judul', 'Pembahasan - '.$sesi->paketTryout->judul)
@section('judul_halaman', 'Pembahasan Soal')

@section('konten')
<div x-data="pembahasanInteraktif({
    soalList: @js($barisSoal),
    subtesAwal: @js($subtesAwal),
    sesiId: {{ $sesi->id }},
    csrfToken: '{{ csrf_token() }}',
    namaPartner: @js($namaPartner)
})" class="space-y-6">

    {{-- HERO GAYA DASHBOARD --}}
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
                    <a href="{{ route('peserta.materi.index') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-sky-200 transition hover:text-amber-200">
                        <i data-lucide="arrow-left" class="h-3.5 w-3.5"></i>
                        <span>Materi &amp; Pembahasan</span>
                    </a>
                    <h1 class="mt-2 font-display text-2xl font-bold leading-tight tracking-tight text-white sm:text-[2rem]">
                        Pembahasan - {{ $sesi->paketTryout->judul }}
                    </h1>
                    <p class="mt-1.5 text-sm leading-relaxed text-sky-100/90">
                        Klik nomor soal untuk mengulik kunci jawaban, alasan tiap opsi A–E, dan rekomendasi video belajar.
                    </p>
                </div>

                <div class="relative flex shrink-0 flex-wrap items-center gap-2.5">
                    <a href="{{ route('rapor.tampil', $sesi) }}"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#FCFBF8] px-5 text-sm font-semibold text-[#0B1F42] shadow-sm transition hover:bg-[#F4F2EC]">
                        <i data-lucide="bar-chart-3" class="h-4 w-4 text-[#1D4ED8]"></i>
                        <span>Lihat Rapor</span>
                    </a>
                    <a href="{{ route('buku-kesalahan.index') }}"
                        class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#D97706] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#B45309]">
                        <i data-lucide="rotate-ccw" class="h-4 w-4"></i>
                        <span>Klinik Evaluasi</span>
                    </a>
                </div>
            </div>

            <div class="relative mt-6 grid grid-cols-2 gap-3 border-t border-white/15 pt-5 lg:grid-cols-4">
                <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3.5">
                    <div class="text-[11px] font-medium text-sky-200">Soal Terjawab</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $ringkasan['terjawab'] }}/{{ $ringkasan['total_paket'] }}</div>
                </div>
                <div class="rounded-2xl border border-emerald-300/35 bg-emerald-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-emerald-200">Benar</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $ringkasan['benar'] }}</div>
                </div>
                <div class="rounded-2xl border border-rose-300/35 bg-rose-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-rose-200">Salah</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $ringkasan['salah'] }}</div>
                </div>
                <div class="rounded-2xl border border-amber-300/35 bg-amber-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-amber-200">Skor</div>
                    <div class="mt-1 flex items-baseline gap-1.5">
                        <span class="font-display text-2xl font-bold tabular text-white">{{ $ringkasan['skor'] }}</span>
                        <span class="text-xs font-medium text-amber-100/80">/ {{ $ringkasan['maks'] }}</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- BAR FILTER INTERAKTIF --}}
    <section class="rounded-2xl border border-[#DDD6C7] bg-[#FCFBF8] p-4 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
                <button type="button" @click="setFilterEvaluasi('semua')" class="rounded-xl px-3.5 py-2 transition"
                    :class="filterEvaluasi === 'semua' ? 'bg-[#0B1F42] text-white' : 'bg-[#F4F2EC] text-[#0B1F42] hover:bg-[#E6E1D6]'">Semua</button>
                <button type="button" @click="setFilterEvaluasi('salah')" class="rounded-xl px-3.5 py-2 transition"
                    :class="filterEvaluasi === 'salah' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-800 hover:bg-rose-100'">Hanya Salah / Kosong</button>
                <button type="button" @click="setFilterEvaluasi('ceroboh')" class="rounded-xl px-3.5 py-2 transition"
                    :class="filterEvaluasi === 'ceroboh' ? 'bg-[#D97706] text-white' : 'bg-[#FEF9EC] text-[#8B5E15] hover:bg-amber-100'">Ganti Benar→Salah</button>
                <button type="button" @click="setFilterEvaluasi('lambat')" class="rounded-xl px-3.5 py-2 transition"
                    :class="filterEvaluasi === 'lambat' ? 'bg-[#1D4ED8] text-white' : 'bg-[#EEF3FB] text-[#1D4ED8] hover:bg-blue-100'">Lebih Lambat</button>
            </div>

            <div class="flex flex-wrap items-center gap-1.5 text-xs font-semibold">
                <button type="button" @click="setFilterSubtes('SEMUA')" class="rounded-lg px-3 py-1.5"
                    :class="filterSubtes === 'SEMUA' ? 'bg-[#0B1F42] text-white' : 'bg-[#F4F2EC] text-[#0B1F42]'">Semua Subtes</button>
                @foreach ($daftarSubtes as $kodeSub)
                    <button type="button" @click="setFilterSubtes(@js($kodeSub))" class="rounded-lg px-3 py-1.5"
                        :class="filterSubtes === @js($kodeSub) ? 'bg-[#1D4ED8] text-white' : 'bg-[#EEF3FB] text-[#0B1F42]'">{{ $kodeSub }}</button>
                @endforeach
                <button type="button" @click="modeTampil = modeTampil === 'fokus' ? 'semua' : 'fokus'"
                    class="ml-1 rounded-lg border border-[#C9D8EE] bg-[#FCFBF8] px-3 py-1.5 text-[#0B1F42] hover:border-[#1D4ED8]"
                    x-text="modeTampil === 'fokus' ? 'Lihat Semua Daftar' : 'Fokus Per Soal'"></button>
            </div>
        </div>
    </section>

    {{-- WORKSPACE FOKUS PER SOAL + NAVIGASI NOMOR --}}
    <div x-show="soalTerfilter.length === 0" x-cloak class="rounded-[22px] border border-dashed border-[#D8D1C2] bg-[#FCFBF8] p-10 text-center text-sm text-slate-600">
        Tidak ada soal yang cocok dengan filter ini. Klik <strong>Semua</strong> untuk melihat seluruh soal.
    </div>

    <div x-show="soalTerfilter.length > 0 && modeTampil === 'fokus'" class="grid gap-6 lg:grid-cols-12">
        {{-- Panel Soal Aktif --}}
        <section class="rounded-[24px] border border-[#DDD6C7] bg-[#FCFBF8] p-6 shadow-xs sm:p-8 lg:col-span-8">
            <template x-if="soalAktif">
                <div class="space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#EDE8DC] pb-4">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="rounded-xl bg-[#0B1F42] px-3.5 py-1.5 font-display text-sm font-bold text-white" x-text="'Soal No. ' + soalAktif.no"></span>
                            <span class="rounded-lg bg-[#EEF3FB] px-2.5 py-1 text-xs font-bold text-[#1D4ED8]" x-text="soalAktif.subtes"></span>
                            <span class="text-xs font-semibold text-slate-600" x-text="soalAktif.topik"></span>
                            <span class="rounded-md px-2 py-0.5 text-[11px] font-semibold"
                                :class="soalAktif.level_kesulitan === 'mudah' ? 'border border-emerald-200 bg-emerald-50 text-emerald-800' : (soalAktif.level_kesulitan === 'susah' ? 'border border-amber-300 bg-amber-50 text-[#8B5E15]' : 'border border-[#C9D8EE] bg-[#EEF3FB] text-[#1D4ED8]')"
                                x-text="soalAktif.level_label"></span>
                            <span x-show="soalAktif.sumber_referensi"
                                class="rounded-md border border-[#E6E1D6] bg-[#F4F2EC] px-2 py-0.5 text-[11px] font-medium text-slate-700"
                                x-text="soalAktif.sumber_referensi"></span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="rounded-full px-2.5 py-1 text-[11px] font-bold"
                                :class="soalAktif.is_benar ? 'bg-emerald-100 text-emerald-800' : (soalAktif.is_kosong ? 'bg-amber-100 text-[#8B5E15]' : 'bg-rose-100 text-rose-800')"
                                x-text="soalAktif.is_benar ? 'Benar (+' + soalAktif.skor + ')' : (soalAktif.is_kosong ? 'Kosong' : 'Salah (' + soalAktif.evaluasi + ')')"></span>
                            <button type="button" x-show="soalAktif.soal_id" @click="laporSoal(soalAktif.soal_id, soalAktif.no)"
                                class="inline-flex items-center gap-1 rounded-lg border border-[#DDD7C8] bg-[#F4F2EC] px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:border-rose-300 hover:text-rose-700">
                                <i data-lucide="flag" class="h-3 w-3"></i>
                                <span>Lapor</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 text-xs font-semibold text-slate-600">
                        <span>Jawaban Kamu: <strong class="text-[#0B1F42]" x-text="soalAktif.jawaban_label"></strong></span>
                        <span>Kunci: <strong class="text-emerald-700" x-text="soalAktif.kunci_label"></strong></span>
                        <span>Waktu: <strong class="tabular text-[#0B1F42]" x-text="soalAktif.waktu_anda + ' dtk'"></strong> (Top 1%: <span class="tabular" x-text="soalAktif.waktu_topper + ' dtk'"></span>)</span>
                    </div>

                    <div class="text-base font-medium leading-[1.85] text-[#0B1F42] sm:text-lg" x-text="soalAktif.pertanyaan"></div>

                    <div class="space-y-2.5">
                        <template x-for="opsi in soalAktif.opsi_detail" :key="opsi.label">
                            <div class="rounded-2xl border-2 px-4 py-3.5 text-sm"
                                :class="opsi.is_benar ? 'border-emerald-400 bg-emerald-50/80' : (opsi.dipilih ? 'border-rose-400 bg-rose-50/80' : 'border-[#E6E1D6] bg-[#F8F6F0]')">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="font-semibold" :class="opsi.is_benar ? 'text-emerald-900' : 'text-[#0B1F42]'">
                                        <span class="mr-1 font-bold" x-text="opsi.label + '.'"></span>
                                        <span x-text="opsi.isi"></span>
                                        <span x-show="opsi.dipilih" class="ml-1.5 rounded bg-[#0B1F42] px-1.5 py-0.5 text-[10px] text-white">Pilihanmu</span>
                                        <span x-show="opsi.is_benar" class="ml-1 rounded bg-emerald-600 px-1.5 py-0.5 text-[10px] text-white">Kunci</span>
                                    </div>
                                    <span class="shrink-0 rounded-md bg-[#ECE8DE] px-2 py-0.5 text-[11px] font-bold tabular text-[#0B1F42]" x-text="opsi.poin + ' poin'"></span>
                                </div>
                                <p x-show="opsi.penjelasan" class="mt-1.5 text-xs leading-relaxed text-slate-600" x-text="opsi.penjelasan"></p>
                            </div>
                        </template>
                    </div>

                    <div class="rounded-2xl border border-emerald-200 bg-emerald-50/80 p-4 text-sm leading-relaxed text-emerald-950">
                        <strong x-text="'Pembahasan Kunci ' + soalAktif.kunci_label + ': '"></strong>
                        <span x-text="soalAktif.pembahasan"></span>
                    </div>

                    <template x-if="!soalAktif.is_benar && soalAktif.video_mr_bayu">
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-amber-300 bg-[#FEF9EC] p-4 text-xs">
                            <div class="font-medium text-[#78350F]">
                                Rekomendasi Video <span x-text="namaPartner"></span>: <strong x-text="soalAktif.video_mr_bayu.judul"></strong>
                            </div>
                            <a :href="soalAktif.video_mr_bayu.url" target="_blank" rel="noopener"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-[#C27803] px-4 py-2 font-semibold text-white hover:bg-[#9A5B02]">
                                <i data-lucide="play" class="h-3.5 w-3.5"></i>
                                <span>Tonton Video</span>
                            </a>
                        </div>
                    </template>

                    <div class="flex items-center justify-between gap-3 border-t border-[#EDE8DC] pt-5">
                        <button type="button" @click="geser(-1)" :disabled="indeksAktif <= 0"
                            class="inline-flex items-center gap-1.5 rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-4 py-2.5 text-sm font-bold text-[#0B1F42] hover:bg-[#F4F2EC] disabled:opacity-40">
                            <i data-lucide="arrow-left" class="h-4 w-4"></i>
                            <span>Sebelumnya</span>
                        </button>
                        <span class="text-xs font-semibold tabular text-slate-500" x-text="(indeksAktif + 1) + ' / ' + soalTerfilter.length"></span>
                        <button type="button" @click="geser(1)" :disabled="indeksAktif >= soalTerfilter.length - 1"
                            class="inline-flex items-center gap-1.5 rounded-xl bg-[#0B1F42] px-4 py-2.5 text-sm font-bold text-white hover:bg-[#1D4ED8] disabled:opacity-40">
                            <span>Berikutnya</span>
                            <i data-lucide="arrow-right" class="h-4 w-4"></i>
                        </button>
                    </div>
                </div>
            </template>
        </section>

        {{-- Navigasi Nomor Soal --}}
        <aside class="lg:col-span-4">
            <div class="space-y-4 rounded-[24px] border border-[#DDD6C7] bg-[#FCFBF8] p-5 shadow-xs lg:sticky lg:top-6">
                <h2 class="font-display text-base font-bold text-[#0B1F42]">Pilih Nomor Soal</h2>
                <div class="max-h-[460px] overflow-y-auto pr-1">
                    <div class="grid grid-cols-5 gap-2">
                        <template x-for="(item, idx) in soalTerfilter" :key="item.no">
                            <button type="button" @click="indeksAktif = idx"
                                class="flex h-11 items-center justify-center rounded-lg border-2 text-sm font-bold tabular transition"
                                :class="kelasNomor(item, idx)"
                                x-text="item.no"></button>
                        </template>
                    </div>
                </div>
                <div class="flex flex-wrap gap-3 border-t border-[#EDE8DC] pt-3 text-xs font-semibold text-slate-600">
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-emerald-600"></span> Benar</span>
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded border border-rose-300 bg-rose-100"></span> Salah</span>
                    <span class="flex items-center gap-1.5"><span class="h-3 w-3 rounded bg-amber-300"></span> Kosong</span>
                </div>
            </div>
        </aside>
    </div>

    {{-- MODE DAFTAR SEMUA SOAL --}}
    <div x-show="soalTerfilter.length > 0 && modeTampil === 'semua'" x-cloak class="space-y-4">
        <template x-for="item in soalTerfilter" :key="'all-' + item.no">
            <article class="rounded-[22px] border border-[#DDD6C7] bg-[#FCFBF8] p-5 shadow-xs">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="rounded-lg bg-[#0B1F42] px-2.5 py-1 text-xs font-bold text-white" x-text="'#' + item.no"></span>
                        <span class="text-xs font-bold text-[#1D4ED8]" x-text="item.subtes + ' — ' + item.topik"></span>
                        <span class="rounded-md px-2 py-0.5 text-[10.5px] font-semibold"
                            :class="item.level_kesulitan === 'mudah' ? 'border border-emerald-200 bg-emerald-50 text-emerald-800' : (item.level_kesulitan === 'susah' ? 'border border-amber-300 bg-amber-50 text-[#8B5E15]' : 'border border-[#C9D8EE] bg-[#EEF3FB] text-[#1D4ED8]')"
                            x-text="item.level_label"></span>
                        <span x-show="item.sumber_referensi"
                            class="rounded-md border border-[#E6E1D6] bg-[#F4F2EC] px-2 py-0.5 text-[10.5px] font-medium text-slate-700"
                            x-text="item.sumber_referensi"></span>
                    </div>
                    <span class="rounded-full px-2.5 py-0.5 text-[11px] font-bold"
                        :class="item.is_benar ? 'bg-emerald-100 text-emerald-800' : (item.is_kosong ? 'bg-amber-100 text-[#8B5E15]' : 'bg-rose-100 text-rose-800')"
                        x-text="item.is_benar ? 'Benar' : (item.is_kosong ? 'Kosong' : 'Salah')"></span>
                </div>
                <p class="mt-3 text-sm leading-relaxed text-[#0B1F42]" x-text="item.pertanyaan"></p>
                <div class="mt-3 rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 text-xs leading-relaxed text-emerald-950">
                    <strong x-text="'Kunci ' + item.kunci_label + ': '"></strong>
                    <span x-text="item.pembahasan"></span>
                </div>
            </article>
        </template>
    </div>
</div>

<script>
function pembahasanInteraktif(cfg) {
    return {
        soalList: cfg.soalList || [],
        filterSubtes: cfg.subtesAwal || 'SEMUA',
        filterEvaluasi: 'semua',
        modeTampil: 'fokus',
        indeksAktif: 0,
        namaPartner: cfg.namaPartner,

        get soalTerfilter() {
            return this.soalList.filter(s => {
                const subOk = this.filterSubtes === 'SEMUA' || s.subtes === this.filterSubtes;
                if (!subOk) return false;
                if (this.filterEvaluasi === 'salah') return !s.is_benar;
                if (this.filterEvaluasi === 'ceroboh') return Boolean(s.ganti_benar_ke_salah);
                if (this.filterEvaluasi === 'lambat') return Number(s.waktu_anda || 0) > Number(s.waktu_topper || 0);
                return true;
            });
        },
        get soalAktif() {
            return this.soalTerfilter[this.indeksAktif] || this.soalTerfilter[0] || null;
        },
        setFilterSubtes(kode) {
            this.filterSubtes = kode;
            this.indeksAktif = 0;
        },
        setFilterEvaluasi(mode) {
            this.filterEvaluasi = mode;
            this.indeksAktif = 0;
        },
        geser(delta) {
            const baru = this.indeksAktif + delta;
            if (baru >= 0 && baru < this.soalTerfilter.length) {
                this.indeksAktif = baru;
            }
        },
        kelasNomor(item, idx) {
            const aktif = idx === this.indeksAktif ? ' ring-2 ring-[#1D4ED8] ring-offset-2 ring-offset-[#FCFBF8]' : '';
            if (item.is_benar) return 'border-emerald-600 bg-emerald-600 text-white' + aktif;
            if (item.is_kosong) return 'border-amber-400 bg-amber-300 text-[#0B1F42]' + aktif;
            return 'border-rose-300 bg-rose-50 text-rose-800 hover:bg-rose-100' + aktif;
        },
        async laporSoal(soalId, nomor) {
            if (!window.Swal) return;
            const hasil = await window.Swal.fire({
                title: `Laporkan Soal #${nomor}`,
                html: `
                    <select id="swal-kat-lapor" class="swal2-input" style="font-size:14px;width:85%">
                        <option value="kunci_salah">Kunci Jawaban Meragukan</option>
                        <option value="soal_ambigu">Redaksi Soal Ambigu</option>
                        <option value="typo">Kesalahan Ketik / Format</option>
                        <option value="lainnya">Lainnya</option>
                    </select>
                    <textarea id="swal-catatan-lapor" class="swal2-textarea" placeholder="Jelaskan letak kendala soal minimal 8 karakter..." style="font-size:14px;width:85%"></textarea>
                `,
                showCancelButton: true,
                confirmButtonText: 'Kirim Laporan',
                cancelButtonText: 'Batal',
                confirmButtonColor: '#0B1F42',
                preConfirm: () => {
                    const kategori = document.getElementById('swal-kat-lapor').value;
                    const catatan = document.getElementById('swal-catatan-lapor').value.trim();
                    if (catatan.length < 8) {
                        window.Swal.showValidationMessage('Catatan minimal 8 karakter.');
                        return false;
                    }
                    return { kategori, catatan };
                }
            });
            if (!hasil.isConfirmed || !hasil.value) return;
            const resp = await fetch(`/soal/${soalId}/lapor`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': cfg.csrfToken,
                },
                body: JSON.stringify({
                    sesi_ujian_id: cfg.sesiId,
                    kategori: hasil.value.kategori,
                    catatan: hasil.value.catatan,
                }),
            });
            const json = await resp.json();
            if (window.JebolinModal) {
                if (resp.ok) window.JebolinModal.toastSukses(json.message || 'Laporan soal terkirim.');
                else window.JebolinModal.toastGalat(json.message || 'Gagal mengirim laporan.');
            }
        }
    };
}
</script>
@endsection
