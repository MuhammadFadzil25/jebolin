<?php

use App\Http\Controllers\Admin\BankSoalAdminController;
use App\Http\Controllers\Admin\KontenAdminController;
use App\Http\Controllers\Admin\PaketTryoutAdminController;
use App\Http\Controllers\AdminIT\DashboardAdminController;
use App\Http\Controllers\AdminIT\KunciHalamanAdminController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Auth\KeamananAkunController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Peserta\BukuKesalahanController;
use App\Http\Controllers\Peserta\DashboardPesertaController;
use App\Http\Controllers\Peserta\LaporanSoalController;
use App\Http\Controllers\Peserta\MateriBelajarController;
use App\Http\Controllers\Peserta\PembayaranController;
use App\Http\Controllers\Peserta\UjianCatController;
use App\Http\Controllers\Publik\AksiNyataController;
use App\Http\Controllers\Publik\BerandaHeroController;
use App\Http\Controllers\Publik\BerandaUtamaController;
use App\Http\Controllers\Publik\CekFormasiPublikController;
use App\Http\Controllers\Publik\KalkulatorPublikController;
use App\Http\Controllers\Publik\MateriController;
use App\Http\Controllers\Publik\SeoController;
use Illuminate\Support\Facades\Route;

// First Navbar — Halaman utama korporat jebolin.com & SEO magnet publik
Route::get('/', [BerandaUtamaController::class, 'beranda'])
    ->middleware('kunci.halaman:beranda')
    ->name('beranda');
Route::get('/cek-formasi', [CekFormasiPublikController::class, 'index'])
    ->middleware('kunci.halaman:cek_formasi')
    ->name('publik.cek-formasi');
Route::get('/kalkulator-skd-skb', [KalkulatorPublikController::class, 'index'])
    ->middleware('kunci.halaman:kalkulator')
    ->name('kalkulator.skd-skb');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('seo.sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('seo.robots');
Route::get('/materi', [MateriController::class, 'index'])
    ->middleware('kunci.halaman:materi')
    ->name('materi');
Route::get('/alumni', [BerandaUtamaController::class, 'alumni'])
    ->middleware('kunci.halaman:alumni')
    ->name('alumni');
Route::get('/aksi-nyata', [AksiNyataController::class, 'index'])
    ->middleware('kunci.halaman:aksi_nyata')
    ->name('aksi-nyata');
Route::get('/produk', [BerandaUtamaController::class, 'produk'])
    ->middleware('kunci.halaman:produk')
    ->name('produk');
Route::get('/kebijakan-privasi', [BerandaUtamaController::class, 'legalPrivasi'])->name('legal.privasi');
Route::get('/syarat-ketentuan', [BerandaUtamaController::class, 'legalSyarat'])->name('legal.syarat');
Route::get('/verifikasi/rapor/{kode}', [BerandaUtamaController::class, 'verifikasiRapor'])
    ->middleware('throttle:30,1')
    ->name('verifikasi.rapor');

// Second Navbar — Satu halaman per ekosistem jalur (default terkunci via KunciHalamanService)
Route::get('/{slug}', [BerandaHeroController::class, 'index'])
    ->whereIn('slug', ['cpns', 'bumn', 'pppk', 'kedinasan', 'utbk'])
    ->middleware('kunci.halaman:jalur')
    ->name('beranda.jalur');

// Autentikasi (Guest)
Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [AuthController::class, 'formMasuk'])->name('login');
    Route::post('/masuk', [AuthController::class, 'masuk'])->middleware('throttle:10,1')->name('masuk.proses');
    Route::get('/daftar', [AuthController::class, 'formDaftar'])->name('daftar');
    Route::post('/daftar', [AuthController::class, 'daftar'])->middleware('throttle:10,1')->name('daftar.proses');

    // Lupa & Reset Kata Sandi
    Route::get('/lupa-sandi', [PasswordResetController::class, 'formLupaSandi'])->name('password.request');
    Route::post('/lupa-sandi', [PasswordResetController::class, 'kirimTautanReset'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-sandi/{token}', [PasswordResetController::class, 'formResetSandi'])->name('password.reset');
    Route::post('/reset-sandi', [PasswordResetController::class, 'prosesResetSandi'])->middleware('throttle:5,1')->name('password.update');

    // Tantangan 2FA
    Route::get('/tantangan-2fa', [AuthController::class, 'form2fa'])->name('auth.2fa.form');
    Route::post('/tantangan-2fa', [AuthController::class, 'verifikasi2fa'])->middleware('throttle:10,1')->name('auth.2fa.verifikasi');

    // Login / Daftar dengan Google
    Route::get('/auth/google', [GoogleAuthController::class, 'arahkanKeGoogle'])->name('auth.google');
    Route::get('/auth/google/callback', [GoogleAuthController::class, 'callbackGoogle'])->name('auth.google.callback');
});

