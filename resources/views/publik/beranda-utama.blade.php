@extends('layouts.utama')

@section('judul', 'jebolin.com — Latihan Seleksi ASN, BUMN, PPPK, Kedinasan & PTN')

@section('konten')
@include('partials.navbar-utama')

<div x-data="{
    modalFokus: false,
    tahapAktif: 0,
    ekoAktif: 0,
    materiTab: 'TIU',
    barisTerbuka: 'TIU-Deret Angka & Pola Bilangan',
    soalIndex: 0,
    jawabanDemo: {},
    soalDemo: [
        {
            kode: 'TWK',
            judul: 'Penalaran Kasus · Integritas Pelayanan',
            pertanyaan: 'Seorang pejabat pengadaan menemukan bahwa vendor yang menawarkan harga terendah dimiliki oleh sepupu kandungnya, namun seluruh dokumen lelang vendor tersebut sah dan memenuhi spesifikasi teknis. Tindakan yang paling tepat sesuai asas akuntabilitas dan bebas konflik kepentingan adalah...',
            opsi: [
                { huruf: 'A', teks: 'Meloloskan vendor tersebut secara diam-diam karena harganya menghemat anggaran negara.', poin: 0, ulas: 'Keliru. Menghemat anggaran tidak membenarkan pelanggaran transparansi dan menyembunyikan potensi konflik kepentingan.' },
                { huruf: 'B', teks: 'Langsung menggugurkan vendor tersebut agar tidak menimbulkan kecurigaan publik.', poin: 0, ulas: 'Keliru. Keputusan sepihak tanpa dasar pelanggaran justru melanggar asas keadilan dan kepastian hukum.' },
                { huruf: 'C', teks: 'Melaporkan hubungan keluarga secara tertulis kepada atasan dan mengundurkan diri dari tim penilai tender tersebut.', poin: 5, ulas: 'Tepat! Pengungkapan konflik kepentingan (conflict of interest disclosure) lalu menarik diri menjaga objektivitas sekaligus keadilan bagi seluruh peserta.' },
                { huruf: 'D', teks: 'Meminta rekan satu tim menandatangani berita acara tanpa melaporkan hubungan keluarga.', poin: 0, ulas: 'Keliru. Menghindari tanggung jawab tanda tangan tidak menghapus konflik kepentingan yang sedang terjadi.' },
                { huruf: 'E', teks: 'Menaikkan skor teknis vendor lain agar pemenangnya bukan keluarga sendiri.', poin: 0, ulas: 'Keliru. Memanipulasi penilaian untuk tujuan apa pun adalah bentuk penyalahgunaan wewenang.' },
            ],
        },
        {
            kode: 'TIU',
            judul: 'Deret Bilangan Bertingkat · Pola 2026',
            pertanyaan: 'Perhatikan pola barisan berikut: 4, 7, 13, 25, 49, ... Bilangan yang tepat untuk melanjutkan barisan tersebut adalah...',
            opsi: [
                { huruf: 'A', teks: '85', poin: 0, ulas: 'Jebakan penjumlahan acak. Cek selisih antar suku: +3, +6, +12, +24 (masing-masing dikali 2).' },
                { huruf: 'B', teks: '93', poin: 0, ulas: 'Kurang tepat. Selisih berikutnya adalah 24 × 2 = 48, bukan 44.' },
                { huruf: 'C', teks: '97', poin: 5, ulas: 'Tepat! Polanya adalah ×2 − 1 (atau selisih berlipat ganda: +3, +6, +12, +24, +48). Jadi 49 + 48 = 97.' },
                { huruf: 'D', teks: '98', poin: 0, ulas: 'Jebakan umum: lupa mengurangkan 1 pada pola 49 × 2 − 1.' },
                { huruf: 'E', teks: '99', poin: 0, ulas: 'Keliru. 49 × 2 + 1 tidak cocok dengan suku awal (4 × 2 − 1 = 7).' },
            ],
        },
        {
            kode: 'TKP',
            judul: 'Pelayanan Publik · Skala Poin 1–5',
            pertanyaan: 'Sepuluh menit sebelum loket layanan ditutup, seorang warga lansia datang dari desa terpencil dengan berkas yang kurang satu lembar fotokopi KTP. Aturan mewajibkan fotokopi terlampir sebelum diproses. Sikap terbaik Anda adalah...',
            opsi: [
                { huruf: 'A', teks: 'Menolak berkas dengan tegas dan meminta warga kembali besok pagi.', poin: 1, ulas: 'Poin 1. Kaku prosedural tanpa empati pada kondisi warga lansia dari wilayah jauh.' },
                { huruf: 'B', teks: 'Menjelaskan kekurangan berkas dengan ramah lalu mengarahkan ke tempat fotokopi terdekat di luar kantor.', poin: 3, ulas: 'Poin 3. Sopan dan membantu, namun belum memberi solusi cepat mengingat loket tinggal 10 menit tutup.' },
                { huruf: 'C', teks: 'Membantu memfotokopi KTP warga di mesin internal kantor agar berkas langsung lengkap dan selesai hari ini.', poin: 5, ulas: 'Poin 5 (Tertinggi). Memenuhi aturan administrasi sekaligus menghadirkan solusi nyata, cepat, dan berempati tinggi.' },
                { huruf: 'D', teks: 'Menerima berkas tanpa fotokopi KTP sebagai pengecualian khusus karena merasa kasihan.', poin: 2, ulas: 'Poin 2. Berempati, namun melanggar kelengkapan administrasi yang bisa menyulitkan proses verifikasi.' },
                { huruf: 'E', teks: 'Mencatat nomor telepon warga dan berjanji memproses besok bila fotokopi dikirimkan.', poin: 4, ulas: 'Poin 4. Solutif dan patuh aturan, tetapi masih menyisakan beban tindak lanjut esok hari dibanding selesai tuntas saat itu.' },
            ],
        },
    ],
    pilihOpsiDemo(idx, opsi) {
        this.jawabanDemo = { ...this.jawabanDemo, [idx]: opsi };
    },
    skorTotalDemo() {
        return Object.values(this.jawabanDemo).reduce((s, o) => s + Number(o?.poin || 0), 0);
    },
    jumlahTerjawabDemo() {
        return Object.keys(this.jawabanDemo).length;
    },
    ulangiDemo() {
        this.jawabanDemo = {};
        this.soalIndex = 0;
    },
    init() {},
    tutupModal() {
        this.modalFokus = false;
        sessionStorage.setItem('jebolin_modal_fokus_tutup', '1');
    },
    toggleBaris(kunci) {
        this.barisTerbuka = this.barisTerbuka === kunci ? '' : kunci;
    }
}">
    <!-- SECTION 1: HERO (Tema Terang Biru Cerah / Tema Gelap Navy) -->
    <section class="relative overflow-hidden bg-gradient-to-br from-[#EDF4FF] via-[#F7FAFF] to-[#E4F1FF] text-slate-900 dark:from-[#060D1C] dark:via-[#0B1B3B] dark:to-[#0A2C38] dark:text-white">
        <div class="pointer-events-none absolute -left-28 top-6 h-[28rem] w-[28rem] rounded-full bg-blue-500/15 blur-3xl dark:bg-blue-600/15"></div>
        <div class="pointer-events-none absolute bottom-0 right-8 h-[26rem] w-[26rem] rounded-full bg-sky-400/20 blur-3xl dark:bg-sky-500/20"></div>

        <div class="relative mx-auto grid max-w-7xl gap-10 px-4 pt-16 sm:px-6 sm:pt-20 lg:grid-cols-12 lg:items-end lg:gap-8 lg:px-8 lg:pt-24">
            <div class="pb-16 lg:col-span-6 lg:pb-28">
                <h1 class="font-hero text-4xl font-bold leading-[1.08] tracking-[-0.03em] text-slate-900 dark:text-white sm:text-5xl lg:text-[3.5rem]">
                    <span class="block sm:whitespace-nowrap">Yuk jebolin kariermu</span>
                    <span class="block text-blue-700 dark:text-sky-300">bersama kami</span>
                </h1>
                <p class="mt-6 max-w-lg text-base leading-relaxed text-slate-600 dark:text-slate-200/90 sm:text-[17px]">
                    Latihan CAT layar penuh terkunci, bandingkan skor di formasi SSCASN targetmu, dan tuntaskan soal salah sampai dikuasai.
                </p>

                <div class="mt-9 flex flex-wrap items-center gap-3.5">
                    <button @click="modalFokus = true"
                        class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-6 py-3.5 text-sm font-semibold text-white shadow-lg shadow-blue-600/25 transition hover:bg-blue-700 dark:bg-sky-400 dark:text-slate-950 dark:shadow-sky-400/15 dark:hover:bg-sky-300">
                        <span>Pilih Fokus Ujian</span>
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </button>
                    <a href="{{ route('beranda.jalur', ['slug' => 'cpns']) }}"
                        class="rounded-xl border border-blue-200 bg-white px-6 py-3.5 text-sm font-semibold text-blue-900 shadow-xs transition hover:bg-blue-50 dark:border-white/20 dark:bg-white/[0.06] dark:text-white dark:backdrop-blur dark:hover:bg-white/[0.14]">
                        Lihat <x-brand-text suffix="ASN" />
                    </a>
                </div>

                <div class="mt-5 flex flex-wrap items-center gap-x-5 gap-y-2 text-xs font-semibold">
                    <a href="{{ route('publik.cek-formasi') }}" class="inline-flex items-center gap-1.5 text-[#0B1F42] underline decoration-amber-500/70 underline-offset-4 transition hover:text-[#1D4ED8] dark:text-sky-200 dark:hover:text-amber-300">
                        <i data-lucide="search" class="h-3.5 w-3.5 text-[#C27803] dark:text-amber-300"></i>
                        <span>Cek 30.000+ Formasi Gratis →</span>
                    </a>
                    <a href="{{ route('kalkulator.skd-skb') }}" class="inline-flex items-center gap-1.5 text-[#0B1F42] underline decoration-blue-500/60 underline-offset-4 transition hover:text-[#1D4ED8] dark:text-sky-200 dark:hover:text-sky-300">
                        <i data-lucide="calculator" class="h-3.5 w-3.5 text-[#1D4ED8] dark:text-sky-300"></i>
                        <span>Kalkulator 40:60 SKD+SKB →</span>
                    </a>
                </div>
            </div>

            <div class="relative flex items-end justify-center lg:col-span-6 lg:justify-end">
                <img src="/images/hero-jebolin-cutout.png"
                    alt="Kandidat BUMN dan ASN memegang ponsel menampilkan aplikasi jebolin.com"
                    class="relative z-10 block h-auto w-full max-w-[540px] select-none object-contain object-bottom drop-shadow-[0_24px_38px_rgba(15,44,107,0.28)] dark:drop-shadow-[0_26px_42px_rgba(0,0,0,0.5)]">
            </div>
        </div>
        <div class="flex h-[3px] w-full" aria-hidden="true">
            <span class="w-[58%] bg-blue-600 dark:bg-blue-400"></span>
            <span class="w-[26%] bg-sky-400"></span>
            <span class="w-[16%] bg-emerald-400"></span>
        </div>
    </section>

    <!-- SECTION 2: Cara Jebolin menaikkan skormu -->
    <section class="border-b border-[#DCE5F2] bg-[#F4F2EC] py-20 dark:border-slate-800 dark:bg-[#081226]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                Cara Jebolin menaikkan skormu
            </h2>

            @php
                $tahapBelajar = [
                    [
                        'no' => '01',
                        'judul' => 'Pilih Karier & Formasi',
                        'ringkas' => 'Tentukan jalur seleksi (ASN, BUMN, PPPK, Kedinasan, atau PTN) lalu cocokkan instansi, jabatan, kuota, dan lokasi langsung dari skema data SSCASN.',
                        'metrik' => number_format((int) ($statistik['total_instansi'] ?? 0), 0, ',', '.').' Instansi',
                        'label_metrik' => number_format((int) ($statistik['total_formasi'] ?? 0), 0, ',', '.').' formasi aktif terpetakan dari data resmi',
                        'aksen' => 'border-blue-200 bg-blue-50 text-blue-900 dark:border-blue-500/40 dark:bg-blue-500/15 dark:text-blue-200',
                        'angka' => 'text-blue-700 dark:text-blue-300',
                        'badge' => 'bg-blue-600 text-white',
                    ],
                    [
                        'no' => '02',
                        'judul' => 'Kerjakan Tryout',
                        'ringkas' => 'Setelah memilih karier, sistem langsung menyiapkan paket tryout bertingkat dalam mode layar penuh terkunci tanpa pindah tab agar terasa seperti ujian asli.',
                        'metrik' => rtrim(rtrim(number_format((float) ($statistik['persen_integritas'] ?? 100), 1, ',', '.'), '0'), ',').'%',
                        'label_metrik' => number_format((int) ($statistik['sesi_bersih'] ?? 0), 0, ',', '.').' dari '.number_format((int) ($statistik['sesi_selesai'] ?? 0), 0, ',', '.').' sesi tercatat integritas bersih',
                        'aksen' => 'border-sky-200 bg-sky-50 text-sky-900 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-200',
                        'angka' => 'text-sky-700 dark:text-sky-300',
                        'badge' => 'bg-sky-600 text-white',
                    ],
                    [
                        'no' => '03',
                        'judul' => 'Cek Peringkat',
                        'ringkas' => 'Setiap kartu tryout yang selesai langsung menampilkan posisimu di seluruh Indonesia, provinsi/regional, sekaligus peringkat di formasi yang sama.',
                        'metrik' => number_format((int) ($statistik['total_peserta'] ?? 0), 0, ',', '.').' Peserta',
                        'label_metrik' => 'Akun terdaftar riil di database jebolin.com',
                        'aksen' => 'border-emerald-200 bg-emerald-50 text-emerald-900 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-200',
                        'angka' => 'text-emerald-700 dark:text-emerald-300',
                        'badge' => 'bg-emerald-600 text-white',
                    ],
                    [
                        'no' => '04',
                        'judul' => 'Ngulik Soal',
                        'ringkas' => 'Klik hasil tryout untuk mengulik pembahasan per opsi, waktu jawab dibanding Top 1%, video Mr. Bayu Edutech, dan ulangi soal salah secara gratis.',
                        'metrik' => number_format((int) ($statistik['sesi_selesai'] ?? 0), 0, ',', '.').' Sesi',
                        'label_metrik' => 'Total sesi simulasi selesai & teranalitik',
                        'aksen' => 'border-indigo-200 bg-indigo-50 text-indigo-900 dark:border-indigo-500/40 dark:bg-indigo-500/15 dark:text-indigo-200',
                        'angka' => 'text-indigo-700 dark:text-indigo-300',
                        'badge' => 'bg-indigo-600 text-white',
                    ],
                ];
            @endphp

            <div class="mt-8 grid gap-6 lg:grid-cols-12 lg:items-stretch">
                <div class="space-y-3 lg:col-span-5">
                    @foreach ($tahapBelajar as $idx => $tahap)
                        <button type="button" @click="tahapAktif = {{ $idx }}"
                            class="flex w-full items-center gap-4 rounded-2xl border p-4 text-left transition"
                            :class="tahapAktif === {{ $idx }} ? 'border-blue-600 bg-blue-600 text-white shadow-md shadow-blue-600/15 dark:border-sky-400/60 dark:bg-[#102344]' : 'border-blue-100 bg-[#F5F9FF] text-slate-800 hover:border-blue-200 hover:bg-blue-50/70 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-200 dark:hover:bg-white/[0.07]'">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl font-display text-xs font-bold"
                                :class="tahapAktif === {{ $idx }} ? 'bg-white text-blue-700 dark:bg-sky-400 dark:text-slate-950' : 'bg-white text-blue-700 ring-1 ring-blue-200 dark:bg-white/10 dark:text-slate-200 dark:ring-white/10'">
                                {{ $tahap['no'] }}
                            </span>
                            <span class="text-sm font-semibold">{{ $tahap['judul'] }}</span>
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-col justify-between rounded-3xl border border-blue-100 bg-[#F5F9FF] p-7 dark:border-white/10 dark:bg-[#0D1A33] sm:p-9 lg:col-span-7">
                    @foreach ($tahapBelajar as $idx => $tahap)
                        <div x-show="tahapAktif === {{ $idx }}" x-cloak x-transition.opacity.duration.200ms class="flex h-full flex-col justify-between gap-8">
                            <div>
                                <span class="inline-flex rounded-lg px-2.5 py-1 text-xs font-semibold {{ $tahap['badge'] }}">
                                    Tahap {{ $tahap['no'] }}
                                </span>
                                <h3 class="mt-4 font-display text-2xl font-bold text-slate-900 dark:text-white sm:text-3xl">
                                    {{ $tahap['judul'] }}
                                </h3>
                                <p class="mt-3 max-w-xl text-sm leading-relaxed text-slate-600 dark:text-slate-300 sm:text-base">
                                    {{ $tahap['ringkas'] }}
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl border p-5 {{ $tahap['aksen'] }}">
                                <div>
                                    <div class="font-display text-3xl font-bold tabular {{ $tahap['angka'] }}">{{ $tahap['metrik'] }}</div>
                                    <div class="mt-0.5 text-xs font-medium opacity-90">{{ $tahap['label_metrik'] }}</div>
                                </div>
                                <a href="{{ route('daftar') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-blue-600 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-blue-700 dark:bg-white dark:text-slate-950">
                                    <span>Coba Gratis</span>
                                    <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 3: Ekosistem Jebolin Interaktif -->
    <section id="produk" class="bg-[#F2F6FC] py-16 dark:bg-[#060C1A]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">Ekosistem Jebolin</h2>

            @php
                $enamEkosistem = [
                    [
                        'suffix' => 'ASN',
                        'sub' => 'SKD CPNS',
                        'deskripsi' => 'Simulasi CAT SKD (TWK, TIU, TKP) terintegrasi skema formasi SSCASN dan pemetaan skor aman per instansi.',
                        'poin' => ['Ranking Nasional & per formasi SSCASN', '3 paket gratis bertahap (Dasar → HOTS)', 'Pembaruan kisi-kisi SKD 2024 → 2026'],
                        'url' => route('beranda.jalur', ['slug' => 'cpns']),
                        'ikon' => 'landmark',
                        'garis' => '#1D4ED8',
                        'tint' => 'bg-blue-50 text-blue-700 dark:bg-blue-500/15 dark:text-blue-300',
                        'btn' => 'bg-blue-600 text-white hover:bg-blue-700 dark:bg-sky-400 dark:text-slate-950',
                        'aktif' => true,
                    ],
                    [
                        'suffix' => 'BUMN',
                        'sub' => 'TKD & AKHLAK',
                        'deskripsi' => 'Latihan Rekrutmen Bersama BUMN dengan timer ketat per sesi untuk TKD, Core Values AKHLAK, dan Bahasa Inggris.',
                        'poin' => ['Format simulasi RBB terbaru', 'Peta nilai Core Values AKHLAK', 'Rombak soal salah otomatis gratis'],
                        'url' => route('beranda.jalur', ['slug' => 'bumn']),
                        'ikon' => 'building-2',
                        'garis' => '#0284C7',
                        'tint' => 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-sky-300',
                        'btn' => 'bg-sky-600 text-white hover:bg-sky-700 dark:bg-sky-400 dark:text-slate-950',
                        'aktif' => true,
                    ],
                    [
                        'suffix' => 'PPPK',
                        'sub' => 'Teknis & Manajerial',
                        'deskripsi' => 'Persiapan terstruktur untuk formasi Guru, Tenaga Kesehatan, dan Teknis dengan analisis waktu per soal.',
                        'poin' => ['Teknis, Manajerial, Sosiokultural & Wawancara', 'Bandingkan skor dengan sesama formasi', 'Mode ujian layar penuh anti pindah tab'],
                        'url' => route('beranda.jalur', ['slug' => 'pppk']),
                        'ikon' => 'briefcase',
                        'garis' => '#D97706',
                        'tint' => 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300',
                        'btn' => 'bg-amber-600 text-white hover:bg-amber-700 dark:bg-amber-400 dark:text-slate-950',
                        'aktif' => true,
                    ],
                    [
                        'suffix' => 'Kedinasan',
                        'sub' => 'STAN · STIS · IPDN',
                        'deskripsi' => 'Target skor tinggi untuk menembus persaingan ketat sekolah kedinasan dengan analitik perbandingan kecepatan Top 1%.',
                        'poin' => ['Latihan intensif SKD standar tinggi', 'Evaluasi soal ceroboh & buang waktu', 'Pembahasan lengkap terbuka di akhir'],
                        'url' => route('beranda.jalur', ['slug' => 'kedinasan']),
                        'ikon' => 'shield',
                        'garis' => '#E11D48',
                        'tint' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/15 dark:text-rose-300',
                        'btn' => 'bg-rose-600 text-white hover:bg-rose-700 dark:bg-rose-400 dark:text-slate-950',
                        'aktif' => true,
                    ],
                    [
                        'suffix' => 'PTN',
                        'sub' => 'UTBK-SNBT IRT',
                        'deskripsi' => 'Simulasi skolastik, penalaran matematika, dan literasi dengan pembobotan adaptif untuk memetakan peluang prodi impian.',
                        'poin' => ['Skoring berbasis tingkat kesulitan soal', 'Rekomendasi topik lemah otomatis', '3 paket pemetaan gratis sekali daftar'],
                        'url' => route('beranda.jalur', ['slug' => 'utbk']),
                        'ikon' => 'graduation-cap',
                        'garis' => '#6D28D9',
                        'tint' => 'bg-purple-50 text-purple-700 dark:bg-purple-500/15 dark:text-purple-300',
                        'btn' => 'bg-purple-600 text-white hover:bg-purple-700 dark:bg-purple-400 dark:text-slate-950',
                        'aktif' => true,
                    ],
                    [
                        'suffix' => 'TOEFL',
                        'sub' => 'Segera Hadir',
                        'deskripsi' => 'Modul persiapan skor TOEFL ITP & Prediction untuk memenuhi syarat administrasi ASN, BUMN, dan beasiswa.',
                        'poin' => ['Listening, Structure & Reading bertimer', 'Estimasi konversi skor otomatis', 'Segera rilis untuk seluruh pengguna Jebolin'],
                        'url' => route('produk'),
                        'ikon' => 'languages',
                        'garis' => '#475569',
                        'tint' => 'bg-slate-100 text-slate-600 dark:bg-slate-500/20 dark:text-slate-300',
                        'btn' => 'bg-slate-800 text-white hover:bg-slate-700 dark:bg-white/15 dark:text-white',
                        'aktif' => false,
                    ],
                ];
            @endphp

            <div class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($enamEkosistem as $idx => $eko)
                    <button type="button" @click="ekoAktif = {{ $idx }}"
                        class="group relative flex flex-col items-start justify-between overflow-hidden rounded-2xl border p-4 pl-5 text-left transition duration-200"
                        :class="ekoAktif === {{ $idx }} ? 'border-blue-600 bg-white shadow-md ring-2 ring-blue-500/15 dark:border-sky-400/50 dark:bg-[#102140]' : 'border-blue-100 bg-white/85 hover:border-blue-300 hover:bg-white dark:border-white/10 dark:bg-[#0B162C]/80 dark:hover:bg-[#0E1C36]'">
                        <span class="absolute inset-y-0 left-0 w-[4px]" style="background-color: {{ $eko['garis'] }};" aria-hidden="true"></span>

                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl {{ $eko['tint'] }}">
                            <i data-lucide="{{ $eko['ikon'] }}" class="h-4 w-4"></i>
                        </span>

                        <div class="mt-4">
                            <div class="text-[15px] leading-tight text-slate-900 dark:text-white">
                                <x-brand-text :suffix="$eko['suffix']" />
                            </div>
                            <div class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $eko['sub'] }}</div>
                        </div>
                    </button>
                @endforeach
            </div>

            <div class="mt-5 overflow-hidden rounded-3xl border border-blue-100 bg-white p-6 shadow-sm dark:border-white/10 dark:bg-[#0B162C] sm:p-8">
                @foreach ($enamEkosistem as $idx => $eko)
                    <div x-show="ekoAktif === {{ $idx }}" x-cloak x-transition.opacity.duration.200ms class="grid gap-6 lg:grid-cols-12 lg:items-center">
                        <div class="lg:col-span-7">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="inline-flex h-11 w-11 items-center justify-center rounded-2xl {{ $eko['tint'] }}">
                                    <i data-lucide="{{ $eko['ikon'] }}" class="h-5 w-5"></i>
                                </span>
                                <div>
                                    <h3 class="text-2xl text-slate-900 dark:text-white">
                                        <x-brand-text :suffix="$eko['suffix']" :warnaSuffix="$eko['garis']" />
                                    </h3>
                                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ $eko['sub'] }}</p>
                                </div>
                            </div>
                            <p class="mt-4 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-300 sm:text-base">
                                {{ $eko['deskripsi'] }}
                            </p>
                        </div>

                        <div class="space-y-4 lg:col-span-5">
                            <ul class="space-y-2.5 text-sm text-slate-700 dark:text-slate-200">
                                @foreach ($eko['poin'] as $poin)
                                    <li class="flex items-center gap-2.5">
                                        <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded-full {{ $eko['tint'] }}">
                                            <i data-lucide="check" class="h-3 w-3"></i>
                                        </span>
                                        <span>{{ $poin }}</span>
                                    </li>
                                @endforeach
                            </ul>

                            <div class="pt-1">
                                <a href="{{ $eko['url'] }}"
                                    class="inline-flex items-center gap-2 rounded-xl px-5 py-3 text-sm font-semibold shadow-sm transition {{ $eko['btn'] }}">
                                    <span>{{ $eko['aktif'] ? 'Buka' : 'Lihat Info' }} <x-brand-text :suffix="$eko['suffix']" /></span>
                                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    <!-- SECTION 4: YUK INTIP MATERI TAHUN 2024 DAN 2026 (Tabel Interaktif Bersih) -->
    <section id="materi" class="border-t border-[#DCE5F2] bg-[#F8F7F4] py-16 dark:border-slate-800 dark:bg-[#081226]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <h2 class="font-display text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">
                    Yuk Intip Materi Tahun 2024 dan 2026
                </h2>

                <a href="{{ route('materi') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-700 dark:bg-sky-400 dark:text-slate-950 dark:hover:bg-sky-300">
                    <span>Detail Lengkap</span>
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
            </div>

            {{-- Filter Tabs Subtes + PG Ringkas --}}
            <div class="mt-6 flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap gap-2">
                    @foreach (['TIU', 'TWK', 'TKP'] as $kodeMat)
                        @php $pgItem = collect($passingGradeCpns['subtes'])->firstWhere('kode', $kodeMat); @endphp
                        <button type="button" @click="materiTab = '{{ $kodeMat }}'; barisTerbuka = '{{ $kodeMat === 'TIU' ? 'TIU-Deret Angka & Pola Bilangan' : '' }}'"
                            class="inline-flex items-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold tabular transition"
                            :class="materiTab === '{{ $kodeMat }}'
                                ? 'bg-blue-600 text-white shadow-xs dark:bg-sky-400 dark:text-slate-950'
                                : 'border border-blue-200 bg-blue-50/50 text-blue-900 hover:bg-blue-100/70 dark:border-white/10 dark:bg-white/[0.04] dark:text-slate-200'">
                            <span class="font-space font-extrabold">{{ $kodeMat }}</span>
                            <span class="rounded-md px-1.5 py-0.5 text-[11px]"
                                :class="materiTab === '{{ $kodeMat }}' ? 'bg-white/20 text-white dark:bg-slate-950/15 dark:text-slate-950' : 'bg-white text-blue-700 dark:bg-white/10 dark:text-sky-300'">
                                PG {{ $pgItem['pg'] ?? '-' }}
                            </span>
                        </button>
                    @endforeach
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold tabular text-slate-600 dark:text-slate-400">
                    <span class="rounded-lg border border-blue-100 bg-blue-50/70 px-3 py-1.5 text-blue-900 dark:border-white/10 dark:bg-white/5 dark:text-slate-200">
                        {{ $passingGradeCpns['total_soal'] }} Soal · {{ $passingGradeCpns['durasi_menit'] }} Menit
                    </span>
                    <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-emerald-800 dark:border-emerald-400/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                        Min. {{ $passingGradeCpns['skor_min_kumulatif'] }} / {{ $passingGradeCpns['skor_maks'] }}
                    </span>
                </div>
            </div>

            {{-- Tabel Interaktif 2024 vs 2026 --}}
            <div class="mt-5 overflow-x-auto rounded-2xl border border-[#DCE5F2] bg-[#FCFBF8] shadow-xs dark:border-white/10 dark:bg-[#0D1A33]">
                @foreach (['TIU', 'TWK', 'TKP'] as $kodeMat)
                    @php $detail = $kurikulumRingkas[$kodeMat] ?? null; @endphp
                    @if ($detail)
                        <table x-show="materiTab === '{{ $kodeMat }}'" x-cloak class="w-full min-w-[680px] text-left text-sm">
                            <thead>
                                <tr class="border-b border-blue-100 bg-gradient-to-r from-[#0B2358] to-[#1D4ED8] text-xs font-semibold text-white">
                                    <th class="px-5 py-3.5">Topik {{ $kodeMat }}</th>
                                    <th class="px-5 py-3.5 text-center">2024</th>
                                    <th class="px-5 py-3.5 text-center">2026</th>
                                    <th class="px-5 py-3.5">Status</th>
                                    <th class="px-5 py-3.5 text-right">Rincian</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                                @foreach ($detail['kategori'] as $kat)
                                    @foreach ($kat['topik'] as $topik)
                                        @php
                                            $status = $topik['status_2026'] ?? 'tetap';
                                            $ada2024 = $status !== 'baru';
                                            $ada2026 = $status !== 'dihapus';
                                            $kunciBaris = $kodeMat.'-'.$topik['nama'];
                                            $badge = match ($status) {
                                                'baru' => ['Baru', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300'],
                                                'diperluas' => ['Diperluas', 'bg-blue-100 text-blue-800 dark:bg-sky-500/20 dark:text-sky-300'],
                                                'dihapus' => ['Dihapus', 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300'],
                                                default => ['Tetap', 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300'],
                                            };
                                        @endphp
                                        <tr @click="toggleBaris(@js($kunciBaris))"
                                            class="cursor-pointer transition hover:bg-blue-50/60 dark:hover:bg-white/[0.04] {{ $status === 'dihapus' ? 'bg-rose-50/30 dark:bg-rose-500/5' : '' }}">
                                            <td class="px-5 py-3.5">
                                                <div class="font-semibold text-slate-900 dark:text-white">{{ $topik['nama'] }}</div>
                                                <div class="text-[11px] font-medium text-blue-700/80 dark:text-sky-300/80">{{ $kat['judul'] }}</div>
                                            </td>
                                            <td class="px-5 py-3.5 text-center">
                                                @if ($ada2024)
                                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-200"><i data-lucide="check" class="h-3.5 w-3.5"></i></span>
                                                @else
                                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full text-slate-300 dark:text-slate-600">—</span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3.5 text-center">
                                                @if ($ada2026)
                                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-blue-100 text-blue-700 dark:bg-sky-500/20 dark:text-sky-300"><i data-lucide="check" class="h-3.5 w-3.5"></i></span>
                                                @else
                                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300"><i data-lucide="x" class="h-3.5 w-3.5"></i></span>
                                                @endif
                                            </td>
                                            <td class="px-5 py-3.5">
                                                <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $badge[1] }}">{{ $badge[0] }}</span>
                                            </td>
                                            <td class="px-5 py-3.5 text-right">
                                                <span class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 dark:text-sky-300">
                                                    <span x-text="barisTerbuka === @js($kunciBaris) ? 'Tutup' : 'Lihat'"></span>
                                                    <i data-lucide="chevron-down" class="h-3.5 w-3.5 transition-transform" :class="barisTerbuka === @js($kunciBaris) ? 'rotate-180' : ''"></i>
                                                </span>
                                            </td>
                                        </tr>
                                        <tr x-show="barisTerbuka === @js($kunciBaris)" x-cloak class="bg-blue-50/40 dark:bg-[#071126]">
                                            <td colspan="5" class="px-5 py-4">
                                                @if (isset($topik['sub_jenis']))
                                                    <div class="grid gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                                                        @foreach ($topik['sub_jenis'] as $jenis)
                                                            <div class="rounded-xl border border-blue-200/70 bg-white p-3 dark:border-white/10 dark:bg-[#0D1A33]">
                                                                <div class="text-xs font-bold text-slate-900 dark:text-white">{{ $jenis['nama'] }}</div>
                                                                <div class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{{ $jenis['pola'] }}</div>
                                                                <div class="mt-2 rounded-md bg-blue-50 px-2 py-1 font-mono-tech text-[10px] font-semibold text-blue-800 dark:bg-sky-500/15 dark:text-sky-300">
                                                                    {{ $jenis['contoh'] }}
                                                                </div>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @elseif (isset($topik['poin']))
                                                    <div class="flex flex-wrap gap-2">
                                                        @foreach ($topik['poin'] as $poin)
                                                            <span class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200/70 bg-white px-3 py-1.5 text-xs font-medium text-slate-800 dark:border-white/10 dark:bg-[#0D1A33] dark:text-slate-200">
                                                                <span class="h-1.5 w-1.5 rounded-full bg-blue-600 dark:bg-sky-400"></span>
                                                                <span>{{ $poin }}</span>
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                @endforeach
            </div>
        </div>
    </section>

    <!-- SECTION 4.2: COBA 3 SOAL HOTS SKD TANPA DAFTAR -->
    <section id="coba-soal" class="border-t border-[#DCE5F2] bg-[#F4F2EC] py-16 dark:border-slate-800 dark:bg-[#060C1A]">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="font-display text-2xl font-bold tracking-tight text-[#0B1F42] dark:text-white sm:text-3xl">
                        Coba 3 Soal HOTS SKD Sekarang
                    </h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                        Langsung jawab tanpa daftar — lengkap dengan pembahasan alasan opsi benar dan jebakan.
                    </p>
                </div>
                <div class="flex items-center gap-3 text-xs font-semibold">
                    <span class="rounded-xl border border-[#D4DFEF] bg-[#FCFBF8] px-3.5 py-2 tabular text-[#0B1F42] dark:border-white/10 dark:bg-[#0D1A33] dark:text-white">
                        Skor: <strong class="text-[#1D4ED8] dark:text-sky-300" x-text="skorTotalDemo()"></strong> / 15
                    </span>
                    <button type="button" @click="ulangiDemo()" x-show="jumlahTerjawabDemo() > 0" x-cloak
                        class="inline-flex items-center gap-1.5 rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3.5 py-2 text-[#0B1F42] transition hover:bg-[#ECE8DE] dark:border-white/15 dark:bg-white/10 dark:text-slate-200 dark:hover:bg-white/15">
                        <i data-lucide="rotate-ccw" class="h-3.5 w-3.5"></i>
                        <span>Ulangi</span>
                    </button>
                </div>
            </div>

            <div class="mt-6 overflow-hidden rounded-[24px] border border-[#D4DFEF] bg-[#FCFBF8] shadow-sm dark:border-white/10 dark:bg-[#0D1A33]">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E6E1D6] bg-[#EEF3FB]/70 px-5 py-3.5 dark:border-white/10 dark:bg-[#08152E]">
                    <div class="flex flex-wrap gap-2">
                        <template x-for="(s, idx) in soalDemo" :key="s.kode">
                            <button type="button" @click="soalIndex = idx"
                                class="inline-flex items-center gap-2 rounded-xl px-3.5 py-1.5 text-xs font-semibold transition"
                                :class="soalIndex === idx
                                    ? 'bg-[#0B1F42] text-white shadow-xs dark:bg-sky-400 dark:text-slate-950'
                                    : 'border border-[#D4DFEF] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#1D4ED8]/50 dark:border-white/10 dark:bg-white/5 dark:text-slate-200'">
                                <span x-text="s.kode"></span>
                                <span x-show="jawabanDemo[idx]" class="rounded px-1.5 py-0.5 text-[10px] font-bold tabular"
                                    :class="Number(jawabanDemo[idx]?.poin || 0) === 5 ? 'bg-emerald-500/20 text-emerald-700 dark:text-emerald-300' : 'bg-amber-500/20 text-[#8B5E15] dark:text-amber-300'"
                                    x-text="'+' + (jawabanDemo[idx]?.poin ?? 0)"></span>
                            </button>
                        </template>
                    </div>
                    <span class="text-xs font-medium text-slate-600 dark:text-slate-400" x-text="soalDemo[soalIndex].judul"></span>
                </div>

                <div class="p-6 sm:p-8">
                    <p class="max-w-4xl text-sm font-medium leading-relaxed text-[#0B1F42] dark:text-slate-100 sm:text-base"
                        x-text="soalDemo[soalIndex].pertanyaan"></p>

                    <div class="mt-5 grid gap-2.5">
                        <template x-for="opsi in soalDemo[soalIndex].opsi" :key="opsi.huruf">
                            <button type="button" @click="pilihOpsiDemo(soalIndex, opsi)"
                                class="flex w-full items-start gap-3 rounded-2xl border p-4 text-left text-sm transition"
                                :class="!jawabanDemo[soalIndex]
                                    ? 'border-[#E6E1D6] bg-[#F8F7F4] text-slate-800 hover:border-[#1D4ED8] hover:bg-[#EEF3FB]/50 dark:border-white/10 dark:bg-white/[0.03] dark:text-slate-200 dark:hover:border-sky-400/50'
                                    : (opsi.poin === 5
                                        ? 'border-emerald-500 bg-emerald-50 text-emerald-950 dark:border-emerald-400/70 dark:bg-emerald-500/15 dark:text-emerald-100'
                                        : (jawabanDemo[soalIndex]?.huruf === opsi.huruf
                                            ? 'border-amber-500 bg-[#FEF9EC] text-[#78350F] dark:border-amber-400/60 dark:bg-amber-500/15 dark:text-amber-100'
                                            : 'border-[#E6E1D6] bg-[#F8F7F4]/60 text-slate-500 dark:border-white/10 dark:bg-white/[0.02] dark:text-slate-400'))">
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg font-display text-xs font-bold"
                                    :class="!jawabanDemo[soalIndex]
                                        ? 'bg-[#0B1F42] text-white dark:bg-white/15 dark:text-white'
                                        : (opsi.poin === 5
                                            ? 'bg-emerald-600 text-white'
                                            : (jawabanDemo[soalIndex]?.huruf === opsi.huruf ? 'bg-[#C27803] text-white' : 'bg-[#E6E1D6] text-slate-600 dark:bg-white/10 dark:text-slate-300'))"
                                    x-text="opsi.huruf"></span>
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-start justify-between gap-2">
                                        <span class="font-medium leading-relaxed" x-text="opsi.teks"></span>
                                        <span x-show="jawabanDemo[soalIndex]" x-cloak
                                            class="shrink-0 rounded-md px-2 py-0.5 text-[11px] font-bold tabular"
                                            :class="opsi.poin === 5 ? 'bg-emerald-600 text-white' : 'bg-slate-200/80 text-slate-700 dark:bg-white/10 dark:text-slate-300'"
                                            x-text="'Poin ' + opsi.poin"></span>
                                    </div>
                                    <p x-show="jawabanDemo[soalIndex] && (jawabanDemo[soalIndex].huruf === opsi.huruf || opsi.poin === 5)"
                                        x-cloak class="mt-2 border-t border-current/15 pt-2 text-xs leading-relaxed opacity-90"
                                        x-text="opsi.ulas"></p>
                                </div>
                            </button>
                        </template>
                    </div>

                    <div class="mt-6 flex flex-wrap items-center justify-between gap-3 border-t border-[#E6E1D6] pt-5 dark:border-white/10">
                        <div class="flex items-center gap-2 text-xs font-medium text-slate-600 dark:text-slate-400">
                            <span x-text="(soalIndex + 1) + ' dari ' + soalDemo.length + ' soal'"></span>
                            <span x-show="jumlahTerjawabDemo() === soalDemo.length" x-cloak class="font-semibold text-emerald-700 dark:text-emerald-300">
                                · Selesai! Skor akhir Anda <strong class="tabular" x-text="skorTotalDemo() + '/15'"></strong>
                            </span>
                        </div>
                        <div class="flex flex-wrap items-center gap-2.5">
                            <button type="button" x-show="soalIndex < soalDemo.length - 1" @click="soalIndex++"
                                class="inline-flex items-center gap-1.5 rounded-xl border border-[#C9D8EE] bg-[#EEF3FB] px-4 py-2.5 text-xs font-semibold text-[#0B1F42] transition hover:border-[#1D4ED8] dark:border-white/15 dark:bg-white/10 dark:text-white">
                                <span>Soal Berikutnya</span>
                                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                            </button>
                            <a href="{{ route('daftar', ['fokus' => 'cpns']) }}"
                                class="inline-flex items-center gap-1.5 rounded-xl bg-[#0B1F42] px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-[#1D4ED8] dark:bg-sky-400 dark:text-slate-950 dark:hover:bg-sky-300">
                                <span>Lanjut 3 Paket Gratis (110 Soal)</span>
                                <i data-lucide="arrow-right" class="h-3.5 w-3.5"></i>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 4.5: ROLLING SLIDER INSTANSI / PTN / KEDINASAN / BUMN -->
    @if (! empty($daftarMitraSlider))
        <section class="overflow-hidden border-t border-[#DCE5F2] bg-[#EAF0FA] py-14 dark:border-slate-800 dark:bg-[#071126]">
            <div class="mx-auto mb-7 flex max-w-7xl flex-wrap items-end justify-between gap-3 px-4 sm:px-6 lg:px-8">
                <div>
                    <h2 class="font-display text-2xl font-bold tracking-tight text-[#0B1F42] dark:text-white">
                        {{ ($isMitraReal ?? false) ? 'Sebaran & Mitra Lulusan Kami' : 'Instansi, PTN, Kedinasan & BUMN Tujuan' }}
                    </h2>
                    <p class="mt-1 text-xs text-slate-600 dark:text-slate-400">
                        {{ ($isMitraReal ?? false) ? 'Dikelola langsung melalui panel pengelola jebolin.com.' : 'Ragam institusi target peserta di lima jalur seleksi.' }}
                    </p>
                </div>
            </div>
            <div class="relative overflow-hidden">
                <div class="animate-jebolin-marquee gap-4 px-4">
                    @foreach (array_merge($daftarMitraSlider, $daftarMitraSlider) as $mitra)
                        <div class="flex shrink-0 items-center gap-3 rounded-2xl border border-[#D4DFEF] bg-[#FCFBF8] px-4 py-3 shadow-2xs dark:border-white/10 dark:bg-[#0D1A33]">
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#E6E1D6] bg-[#F4F2EC] p-1 dark:border-white/10 dark:bg-white/95">
                                @if (! empty($mitra['logo']))
                                    <img src="{{ $mitra['logo'] }}" alt="{{ $mitra['nama'] }}" loading="lazy" class="max-h-full max-w-full object-contain">
                                @else
                                    <i data-lucide="building-2" class="h-4 w-4 text-[#1D4ED8]"></i>
                                @endif
                            </div>
                            <div class="pr-2">
                                <div class="whitespace-nowrap text-xs font-bold text-[#0B1F42] dark:text-white">{{ $mitra['nama'] }}</div>
                                <div class="text-[10px] font-medium text-[#1D4ED8] dark:text-sky-300">
                                    {{ $mitra['kategori'] }}@if (($mitra['jumlah_lulusan'] ?? 0) > 0) · {{ $mitra['jumlah_lulusan'] }} lulus @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <!-- SECTION 5: ALUMNI CUTOUT OUTER-EDGE OVERLAPPING -->
    <section id="alumni" class="border-t border-[#DCE5F2] bg-[#F4F2EC] py-20 dark:border-slate-800 dark:bg-[#060C1A] sm:py-24">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="mb-14 flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h2 class="font-display text-2xl font-bold tracking-tight text-[#0B1F42] dark:text-white sm:text-3xl">Kata alumni kami</h2>
                    @if ($statistik['total_ulasan'] > 0)
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Rata-rata <span class="font-semibold tabular text-[#C27803] dark:text-amber-300">{{ number_format($statistik['rating_rata'], 1) }}/5</span> dari {{ $statistik['total_ulasan'] }} ulasan.</p>
                    @else
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">Ulasan nyata akan tampil otomatis dari peserta yang menyelesaikan tryout.</p>
                    @endif
                </div>
                <a href="{{ route('alumni') }}" class="text-sm font-semibold text-[#1D4ED8] underline underline-offset-4 dark:text-sky-300">Semua ulasan</a>
            </div>

            @if ($ulasanTerbaru->isNotEmpty())
                @include('partials.alumni-cutout-grid', ['daftarAlumni' => $ulasanTerbaru])
            @else
                <div class="rounded-2xl border border-dashed border-[#C9D8EE] bg-[#FCFBF8] p-10 text-center dark:border-white/15 dark:bg-[#0D1A33]">
                    <h3 class="font-display text-lg font-bold text-[#0B1F42] dark:text-white">Jadilah peserta pertama yang berbagi ulasan</h3>
                    <p class="mx-auto mt-1.5 max-w-lg text-sm text-slate-600 dark:text-slate-300">
                        Kami hanya menampilkan ulasan asli dari peserta terdaftar — nol testimoni rekayasa.
                    </p>
                </div>
            @endif
        </div>
    </section>

    @include('partials.footer-utama')

    <!-- Sweet Modal Pilih Fokus (Header Biru Eksekutif · Adaptif Light/Dark) -->
    <div x-show="modalFokus" x-cloak
        x-transition:enter="transition ease-out duration-200"
        x-transition:enter-start="opacity-0"
        x-transition:enter-end="opacity-100"
        x-transition:leave="transition ease-in duration-150"
        x-transition:leave-start="opacity-100"
        x-transition:leave-end="opacity-0"
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm"
        @click.self="tutupModal()">
        <div x-show="modalFokus"
            x-transition:enter="transition ease-out duration-250"
            x-transition:enter-start="opacity-0 scale-95 translate-y-2"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-in duration-150"
            x-transition:leave-start="opacity-100 scale-100"
            x-transition:leave-end="opacity-0 scale-95"
            class="relative w-full max-w-2xl overflow-hidden rounded-[26px] border border-blue-200 bg-white text-slate-900 shadow-2xl dark:border-white/15 dark:bg-[#0B1528] dark:text-white">
            <div class="flex items-start justify-between gap-4 bg-gradient-to-r from-[#091D47] via-[#1D4ED8] to-[#0284C7] px-6 py-5 text-white sm:px-8">
                <div>
                    <h2 class="font-hero text-2xl font-bold tracking-tight">Pilih fokus ujianmu</h2>
                    <p class="mt-0.5 text-sm text-sky-100">Materi, formasi, dan leaderboard otomatis menyesuaikan.</p>
                </div>
                <button @click="tutupModal()" class="rounded-xl bg-white/15 p-2 text-white transition hover:bg-white/25" aria-label="Tutup modal">
                    <i data-lucide="x" class="h-5 w-5"></i>
                </button>
            </div>

            <div class="grid gap-3 p-6 sm:grid-cols-2 sm:p-7">
                @php
                    $deskripsiFokus = [
                        'cpns' => 'Yuk pelajari semuanya agar lulus ASN',
                        'bumn' => 'Taklukkan TKD, AKHLAK & Inggris RBB',
                        'pppk' => 'Teknis, Manajerial & Wawancara',
                        'kedinasan' => 'Target skor tinggi STAN, STIS & IPDN',
                        'utbk' => 'Tembus PTN dengan simulasi IRT',
                    ];
                    $suffixFokus = ['cpns' => 'ASN', 'bumn' => 'BUMN', 'pppk' => 'PPPK', 'kedinasan' => 'Kedinasan', 'utbk' => 'PTN'];
                @endphp
                @foreach ($daftarJalur as $jalur)
                    <a href="{{ route('daftar', ['fokus' => $jalur->slug]) }}"
                        @click="sessionStorage.setItem('jebolin_modal_fokus_tutup', '1')"
                        class="group flex items-start gap-3.5 rounded-2xl border border-blue-100 bg-blue-50/40 p-4 transition hover:-translate-y-0.5 hover:border-blue-500 hover:bg-blue-50 dark:border-white/10 dark:bg-[#101F3D] dark:hover:border-sky-400/50 dark:hover:bg-[#15284E]">
                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl font-display text-xs font-bold text-white shadow-sm"
                            style="background-color: {{ $jalur->warna_primer }}">
                            {{ strtoupper(substr($jalur->slug, 0, 3)) }}
                        </span>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-base text-slate-900 dark:text-white"><x-brand-text :suffix="$suffixFokus[$jalur->slug] ?? 'ASN'" /></span>
                                <i data-lucide="arrow-up-right" class="h-4 w-4 text-slate-400 transition group-hover:text-blue-600 dark:group-hover:text-sky-300"></i>
                            </div>
                            <div class="mt-0.5 text-xs text-slate-600 dark:text-slate-300">{{ $deskripsiFokus[$jalur->slug] ?? $jalur->judul_hero }}</div>
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-blue-100 bg-[#F4F8FF] px-6 py-4 dark:border-white/10 dark:bg-[#070E1D] sm:px-8">
                <span class="text-xs text-slate-600 dark:text-slate-400">Tersedia 3 paket gratis setelah pilih fokus.</span>
                <button @click="tutupModal()" class="text-sm font-semibold text-blue-700 underline underline-offset-4 hover:text-blue-800 dark:text-sky-300 dark:hover:text-sky-200">
                    Lihat jebolin.com dulu
                </button>
            </div>
        </div>
    </div>
</div>
@endsection
