@extends('layouts.utama')

@section('judul', 'Cek Formasi CPNS 2026, P/L 2024, Proyeksi 2027 & BPS — jebolin.com')
@section('deskripsi', 'Cek gratis '.number_format($stat['total_formasi'], 0, ',', '.').' formasi SSCASN resmi lengkap dengan data P/L 2024, perbandingan BKN 2026, proyeksi 2027, kisi SKB PANRB B/5457, dan simulasi THP vs biaya hidup BPS.')
@section('canonical', route('publik.cek-formasi'))

@push('seo_schema')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "WebApplication",
    "name": "Cek Formasi CPNS 2024, 2026 & Proyeksi 2027 — jebolin.com",
    "url": "{{ route('publik.cek-formasi') }}",
    "applicationCategory": "EducationalApplication",
    "operatingSystem": "Web",
    "offers": { "@@type": "Offer", "price": "0", "priceCurrency": "IDR" },
    "description": "Mesin pencari formasi CPNS per jurusan dan provinsi lengkap dengan P/L 2024, kisi-kisi SKB PANRB B/5457, dan THP vs biaya hidup BPS 38 provinsi."
}
</script>
@endpush

@section('konten')
@include('partials.navbar-utama')

<main class="bg-[#F4F2EC] pb-20 text-[#0B1F42] dark:bg-[#060C1A] dark:text-white" x-data="cekFormasiPublik({
    apiFormasiUrl: '{{ route('api.v1.formasi.index') }}',
    apiDetailBaseUrl: '{{ url('/api/v1/formasi') }}'
})">
    {{-- Hero Berbasis Multi-Sumber Data BKN, PANRB & BPS --}}
    <section class="border-b border-[#0B1F42]/15 bg-gradient-to-br from-[#081733] via-[#0E2759] to-[#133A85] py-16 text-white sm:py-20">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h1 class="max-w-3xl font-display text-3xl font-bold leading-tight tracking-tight text-white sm:text-4xl">
                Data Formasi CPNS 2024, 2026 &amp; Proyeksi 2027 — Terbuka &amp; Terverifikasi
            </h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-sky-100/90 sm:text-base">
                Telusuri {{ number_format($stat['total_formasi'], 0, ',', '.') }} formasi SSCASN resmi, bandingkan P/L 2024, kisi-kisi SKB PANRB B/5457, serta simulasi THP masa CPNS terhadap biaya hidup BPS 38 provinsi.
            </p>

            <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4">
                    <div class="text-[11px] font-medium text-sky-200">Formasi Terindeks 2026</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ number_format($stat['total_formasi'], 0, ',', '.') }}</div>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4">
                    <div class="text-[11px] font-medium text-amber-200">Referensi Skor P/L 2024</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-amber-300">{{ $ringkasanReferensi['riwayat_2024'] ?? 0 }} jabatan</div>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4">
                    <div class="text-[11px] font-medium text-emerald-200">Kisi SKB PANRB B/5457</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $ringkasanReferensi['kisi_panrb'] ?? 0 }} rumpun</div>
                </div>
                <div class="rounded-2xl border border-white/15 bg-white/10 p-4">
                    <div class="text-[11px] font-medium text-sky-200">Biaya Hidup BPS Susenas</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $ringkasanReferensi['provinsi_bps'] ?? 38 }} provinsi</div>
                </div>
            </div>
        </div>
    </section>

    {{-- Panel Pencarian Publik Tanpa Login --}}
    <section class="mx-auto -mt-8 max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] p-6 shadow-lg dark:border-white/15 dark:bg-[#0D1A33]">
            {{-- Filter Cepat Segmen Raksasa 2026 --}}
            @if (! empty($segmenRaksasa))
                <div class="mb-4 flex flex-wrap items-center gap-2 border-b border-[#EDE8DC] pb-4 dark:border-white/10">
                    <span class="text-xs font-semibold text-slate-600 dark:text-slate-300">Segmen Terbesar 2026:</span>
                    @foreach ($segmenRaksasa as $seg)
                        <button type="button" @click="q = @js($seg['instansi']); cari();"
                            class="rounded-xl border px-3 py-1.5 text-[11px] font-semibold transition"
                            :class="q === @js($seg['instansi']) ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white' : 'border-[#D8D1C2] bg-[#F4F2EC] text-[#0B1F42] hover:border-[#1D4ED8] dark:border-white/15 dark:bg-[#071126] dark:text-sky-100'">
                            {{ $seg['label'] }}
                            <span class="ml-1 tabular opacity-80">{{ number_format((int) $seg['kuota_2026'], 0, ',', '.') }}</span>
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-5">
                <input x-model="q" @input.debounce.300ms="cari()" type="text" placeholder="Cari instansi, jabatan, atau jurusan..."
                    class="rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-4 py-2.5 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none dark:border-white/15 dark:bg-[#071126] dark:text-white lg:col-span-2">
                <select x-model="provinsi" @change="cari()"
                    class="rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3 py-2.5 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none dark:border-white/15 dark:bg-[#071126] dark:text-white">
                    <option value="">Semua Provinsi</option>
                    @foreach ($provinsiList as $prov)
                        <option value="{{ $prov }}">{{ $prov }}</option>
                    @endforeach
                </select>
                <select x-model="jenjang" @change="cari()"
                    class="rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3 py-2.5 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none dark:border-white/15 dark:bg-[#071126] dark:text-white">
                    <option value="">Semua Jenjang</option>
                    <option value="SLTA / SMA / SMK / MA">SLTA / SMA / SMK</option>
                    <option value="Diploma III (D-III)">D-III</option>
                    <option value="D-IV / S-1">D-IV / S-1</option>
                    <option value="Profesi">Profesi</option>
                    <option value="Magister (S-2)">S-2</option>
                </select>
                <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 py-2.5 text-xs font-semibold transition"
                    :class="eksklusif ? 'border-emerald-500 bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200' : 'border-[#D8D1C2] bg-[#F4F2EC] text-[#0B1F42] dark:border-white/15 dark:bg-[#071126] dark:text-slate-200'">
                    <input type="checkbox" x-model="eksklusif" @change="cari()" class="h-4 w-4 rounded text-emerald-600">
                    <span>Eksklusif ≤2 Jurusan</span>
                </label>
            </div>

            <div class="mt-4 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600 dark:text-slate-300">
                <span>Menampilkan <strong class="text-[#0B1F42] dark:text-white" x-text="hasil.length"></strong> formasi · Sumber: SSCASN BKN, Pengumuman 2024, PANRB B/5457 &amp; BPS</span>
                <div class="flex items-center gap-3">
                    <button type="button" x-show="q || provinsi || jenjang || eksklusif" @click="q=''; provinsi=''; jenjang=''; eksklusif=false; cari();" class="font-semibold text-slate-500 hover:underline">Reset Filter</button>
                    <a href="{{ route('kalkulator.skd-skb') }}" class="font-semibold text-[#C27803] hover:underline">Kalkulator 40% + 60% →</a>
                    <a href="{{ route('daftar') }}" class="rounded-lg bg-[#0B1F42] px-3 py-1.5 font-semibold text-white hover:bg-[#1D4ED8] dark:bg-sky-400 dark:text-slate-950">Daftar &amp; Kunci Formasi</a>
                </div>
            </div>
        </div>

        <div x-show="loading" class="mt-6 rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] py-12 text-center text-sm text-slate-600 dark:border-white/10 dark:bg-[#0D1A33] dark:text-slate-300">
            Menyaring formasi...
        </div>

        <div x-show="!loading" class="mt-6 grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            <template x-for="item in hasil" :key="item.id">
                <article class="flex flex-col justify-between rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 shadow-xs dark:border-white/10 dark:bg-[#0D1A33]">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex min-w-0 items-center gap-2.5">
                                <img :src="item.logo_url" :alt="item.ins_nm" loading="lazy" class="h-9 w-9 shrink-0 rounded-lg bg-[#F4F2EC] object-contain p-1">
                                <div class="min-w-0">
                                    <div class="truncate text-[11px] font-semibold text-[#1D4ED8] dark:text-sky-300" x-text="item.ins_nm"></div>
                                    <h2 class="truncate font-display text-sm font-bold text-[#0B1F42] dark:text-white" x-text="item.jp_nama"></h2>
                                </div>
                            </div>
                            <span class="shrink-0 rounded-lg bg-[#FEF9EC] px-2 py-0.5 text-[10px] font-bold text-[#8B5E15]" x-text="'Kuota ' + item.jml_formasi"></span>
                        </div>
                        <div class="mt-3 flex flex-wrap gap-1.5 text-[11px]">
                            <span class="rounded-md bg-[#EEF3FB] px-2 py-0.5 font-semibold text-[#0B1F42]" x-text="item.provinsi"></span>
                            <span x-show="item.is_eksklusif_jurusan" class="rounded-md bg-emerald-50 px-2 py-0.5 font-semibold text-emerald-800">Eksklusif ≤2 Jurusan</span>
                        </div>
                        <p class="mt-2 line-clamp-2 text-xs text-slate-600 dark:text-slate-300" x-text="item.pendidikan_nm"></p>
                        <p class="mt-1.5 text-xs font-semibold text-[#8B5E15] dark:text-amber-300" x-text="item.gaji_label"></p>
                    </div>
                    <div class="mt-4 flex gap-2 border-t border-[#EDE8DC] pt-3 dark:border-white/10">
                        <button type="button" @click="bukaDetailPublik(item.id)"
                            class="flex-1 rounded-xl border border-[#C9D8EE] bg-[#EEF3FB] py-2 text-center text-xs font-semibold text-[#0B1F42] transition hover:border-[#1D4ED8]">
                            Detail P/L, SKB &amp; BPS
                        </button>
                        <a href="{{ route('daftar', ['fokus' => 'cpns']) }}" class="flex-1 rounded-xl bg-[#0B1F42] py-2 text-center text-xs font-semibold text-white transition hover:bg-[#1D4ED8] dark:bg-sky-400 dark:text-slate-950">
                            Kunci Formasi
                        </a>
                    </div>
                </article>
            </template>
        </div>

        {{-- Aturan & Jadwal Resmi CPNS 2026–2027 (Tanpa Fitur Sanggah) --}}
        @if (! empty($aturanTerbaru))
            <section class="mt-10 grid gap-5 lg:grid-cols-12">
                <div class="rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] p-6 dark:border-white/10 dark:bg-[#0D1A33] lg:col-span-7">
                    <h2 class="font-display text-lg font-bold text-[#0B1F42] dark:text-white">Pembaruan Aturan CPNS 2026–2027</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $aturanTerbaru['sumber'] ?? '' }}</p>
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        @foreach ($aturanTerbaru['ringkasan_aturan'] ?? [] as $at)
                            <div class="rounded-xl border border-[#EDE8DC] bg-[#F4F2EC]/80 p-3.5 text-xs dark:border-white/10 dark:bg-[#071126]">
                                <div class="font-bold text-[#0B1F42] dark:text-white">{{ $at['judul'] }}</div>
                                <p class="mt-1 leading-relaxed text-slate-600 dark:text-slate-300">{{ $at['keterangan'] }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="rounded-[24px] border border-[#0B1F42]/15 bg-gradient-to-br from-[#081733] to-[#133A85] p-6 text-white lg:col-span-5">
                    <h2 class="font-display text-lg font-bold text-white">Linimasa Seleksi 2026–2027</h2>
                    <ul class="mt-4 space-y-3 text-xs">
                        @foreach ($aturanTerbaru['jadwal'] ?? [] as $jd)
                            <li class="flex items-center justify-between gap-3 rounded-xl border border-white/15 bg-white/10 px-4 py-3">
                                <div>
                                    <div class="font-bold text-white">{{ $jd['tahap'] }}</div>
                                    <div class="mt-0.5 text-sky-200">{{ $jd['tanggal'] }}</div>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[10px] font-bold {{ $jd['status'] === 'berikutnya' ? 'bg-[#D97706] text-white' : ($jd['status'] === 'selesai' ? 'bg-emerald-500/25 text-emerald-200' : 'bg-white/15 text-sky-100') }}">
                                    {{ $jd['status'] === 'berikutnya' ? 'Fokus Berikutnya' : ($jd['status'] === 'selesai' ? 'Selesai' : 'Mendatang') }}
                                </span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </section>
        @endif
    </section>

    {{-- Modal Detail Publik (P/L 2024, BKN 2026, PANRB B/5457, THP vs BPS) --}}
    <div x-show="modalDetail" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/65 p-4 backdrop-blur-xs" @click.self="modalDetail = false">
        <div class="flex max-h-[88vh] w-full max-w-2xl flex-col overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] shadow-2xl">
            <div class="flex items-center justify-between bg-[#0B1F42] px-6 py-4 text-white">
                <div class="min-w-0">
                    <div class="truncate text-xs font-semibold text-amber-300" x-text="detail?.ins_nm || 'Memuat...'"></div>
                    <h3 class="truncate font-display text-lg font-bold" x-text="detail?.jp_nama || 'Detail Formasi'"></h3>
                </div>
                <button type="button" @click="modalDetail = false" class="rounded-lg bg-white/15 px-3 py-1.5 text-xs font-semibold hover:bg-white/25">Tutup</button>
            </div>
            <div class="flex-1 space-y-4 overflow-y-auto p-6 text-xs">
                <div x-show="!detail" class="py-10 text-center text-slate-500">Memuat data 2024, 2026, PANRB &amp; BPS...</div>
                <template x-if="detail">
                    <div class="space-y-4">
                        <div class="grid grid-cols-3 gap-2.5">
                            <div class="rounded-xl border border-[#C9D8EE] bg-[#EEF3FB] p-3">
                                <div class="text-[10px] font-semibold text-[#1D4ED8]">Ambang 2024</div>
                                <div class="mt-0.5 font-display text-lg font-bold tabular" x-text="detail.ambang_aman_2024?.ambang_aman || '-'"></div>
                            </div>
                            <div class="rounded-xl border border-amber-200 bg-[#FEF9EC] p-3">
                                <div class="text-[10px] font-semibold text-[#8B5E15]">Target 2027</div>
                                <div class="mt-0.5 font-display text-lg font-bold tabular" x-text="detail.proyeksi_2027?.skor_target || '-'"></div>
                            </div>
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3">
                                <div class="text-[10px] font-semibold text-emerald-800">THP CPNS (80%)</div>
                                <div class="mt-0.5 font-display text-sm font-bold tabular" x-text="detail.simulasi_thp_bps ? 'Rp' + fmt(detail.simulasi_thp_bps.thp_cpns) : '-'"></div>
                            </div>
                        </div>
                        <template x-if="detail.riwayat_2024">
                            <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC] p-3.5">
                                <div class="font-bold text-[#0B1F42]" x-text="'P/L 2024: Terendah ' + detail.riwayat_2024.pl_terendah + ' · Median ' + detail.riwayat_2024.pl_median + ' · Tertinggi ' + detail.riwayat_2024.pl_tertinggi"></div>
                                <div class="mt-1 text-[11px] text-slate-600" x-text="detail.riwayat_2024.sumber"></div>
                            </div>
                        </template>
                        <template x-if="detail.simulasi_thp_bps">
                            <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC] p-3.5">
                                <div class="font-bold text-[#0B1F42]" x-text="'BPS ' + detail.simulasi_thp_bps.bps_provinsi + ' (Susenas 2025): Rp' + fmt(detail.simulasi_thp_bps.bps_2025) + '/kapita · Est. Lajang Kota Rp' + fmt(detail.simulasi_thp_bps.biaya_lajang_kota)"></div>
                                <div class="mt-1 text-[11px] text-slate-600" x-text="detail.simulasi_thp_bps.regulasi_gapok + ' · ' + detail.simulasi_thp_bps.perpres_tukin"></div>
                            </div>
                        </template>
                        <template x-if="detail.kisi_skb?.nomor_surat">
                            <div class="rounded-xl border border-[#C9D8EE] bg-[#EEF3FB]/60 p-3.5">
                                <div class="font-bold text-[#0B1F42]" x-text="'Kisi SKB Resmi (' + detail.kisi_skb.nomor_surat + ') — ' + detail.kisi_skb.format_skb_label"></div>
                                <p class="mt-1 text-[11px] text-slate-700" x-text="'Umum: ' + (detail.kisi_skb.kemampuan_umum || []).join('; ')"></p>
                                <p class="mt-1 text-[11px] text-slate-700" x-text="'Khusus: ' + (detail.kisi_skb.kemampuan_khusus || []).join('; ')"></p>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </div>
    </div>