// Rute Bersama Terautentikasi (Wajib Aktif)
Route::middleware(['auth', 'akun.aktif'])->group(function (): void {
    Route::post('/keluar', [AuthController::class, 'keluar'])->name('keluar');
    Route::get('/akun/keamanan', [KeamananAkunController::class, 'index'])->name('akun.keamanan');
    Route::put('/akun/profil', [KeamananAkunController::class, 'perbaruiProfil'])
        ->middleware('throttle:15,1')
        ->name('akun.profil.update');
    Route::put('/akun/sandi', [KeamananAkunController::class, 'perbaruiSandi'])
        ->middleware('throttle:10,1')
        ->name('akun.sandi');
    Route::post('/akun/email/kirim-kode', [KeamananAkunController::class, 'kirimKodeEmail'])
        ->middleware('throttle:6,1')
        ->name('akun.email.kirim');
    Route::post('/akun/email/verifikasi', [KeamananAkunController::class, 'verifikasiKodeEmail'])
        ->middleware('throttle:10,1')
        ->name('akun.email.verifikasi');
    Route::post('/akun/2fa/siapkan', [KeamananAkunController::class, 'siapkan2fa'])
        ->middleware('throttle:10,1')
        ->name('akun.2fa.siapkan');
    Route::post('/akun/2fa/aktifkan', [KeamananAkunController::class, 'aktifkan2fa'])
        ->middleware('throttle:10,1')
        ->name('akun.2fa.aktifkan');
    Route::delete('/akun/2fa/nonaktifkan', [KeamananAkunController::class, 'nonaktifkan2fa'])
        ->middleware('throttle:10,1')
        ->name('akun.2fa.nonaktifkan');
    Route::put('/akun/notifikasi', [KeamananAkunController::class, 'perbaruiNotifikasi'])
        ->middleware('throttle:15,1')
        ->name('akun.notifikasi.update');
});

// Role: Peserta
Route::middleware(['auth', 'akun.aktif', 'role:peserta'])->group(function (): void {
    Route::get('/dashboard', [DashboardPesertaController::class, 'index'])->name('dashboard');
    Route::get('/formasi', [DashboardPesertaController::class, 'formasi'])->name('peserta.formasi.index');
    Route::get('/paket-tryout', [DashboardPesertaController::class, 'paket'])->name('peserta.paket.index');
    Route::get('/materi-belajar', [MateriBelajarController::class, 'index'])->name('peserta.materi.index');
    Route::get('/materi-belajar/pembahasan/{sesi}', [MateriBelajarController::class, 'pembahasan'])->name('peserta.materi.pembahasan');
    Route::post('/materi-belajar/latihan/{topik}', [MateriBelajarController::class, 'mulaiLatihanTopik'])
        ->middleware('throttle:20,1')
        ->name('peserta.materi.latihan');
    Route::get('/riwayat-tryout', [DashboardPesertaController::class, 'riwayat'])->name('peserta.riwayat.index');
    Route::get('/rapor-analitik', [DashboardPesertaController::class, 'riwayat'])->name('peserta.rapor.index');
    Route::post('/soal/{soal}/lapor', [LaporanSoalController::class, 'simpan'])
        ->middleware('throttle:15,1')
        ->name('soal.lapor');
    Route::post('/dashboard/karier', [DashboardPesertaController::class, 'simpanKarier'])
        ->middleware('throttle:30,1')
        ->name('dashboard.karier');
    Route::post('/dashboard/formasi', [DashboardPesertaController::class, 'simpanFormasi'])
        ->middleware('throttle:30,1')
        ->name('dashboard.formasi');
    Route::post('/dashboard/ulasan', [DashboardPesertaController::class, 'simpanUlasan'])
        ->middleware('throttle:10,1')
        ->name('dashboard.ulasan');

    // Klinik Evaluasi (alias baru untuk Buku Kesalahan)
    Route::get('/buku-kesalahan', [BukuKesalahanController::class, 'index'])->name('buku-kesalahan.index');
    Route::get('/klinik-evaluasi', [BukuKesalahanController::class, 'index'])->name('klinik-evaluasi.index');
    Route::post('/buku-kesalahan/mulai-rombak', [BukuKesalahanController::class, 'mulaiRombak'])
        ->middleware('throttle:20,1')
        ->name('buku-kesalahan.rombak');

    // Pembayaran QRIS EMVCo Real & Transfer Bank
    Route::post('/pembayaran/buat-invoice', [PembayaranController::class, 'buatInvoice'])
        ->middleware('throttle:20,1')
        ->name('pembayaran.buat-invoice');
    Route::post('/pembayaran/{transaksi}/konfirmasi', [PembayaranController::class, 'konfirmasi'])
        ->middleware('throttle:20,1')
        ->name('pembayaran.konfirmasi');
    Route::get('/pembayaran/{transaksi}/status', [PembayaranController::class, 'status'])
        ->middleware('throttle:60,1')
        ->name('pembayaran.status');

    Route::post('/tryout/{paket:slug}/mulai', [UjianCatController::class, 'mulai'])
        ->middleware('throttle:20,1')
        ->name('ujian.mulai');
    Route::get('/ujian/{sesi}', [UjianCatController::class, 'tampil'])->name('ujian.tampil');
    Route::post('/ujian/{sesi}/jawaban', [UjianCatController::class, 'simpanJawaban'])
        ->middleware('throttle:120,1')
        ->name('ujian.simpan-jawaban');
    Route::post('/ujian/{sesi}/pelanggaran', [UjianCatController::class, 'catatPelanggaran'])
        ->middleware('throttle:30,1')
        ->name('ujian.pelanggaran');
    Route::post('/ujian/{sesi}/selesai', [UjianCatController::class, 'selesai'])
        ->middleware('throttle:20,1')
        ->name('ujian.selesai');
    Route::get('/rapor/{sesi}', [UjianCatController::class, 'rapor'])->name('rapor.tampil');
});

