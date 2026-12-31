<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B1F42">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=2">
    <link rel="shortcut icon" href="/favicon.ico?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=2">
    <title>@yield('judul', 'Dashboard — jebolin.com')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Dancing+Script:wght@600;700&family=Figtree:wght@400;500;600;700&family=JetBrains+Mono:wght@600;700&family=Nunito:wght@700;800&family=Plus+Jakarta+Sans:wght@600;700&family=Space+Grotesk:wght@700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-hidden bg-[#F4F2EC] font-sans text-[#0B1F42] antialiased" x-data="{ sidebarBuka: false, menuUser: false }">
    @php
        $akun = auth()->user();
        $adalahAdmin = $akun?->isPengelola() ?? false;
        $adalahAdminIt = $akun?->isAdminIt() ?? false;
        $roleLabel = $akun?->labelRole() ?? 'Peserta';
        $inisial = collect(explode(' ', trim($akun?->name ?? 'JB')))
            ->filter()
            ->take(2)
            ->map(fn (string $part): string => strtoupper(mb_substr($part, 0, 1)))
            ->implode('');

        $navBase = 'group relative flex items-center gap-3 rounded-xl px-3.5 py-3 text-[14px] font-semibold transition-all duration-200';
        $navInactive = 'text-slate-600 hover:bg-[#ECE8DE]/80 hover:text-[#0B1F42]';
        $navActive = 'bg-[#E8EFFA] text-[#0B1F42] ring-1 ring-[#1D4ED8]/15';
        $iconBase = 'h-[19px] w-[19px] shrink-0 transition-colors duration-200';
        $iconInactive = 'text-slate-400 group-hover:text-[#1D4ED8]';
        $iconActive = 'text-[#1D4ED8]';
    @endphp

    <!-- Overlay Mobile Sidebar -->
    <div x-show="sidebarBuka" x-cloak @click="sidebarBuka = false"
        class="fixed inset-0 z-40 bg-slate-950/40 backdrop-blur-[2px] transition-opacity lg:hidden"></div>

    <!-- SIDEBAR BESAR GAYA KWARDA (Broken White + Navy Blue + Warm Amber) -->
    <aside
        class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[84vw] flex-col border-r border-[#E6E1D6] bg-[#FCFBF8] transition-transform duration-300 ease-in-out lg:translate-x-0"
        :class="sidebarBuka ? 'translate-x-0 shadow-2xl' : '-translate-x-full'">

        <div class="flex h-[82px] shrink-0 items-center justify-between border-b border-[#E6E1D6] bg-[#F8F6F0] px-6">
            <a href="{{ route($akun?->dashboardRouteName() ?? 'dashboard') }}" class="flex min-w-0 flex-col">
                <x-logo-jebolin suffix=".com" warnaAksen="#1D4ED8" warnaAksenTerang="#1D4ED8" ukuran="lg" :modeGelap="false" />
                <span class="mt-1 truncate text-[11px] font-medium text-[#8B5E15]">
                    {{ $adalahAdminIt ? 'Admin IT · jebolin.com' : ($adalahAdmin ? 'Admin Konten · jebolin.com' : 'Portal Peserta · jebolin.com') }}
                </span>
            </a>

            <button type="button" @click="sidebarBuka = false"
                class="ml-2 inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-xl text-slate-600 transition hover:bg-[#ECE8DE] hover:text-[#0B1F42] lg:hidden"
                aria-label="Tutup sidebar">
                <i data-lucide="x" class="h-5 w-5"></i>
            </button>
        </div>

        <nav class="flex-1 overflow-y-auto px-4 pb-5 pt-5" aria-label="Navigasi dashboard">
            <div class="space-y-1.5">
                @if ($adalahAdmin)
                    @php
                        $aktifAdmin = request()->routeIs('admin.dashboard');
                        $aktifPaketAdmin = request()->routeIs('admin.paket.*');
                        $aktifSoalAdmin = request()->routeIs('admin.soal.*');
                        $aktifPembayaran = request()->routeIs('admin.pembayaran*');
                        $aktifKontenAdmin = request()->routeIs('admin.konten.*');
                        $aktifLaporan = request()->routeIs('admin.laporan-soal*');
                        $aktifAkunAdmin = request()->routeIs('admin.akun.*');
                        $aktifLog = request()->routeIs('admin.log');
                        $aktifKunciHalaman = request()->routeIs('admin.kunci-halaman.*');
                    @endphp
                    <a href="{{ route('admin.dashboard') }}" @if ($aktifAdmin) aria-current="page" @endif
                        class="{{ $navBase }} {{ $aktifAdmin ? $navActive : $navInactive }}">
                        @if ($aktifAdmin)
                            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                        @endif
                        <i data-lucide="layout-dashboard" class="{{ $iconBase }} {{ $aktifAdmin ? $iconActive : $iconInactive }}"></i>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('admin.paket.index') }}" @if ($aktifPaketAdmin) aria-current="page" @endif
                        class="{{ $navBase }} {{ $aktifPaketAdmin ? $navActive : $navInactive }}">
                        @if ($aktifPaketAdmin)
                            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                        @endif
                        <i data-lucide="package" class="{{ $iconBase }} {{ $aktifPaketAdmin ? $iconActive : $iconInactive }}"></i>
                        <span>Manajemen Paket</span>
                    </a>

                    <a href="{{ route('admin.soal.index') }}" @if ($aktifSoalAdmin) aria-current="page" @endif
                        class="{{ $navBase }} {{ $aktifSoalAdmin ? $navActive : $navInactive }}">
                        @if ($aktifSoalAdmin)
                            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                        @endif
                        <i data-lucide="file-question" class="{{ $iconBase }} {{ $aktifSoalAdmin ? $iconActive : $iconInactive }}"></i>
                        <span>Bank Soal</span>
                    </a>

                    @if ($adalahAdminIt)
                        <a href="{{ route('admin.pembayaran') }}" @if ($aktifPembayaran) aria-current="page" @endif
                            class="{{ $navBase }} {{ $aktifPembayaran ? $navActive : $navInactive }}">
                            @if ($aktifPembayaran)
                                <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#C27803]"></span>
                            @endif
                            <i data-lucide="credit-card" class="{{ $iconBase }} {{ $aktifPembayaran ? 'text-[#C27803]' : $iconInactive }}"></i>
                            <span>Pembayaran</span>
                        </a>
                    @endif

                    <a href="{{ route('admin.konten.index') }}" @if ($aktifKontenAdmin) aria-current="page" @endif
                        class="{{ $navBase }} {{ $aktifKontenAdmin ? $navActive : $navInactive }}">
                        @if ($aktifKontenAdmin)
                            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                        @endif
                        <i data-lucide="megaphone" class="{{ $iconBase }} {{ $aktifKontenAdmin ? $iconActive : $iconInactive }}"></i>
                        <span>Konten &amp; Banner</span>
                    </a>

                    <a href="{{ route('admin.laporan-soal') }}" @if ($aktifLaporan) aria-current="page" @endif
                        class="{{ $navBase }} {{ $aktifLaporan ? $navActive : $navInactive }}">
                        @if ($aktifLaporan)
                            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                        @endif
                        <i data-lucide="flag" class="{{ $iconBase }} {{ $aktifLaporan ? $iconActive : $iconInactive }}"></i>
                        <span>Laporan Soal</span>
                    </a>

                    @if ($adalahAdminIt)
                        <div class="my-2 border-t border-[#E6E1D6] pt-2">
                            <a href="{{ route('admin.akun.index') }}" @if ($aktifAkunAdmin) aria-current="page" @endif
                                class="{{ $navBase }} {{ $aktifAkunAdmin ? $navActive : $navInactive }}">
                                @if ($aktifAkunAdmin)
                                    <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#C27803]"></span>
                                @endif
                                <i data-lucide="users" class="{{ $iconBase }} {{ $aktifAkunAdmin ? 'text-[#C27803]' : $iconInactive }}"></i>
                                <span>Manajemen Akun</span>
                            </a>

                            <a href="{{ route('admin.log') }}" @if ($aktifLog) aria-current="page" @endif
                                class="{{ $navBase }} {{ $aktifLog ? $navActive : $navInactive }}">
                                @if ($aktifLog)
                                    <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#C27803]"></span>
                                @endif
                                <i data-lucide="activity" class="{{ $iconBase }} {{ $aktifLog ? 'text-[#C27803]' : $iconInactive }}"></i>
                                <span>Log Aktivitas</span>
                            </a>

                            <a href="{{ route('admin.kunci-halaman.index') }}" @if ($aktifKunciHalaman) aria-current="page" @endif
                                class="{{ $navBase }} {{ $aktifKunciHalaman ? $navActive : $navInactive }}">
                                @if ($aktifKunciHalaman)
                                    <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#C27803]"></span>
                                @endif
                                <i data-lucide="lock" class="{{ $iconBase }} {{ $aktifKunciHalaman ? 'text-[#C27803]' : $iconInactive }}"></i>
                                <span>Kunci Halaman</span>
                            </a>
                        </div>
                    @endif
                @else
                    @php
                        $aktifDash = request()->routeIs('dashboard');
                        $aktifFormasi = request()->routeIs('peserta.formasi.*');
                        $aktifPaket = request()->routeIs('peserta.paket.*');
                        $aktifMateri = request()->routeIs('peserta.materi.*');
                        $aktifRiwayat = request()->routeIs('peserta.riwayat.*', 'rapor.*');
                        $aktifBuku = request()->routeIs('buku-kesalahan.*');
                    @endphp
                    <a href="{{ route('dashboard') }}" @if ($aktifDash) aria-current="page" @endif
                        class="{{ $navBase }} {{ $aktifDash ? $navActive : $navInactive }}">
                        @if ($aktifDash)
                            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                        @endif
                        <i data-lucide="layout-dashboard" class="{{ $iconBase }} {{ $aktifDash ? $iconActive : $iconInactive }}"></i>
                        <span>Dashboard</span>
                    </a>

                    <a href="{{ route('peserta.formasi.index') }}" @if ($aktifFormasi) aria-current="page" @endif
                        class="{{ $navBase }} {{ $aktifFormasi ? $navActive : $navInactive }}">
                        @if ($aktifFormasi)
                            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                        @endif
                        <i data-lucide="map" class="{{ $iconBase }} {{ $aktifFormasi ? $iconActive : $iconInactive }}"></i>
                        <span>Formasi</span>
                    </a>

                    <a href="{{ route('peserta.paket.index') }}" @if ($aktifPaket) aria-current="page" @endif
                        class="{{ $navBase }} {{ $aktifPaket ? $navActive : $navInactive }}">
                        @if ($aktifPaket)
                            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                        @endif
                        <i data-lucide="layers" class="{{ $iconBase }} {{ $aktifPaket ? $iconActive : $iconInactive }}"></i>
                        <span>Paket Tryout</span>
                    </a>

                    <a href="{{ route('peserta.materi.index') }}" @if ($aktifMateri) aria-current="page" @endif
                        class="{{ $navBase }} {{ $aktifMateri ? $navActive : $navInactive }}">
                        @if ($aktifMateri)
                            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                        @endif
                        <i data-lucide="book-open-check" class="{{ $iconBase }} {{ $aktifMateri ? $iconActive : $iconInactive }}"></i>
                        <span>Materi</span>
                    </a>

                    <a href="{{ route('peserta.riwayat.index') }}" @if ($aktifRiwayat) aria-current="page" @endif
                        class="{{ $navBase }} {{ $aktifRiwayat ? $navActive : $navInactive }}">
                        @if ($aktifRiwayat)
                            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                        @endif
                        <i data-lucide="trending-up" class="{{ $iconBase }} {{ $aktifRiwayat ? $iconActive : $iconInactive }}"></i>
                        <span>Rapor</span>
                    </a>

                    <a href="{{ route('buku-kesalahan.index') }}" @if ($aktifBuku) aria-current="page" @endif
                        class="{{ $navBase }} {{ $aktifBuku ? $navActive : $navInactive }}">
                        @if ($aktifBuku)
                            <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                        @endif
                        <i data-lucide="rotate-ccw" class="{{ $iconBase }} {{ $aktifBuku ? $iconActive : $iconInactive }}"></i>
                        <span>Klinik Evaluasi</span>
                    </a>
                @endif

                @php $aktifProfil = request()->routeIs('akun.*'); @endphp
                <a href="{{ route('akun.keamanan') }}" @if ($aktifProfil) aria-current="page" @endif
                    class="{{ $navBase }} {{ $aktifProfil ? $navActive : $navInactive }}">
                    @if ($aktifProfil)
                        <span class="absolute bottom-2.5 left-0 top-2.5 w-[3.5px] rounded-r-full bg-[#1D4ED8]"></span>
                    @endif
                    <i data-lucide="user-check" class="{{ $iconBase }} {{ $aktifProfil ? $iconActive : $iconInactive }}"></i>
                    <span>Profil</span>
                </a>
            </div>

            <div class="mt-4 border-t border-[#E6E1D6] pt-4">
                <form id="form-keluar-sidebar" method="POST" action="{{ route('keluar') }}">
                    @csrf
                    <button type="button" @click="window.JebolinModal.konfirmasiKeluar('form-keluar-sidebar')"
                        class="group flex w-full cursor-pointer items-center gap-3 rounded-xl px-3.5 py-3 text-[14px] font-semibold text-rose-700 transition-all duration-200 hover:bg-rose-50 hover:text-rose-800">
                        <i data-lucide="log-out" class="h-[19px] w-[19px] shrink-0 text-rose-600 transition-colors group-hover:text-rose-800"></i>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </nav>
    </aside>

    <!-- KOLOM UTAMA -->
    <div class="min-h-screen min-w-0 overflow-x-hidden lg:pl-72">
        <header class="sticky top-0 z-30 border-b border-[#E6E1D6] bg-[#FCFBF8]/95 backdrop-blur-xl">
            <div class="flex h-[68px] items-center justify-between gap-3 px-4 sm:h-[82px] sm:gap-4 sm:px-6 lg:px-9">
                <div class="flex min-w-0 items-center gap-3">
                    <button type="button" @click="sidebarBuka = true"
                        class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] text-[#0B1F42] transition hover:bg-[#EAE5D9] lg:hidden"
                        aria-label="Buka navigasi">
                        <i data-lucide="menu" class="h-5 w-5"></i>
                    </button>

                    <div class="min-w-0">
                        <p class="truncate text-[11px] font-semibold text-[#C27803] sm:text-xs">
                            jebolin.com · {{ $roleLabel }}
                        </p>
                        <h1 class="truncate font-display text-base font-bold tracking-tight text-[#0B1F42] sm:text-lg lg:text-xl">
                            @yield('judul_halaman', 'Dashboard')
                        </h1>
                    </div>
                </div>

                <!-- Profil Pill Ujung Kanan -->
                <div class="relative ml-auto shrink-0" @click.outside="menuUser = false">
                    <button type="button" @click="menuUser = !menuUser"
                        class="flex items-center gap-3 rounded-2xl border border-[#E6E1D6] bg-[#F4F2EC] px-3 py-1.5 transition hover:border-[#1D4ED8]/40 hover:bg-[#FCFBF8] sm:px-3.5 sm:py-2"
                        aria-label="Menu pengguna">
                        <div class="hidden text-right sm:block">
                            <p class="max-w-[200px] truncate text-xs font-semibold text-[#0B1F42]">
                                {{ $akun?->name ?? 'Peserta' }}
                            </p>
                            <p class="max-w-[200px] truncate text-[11px] font-medium text-[#8B5E15]">
                                {{ $akun?->jenjang_pendidikan ? $akun->jenjang_pendidikan.($akun->jurusan ? ' · '.$akun->jurusan : '') : $roleLabel }}
                            </p>
                        </div>
                        <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-[#0B1F42] font-display text-xs font-bold text-amber-300 shadow-xs">
                            {{ $inisial }}
                        </div>
                    </button>

                    <div x-show="menuUser" x-cloak x-transition.opacity.duration.150ms
                        class="absolute right-0 mt-2 w-60 overflow-hidden rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] py-1.5 shadow-xl">
                        <div class="border-b border-[#EDE8DC] px-4 py-3">
                            <div class="truncate text-sm font-semibold text-[#0B1F42]">{{ $akun?->name }}</div>
                            <div class="truncate text-xs text-slate-500">{{ $akun?->email }}</div>
                            <div class="mt-1.5 flex items-center gap-1.5">
                                <span class="inline-flex rounded-md bg-[#E8EFFA] px-2 py-0.5 text-[11px] font-semibold text-[#1D4ED8]">{{ $roleLabel }}</span>
                                @if ($akun?->sudahVerifikasiEmail())
                                    <span class="inline-flex rounded-md bg-emerald-50 px-2 py-0.5 text-[10px] font-semibold text-emerald-700">Email Aktif</span>
                                @endif
                            </div>
                        </div>
                        <a href="{{ route('akun.keamanan') }}"
                            class="flex items-center gap-2.5 px-4 py-2.5 text-sm font-medium text-slate-700 transition hover:bg-[#F4F2EC] hover:text-[#0B1F42]">
                            <i data-lucide="user-check" class="h-4 w-4 text-[#1D4ED8]"></i>
                            <span>Profil</span>
                        </a>
                        <button type="button" @click="menuUser = false; window.JebolinModal.konfirmasiKeluar('form-keluar-sidebar')"
                            class="flex w-full items-center gap-2.5 px-4 py-2.5 text-left text-sm font-semibold text-rose-700 transition hover:bg-rose-50">
                            <i data-lucide="log-out" class="h-4 w-4"></i>
                            <span>Keluar</span>
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <main class="min-h-[calc(100vh-146px)] px-4 pb-24 pt-6 sm:px-6 sm:pb-24 sm:pt-7 lg:px-9">
            @yield('konten')
        </main>

        <footer class="border-t border-[#E6E1D6] bg-[#FCFBF8]/80">
            <div class="flex flex-col items-center justify-between gap-2 px-4 py-4 text-center sm:flex-row sm:px-6 sm:text-left lg:px-9">
                <p class="text-xs font-medium text-slate-600">&copy; {{ date('Y') }} {{ config('jebolin.legalitas.nama_entitas') }} · jebolin.com</p>
                <p class="text-[11px] font-medium text-slate-500">Ujian CAT Layar Penuh Terkunci · Peringkat Nasional, Provinsi &amp; Formasi</p>
            </div>
        </footer>
    </div>

    {{-- Floating AI Assistant "Jebolin Assist" Gaya Hostinger Bottom-Center — HANYA untuk Peserta --}}
    @if (! $adalahAdmin)
        @php
            $waCsNumber = preg_replace('/\D+/', '', (string) config('jebolin.kontak.whatsapp_cs', '')) ?? '';
            $waCsPesan = urlencode('Halo CS jebolin.com, saya '.($akun?->name ?? 'Peserta').' ('.($akun?->email ?? '-').') butuh bantuan.');
        @endphp
        <div x-data="{
            bukaBantuan: false,
            inputTanya: '',
            pesan: [
                { dari: 'bot', teks: 'Halo! Saya Jebolin Assist. Tanyakan strategi formasi, ambang aman 2024, passing grade, materi Mr. Bayu, atau pembayaran QRIS.' }
            ],
            tanyaCepat(topik) {
                const teksTanya = (topik || this.inputTanya).trim();
                if (!teksTanya) return;
                this.bukaBantuan = true;
                this.pesan.push({ dari: 'user', teks: teksTanya });
                this.inputTanya = '';
                const q = teksTanya.toLowerCase();
                let jawab = 'Saya belum menemukan jawaban spesifik untuk pertanyaan itu. Pilih topik cepat di bawah atau langsung hubungi tim CS kami.';
                if (q.includes('bayar') || q.includes('qris') || q.includes('transfer') || q.includes('aktif')) {
                    jawab = 'Pembayaran QRIS Dinamis & Transfer diverifikasi otomatis / cepat (< 5 menit) dan statusnya ter-update otomatis di modal checkout. Jika saldo terpotong tapi belum aktif, hubungi CS untuk aktivasi atau refund 100%.';
                } else if (q.includes('pg') || q.includes('passing') || q.includes('komposisi') || q.includes('110')) {
                    jawab = 'Komposisi resmi SKD CPNS BKN (KepmenPANRB 321/2024): 110 soal · 100 menit · Skor maks 550. TWK 30 soal (PG 65), TIU 35 soal (PG 80), TKP 45 soal (PG 166).';
                } else if (q.includes('ambang') || q.includes('aman') || q.includes('2024') || q.includes('rasio')) {
                    jawab = 'Ambang Aman Formasi dihitung dari PG resmi BKN + profil keketatan instansi 2024 + kuota kursi (batas SKB 3× kuota) + jumlah jurusan prodi. Bila ada ≥3 pesaing live di jebolin.com, sistem memadukan 70% acuan 2024 + 30% data live.';
                } else if (q.includes('formasi') || q.includes('sebaran') || q.includes('aceh') || q.includes('peta') || q.includes('3d')) {
                    jawab = 'Buka menu Formasi di sidebar! Tersedia filter Eksklusif ≤2 Jurusan, Komparator 3 Formasi, serta Peta 3D Indonesia untuk melihat jumlah formasi dan peserta per provinsi (Aceh, Sumut, dst.).';
                } else if (q.includes('skb') || q.includes('40') || q.includes('60')) {
                    jawab = 'Bobot kelulusan akhir resmi BKN adalah SKD 40% : SKB 60%. Gunakan Kalkulator Integrasi SKD+SKB di tab Simulasi halaman Formasi untuk menghitung berapa poin SKB yang dibutuhkan agar menyalip pesaing.';
                } else if (q.includes('gratis') || q.includes('profil') || q.includes('verifikasi')) {
                    jawab = 'Untuk membuka 3 paket tryout gratis, pastikan data diri (No. WhatsApp, Provinsi, Jenjang, Jurusan) lengkap 100% dan email sudah terverifikasi OTP 6 digit di menu Profil.';
                } else if (q.includes('bayu') || q.includes('video') || q.includes('materi')) {
                    jawab = 'Buka menu Materi & Video (Mini-LMS) untuk melihat status penguasaan per sub-materi (mis. TIU Verbal/Deret) beserta tautan video Mr. Bayu Edutech dan tombol latihan soal langsung.';
                } else if (q.includes('lapor') || q.includes('kunci') || q.includes('salah')) {
                    jawab = 'Menemukan kunci soal meragukan? Buka detail Rapor sesi ujian lalu tekan Laporkan Soal agar segera dikoreksi Tim Konten.';
                }
                setTimeout(() => {
                    this.pesan.push({ dari: 'bot', teks: jawab });
                    this.$nextTick(() => {
                        if (this.$refs.logChat) this.$refs.logChat.scrollTop = this.$refs.logChat.scrollHeight;
                    });
                }, 130);
            }
        }" class="fixed bottom-4 left-1/2 z-40 w-[calc(100%-1.5rem)] max-w-[540px] -translate-x-1/2">
            {{-- Panel Chat Mengambang Terpusat (Gaya Hostinger Kodee Enhanced) --}}
            <div x-show="bukaBantuan" x-cloak x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 translate-y-3 scale-[0.98]"
                x-transition:enter-end="opacity-100 translate-y-0 scale-100"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0 scale-100"
                x-transition:leave-end="opacity-0 translate-y-2 scale-[0.98]"
                class="mb-2.5 flex flex-col overflow-hidden rounded-[24px] border border-[#C9D8EE] bg-[#FCFBF8] shadow-[0_30px_70px_-20px_rgba(11,31,66,0.5)]">
                <div class="flex items-center justify-between bg-gradient-to-r from-[#081733] via-[#0B1F42] to-[#1D4ED8] px-5 py-3.5 text-white">
                    <div class="flex items-center gap-3">
                        <span class="relative flex h-9 w-9 items-center justify-center rounded-xl bg-white/15 ring-1 ring-white/25">
                            <i data-lucide="sparkles" class="h-4 w-4 text-amber-300"></i>
                            <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full bg-emerald-400 ring-2 ring-[#0B1F42]"></span>
                        </span>
                        <div>
                            <div class="font-display text-sm font-bold leading-tight">Jebolin Assist</div>
                            <div class="text-[11px] text-sky-100/90">Asisten Tryout, Ambang 2024 &amp; CS · {{ config('jebolin.kontak.jam_layanan') }}</div>
                        </div>
                    </div>
                    <button type="button" @click="bukaBantuan = false" class="rounded-xl bg-white/15 p-1.5 text-white transition hover:bg-white/25" aria-label="Tutup bantuan">
                        <i data-lucide="x" class="h-4 w-4"></i>
                    </button>
                </div>

                <div x-ref="logChat" class="max-h-64 space-y-2.5 overflow-y-auto bg-[#F4F2EC] p-4 text-xs">
                    <template x-for="(m, i) in pesan" :key="i">
                        <div class="flex" :class="m.dari === 'user' ? 'justify-end' : 'justify-start'">
                            <div class="max-w-[86%] rounded-2xl px-3.5 py-2.5 leading-relaxed shadow-2xs"
                                :class="m.dari === 'user' ? 'rounded-br-sm bg-[#1D4ED8] text-white' : 'rounded-bl-sm border border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42]'"
                                x-text="m.teks"></div>
                        </div>
                    </template>
                </div>

                <div class="space-y-2.5 border-t border-[#E6E1D6] bg-[#FCFBF8] p-3.5">
                    <div class="flex flex-wrap gap-1.5 text-[11px] font-semibold">
                        <button type="button" @click="tanyaCepat('Bagaimana hitung ambang aman 2024?')" class="rounded-full border border-[#C9D8EE] bg-[#EEF3FB] px-3 py-1 text-[#0B1F42] transition hover:border-[#1D4ED8] hover:bg-[#DDE7F7]">Ambang Aman 2024</button>
                        <button type="button" @click="tanyaCepat('Cara buka 3 tryout gratis?')" class="rounded-full border border-[#C9D8EE] bg-[#EEF3FB] px-3 py-1 text-[#0B1F42] transition hover:border-[#1D4ED8] hover:bg-[#DDE7F7]">Syarat Gratis</button>
                        <button type="button" @click="tanyaCepat('Passing grade SKD 110 soal?')" class="rounded-full border border-[#C9D8EE] bg-[#EEF3FB] px-3 py-1 text-[#0B1F42] transition hover:border-[#1D4ED8] hover:bg-[#DDE7F7]">PG SKD 110</button>
                        <button type="button" @click="tanyaCepat('Cara pakai peta 3D formasi?')" class="rounded-full border border-[#C9D8EE] bg-[#EEF3FB] px-3 py-1 text-[#0B1F42] transition hover:border-[#1D4ED8] hover:bg-[#DDE7F7]">Peta 3D</button>
                        <button type="button" @click="tanyaCepat('Rumus integrasi SKD 40 SKB 60?')" class="rounded-full border border-[#C9D8EE] bg-[#EEF3FB] px-3 py-1 text-[#0B1F42] transition hover:border-[#1D4ED8] hover:bg-[#DDE7F7]">SKD 40 : SKB 60</button>
                        <button type="button" @click="tanyaCepat('Pembayaran QRIS belum aktif?')" class="rounded-full border border-amber-300 bg-[#FEF9EC] px-3 py-1 text-[#78350F] transition hover:border-[#C27803]">Bantuan QRIS</button>
                    </div>

                    @if ($waCsNumber !== '')
                        <a href="https://wa.me/{{ $waCsNumber }}?text={{ $waCsPesan }}" target="_blank" rel="noopener"
                            class="flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 py-2 text-[11px] font-semibold text-white transition hover:bg-emerald-800">
                            <i data-lucide="message-circle" class="h-3.5 w-3.5"></i>
                            <span>Eskalasi ke CS WhatsApp Manusia</span>
                        </a>
                    @else
                        <a href="mailto:{{ config('jebolin.legalitas.email_resmi', 'halo@jebolin.com') }}"
                            class="flex w-full items-center justify-center gap-2 rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] py-2 text-[11px] font-semibold text-[#0B1F42] transition hover:border-[#1D4ED8]">
                            <i data-lucide="mail" class="h-3.5 w-3.5 text-[#1D4ED8]"></i>
                            <span>Hubungi CS: {{ config('jebolin.legalitas.email_resmi', 'halo@jebolin.com') }}</span>
                        </a>
                    @endif
                </div>
            </div>

            {{-- Dock Input Pill Bawah-Tengah (Gaya Hostinger) --}}
            <form @submit.prevent="tanyaCepat()"
                class="flex items-center gap-2 rounded-full border border-[#0B1F42]/15 bg-[#0B1F42]/95 p-1.5 pl-2 shadow-[0_18px_45px_-12px_rgba(8,23,51,0.55)] backdrop-blur-xl ring-1 ring-white/10">
                <button type="button" @click="bukaBantuan = !bukaBantuan"
                    class="relative flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-[#1D4ED8] to-[#D97706] text-white shadow-sm transition hover:scale-105"
                    aria-label="Buka atau tutup Jebolin Assist">
                    <i data-lucide="sparkles" class="h-4 w-4"></i>
                    <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full bg-emerald-400 ring-2 ring-[#0B1F42]"></span>
                </button>
                <input x-model="inputTanya" @focus="bukaBantuan = true" type="text"
                    placeholder="Tanya Jebolin Assist (formasi, ambang 2024, PG, QRIS)..."
                    class="min-w-0 flex-1 bg-transparent px-1 text-xs font-medium text-white placeholder-sky-100/70 focus:outline-none sm:text-[13px]">
                <button type="button" @click="bukaBantuan = !bukaBantuan"
                    class="hidden shrink-0 items-center gap-1 rounded-full bg-white/10 px-2.5 py-1.5 text-[11px] font-semibold text-amber-200 transition hover:bg-white/20 sm:inline-flex">
                    <span x-text="bukaBantuan ? 'Tutup' : 'Topik'"></span>
                </button>
                <button type="submit"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#D97706] text-white shadow-sm transition hover:bg-[#B45309]"
                    aria-label="Kirim pertanyaan ke Jebolin Assist">
                    <i data-lucide="send" class="h-4 w-4"></i>
                </button>
            </form>
        </div>
    @endif

    @if (session('sukses'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.JebolinModal) window.JebolinModal.toastSukses(@js(session('sukses')));
            });
        </script>
    @endif

    @if (session('galat'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.JebolinModal) window.JebolinModal.toastGalat(@js(session('galat')));
            });
        </script>
    @endif
</body>
</html>