</main>

@include('partials.footer-utama')

<script>
function cekFormasiPublik(cfg) {
    return {
        q: '',
        provinsi: '',
        jenjang: '',
        eksklusif: false,
        loading: false,
        hasil: [],
        modalDetail: false,
        detail: null,
        init() { this.cari(); },
        fmt(n) { return new Intl.NumberFormat('id-ID').format(Number(n || 0)); },
        async cari() {
            this.loading = true;
            try {
                const p = new URLSearchParams({ jalur: 'cpns', include_meta: '0', limit: '24' });
                if (this.q) p.set('q', this.q);
                if (this.provinsi) p.set('provinsi', this.provinsi);
                if (this.jenjang) p.set('jenjang', this.jenjang);
                if (this.eksklusif) p.set('eksklusif_jurusan', '1');
                const r = await fetch(`${cfg.apiFormasiUrl}?${p.toString()}`);
                const j = await r.json();
                this.hasil = j.data || [];
            } finally {
                this.loading = false;
            }
        },
        async bukaDetailPublik(id) {
            this.modalDetail = true;
            this.detail = null;
            const r = await fetch(`${cfg.apiDetailBaseUrl}/${id}`);
            const j = await r.json();
            if (j.success && j.data) this.detail = j.data;
        }
    };
}
</script>
@endsection