// Role: Pengelola (Admin IT, Admin, & Tim Konten)
Route::middleware(['auth', 'akun.aktif', 'role:admin_it,admin,tim_konten'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/dashboard', [DashboardAdminController::class, 'index'])->name('dashboard');

        // Manajemen Paket Tryout, Harga, Gratis/Berbayar & Pemetaan Soal
        Route::get('/paket', [PaketTryoutAdminController::class, 'index'])->name('paket.index');
        Route::post('/paket', [PaketTryoutAdminController::class, 'store'])->name('paket.store');
        Route::get('/paket/{paket}/edit', [PaketTryoutAdminController::class, 'edit'])->name('paket.edit');
        Route::put('/paket/{paket}', [PaketTryoutAdminController::class, 'update'])->name('paket.update');
        Route::delete('/paket/{paket}', [PaketTryoutAdminController::class, 'destroy'])->name('paket.destroy');
        Route::get('/paket/{paket}/soal', [PaketTryoutAdminController::class, 'kelolaSoal'])->name('paket.soal');
        Route::post('/paket/{paket}/soal/pasang', [PaketTryoutAdminController::class, 'pasangSoal'])->name('paket.soal.pasang');
        Route::delete('/paket/{paket}/soal/{soal}', [PaketTryoutAdminController::class, 'lepasSoal'])->name('paket.soal.lepas');

        // Manajemen Bank Soal (input satu-per-satu, opsi A-E, pembahasan per opsi & import CSV/XLSX)
        Route::get('/soal', [BankSoalAdminController::class, 'index'])->name('soal.index');
        Route::get('/soal/template-import', [BankSoalAdminController::class, 'unduhTemplateImport'])->name('soal.template');
        Route::post('/soal/import', [BankSoalAdminController::class, 'importSpreadsheet'])
            ->middleware('throttle:15,1')
            ->name('soal.import');
        Route::get('/soal/buat', [BankSoalAdminController::class, 'create'])->name('soal.create');
        Route::post('/soal', [BankSoalAdminController::class, 'store'])->name('soal.store');
        Route::get('/soal/{soal}/edit', [BankSoalAdminController::class, 'edit'])->name('soal.edit');
        Route::put('/soal/{soal}', [BankSoalAdminController::class, 'update'])->name('soal.update');
        Route::patch('/soal/{soal}/arsip', [BankSoalAdminController::class, 'arsipkan'])->name('soal.arsip');
        Route::patch('/soal/{soal}/pulihkan', [BankSoalAdminController::class, 'pulihkan'])->name('soal.pulihkan');
        Route::delete('/soal/{soal}', [BankSoalAdminController::class, 'destroy'])->name('soal.destroy');
        Route::post('/topik', [BankSoalAdminController::class, 'simpanTopik'])->name('topik.store');

        // Manajemen Konten Dashboard Peserta & Halaman Publik
        Route::get('/konten', [KontenAdminController::class, 'index'])->name('konten.index');
        Route::post('/konten/pengumuman', [KontenAdminController::class, 'simpanPengumuman'])->name('konten.pengumuman.store');
        Route::put('/konten/pengumuman/{pengumuman}', [KontenAdminController::class, 'ubahPengumuman'])->name('konten.pengumuman.update');
        Route::delete('/konten/pengumuman/{pengumuman}', [KontenAdminController::class, 'hapusPengumuman'])->name('konten.pengumuman.destroy');
        Route::post('/konten/jadwal', [KontenAdminController::class, 'simpanJadwal'])->name('konten.jadwal.store');
        Route::delete('/konten/jadwal/{jadwal}', [KontenAdminController::class, 'hapusJadwal'])->name('konten.jadwal.destroy');
        Route::post('/konten/materi', [KontenAdminController::class, 'simpanMateri'])->name('konten.materi.store');
        Route::delete('/konten/materi/{materi}', [KontenAdminController::class, 'hapusMateri'])->name('konten.materi.destroy');
        Route::post('/konten/aksi-nyata', [KontenAdminController::class, 'simpanAksi'])->name('konten.aksi.store');
        Route::delete('/konten/aksi-nyata/{aksi}', [KontenAdminController::class, 'hapusAksi'])->name('konten.aksi.destroy');
        Route::patch('/konten/ulasan/{ulasan}/toggle', [KontenAdminController::class, 'toggleUlasan'])->name('konten.ulasan.toggle');
        Route::post('/konten/ulasan', [KontenAdminController::class, 'simpanUlasan'])->name('konten.ulasan.store');
        Route::delete('/konten/ulasan/{ulasan}', [KontenAdminController::class, 'hapusUlasan'])->name('konten.ulasan.destroy');
        Route::post('/konten/mitra', [KontenAdminController::class, 'simpanMitra'])->name('konten.mitra.store');
        Route::patch('/konten/mitra/{mitra}/toggle', [KontenAdminController::class, 'toggleMitra'])->name('konten.mitra.toggle');
        Route::delete('/konten/mitra/{mitra}', [KontenAdminController::class, 'hapusMitra'])->name('konten.mitra.destroy');

        // Laporan Soal Peserta
        Route::get('/laporan-soal', [DashboardAdminController::class, 'laporanSoal'])->name('laporan-soal');
        Route::patch('/laporan-soal/{laporan}', [DashboardAdminController::class, 'tindakLaporanSoal'])
            ->middleware('throttle:30,1')
            ->name('laporan-soal.tindak');

        // KHUSUS Admin IT: Pembayaran, Log Aktivitas, & Manajemen Akun/Role
        Route::middleware('role:admin_it')->group(function (): void {
            Route::get('/pembayaran', [DashboardAdminController::class, 'pembayaran'])->name('pembayaran');
            Route::post('/pembayaran/{transaksi}/setujui', [DashboardAdminController::class, 'setujuiPembayaran'])
                ->middleware('throttle:30,1')
                ->name('pembayaran.setujui');
            Route::post('/pembayaran/{transaksi}/tolak', [DashboardAdminController::class, 'tolakPembayaran'])
                ->middleware('throttle:30,1')
                ->name('pembayaran.tolak');
            Route::get('/log-aktivitas', [DashboardAdminController::class, 'log'])->name('log');
            Route::get('/kunci-halaman', [KunciHalamanAdminController::class, 'index'])->name('kunci-halaman.index');
            Route::patch('/kunci-halaman/{kunci}', [KunciHalamanAdminController::class, 'toggle'])
                ->middleware('throttle:60,1')
                ->name('kunci-halaman.toggle');
            Route::post('/kunci-halaman/grup', [KunciHalamanAdminController::class, 'ubahGrup'])
                ->middleware('throttle:30,1')
                ->name('kunci-halaman.grup');
            Route::get('/akun', [DashboardAdminController::class, 'akun'])->name('akun.index');
            Route::post('/akun', [DashboardAdminController::class, 'buatAkun'])
                ->middleware('throttle:30,1')
                ->name('akun.store');
            Route::patch('/akun/{user}/role', [DashboardAdminController::class, 'ubahRoleAkun'])
                ->middleware('throttle:30,1')
                ->name('akun.role');
            Route::patch('/akun/{user}/status', [DashboardAdminController::class, 'ubahStatusAkun'])
                ->middleware('throttle:30,1')
                ->name('akun.status');
        });
    });
