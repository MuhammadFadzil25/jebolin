<?php

namespace Database\Seeders;

use App\Enums\JenisMutasiKredit;
use App\Enums\MetodeSkoring;
use App\Enums\RoleSlug;
use App\Models\DompetKredit;
use App\Models\JadwalSeleksi;
use App\Models\JalurUjian;
use App\Models\MutasiKredit;
use App\Models\OpsiJawaban;
use App\Models\PaketTryout;
use App\Models\PengumumanDashboard;
use App\Models\PerbandinganMateri;
use App\Models\Soal;
use App\Models\StatistikSoalGlobal;
use App\Models\SubtesUjian;
use App\Models\TopikMateri;
use App\Models\User;
use App\Services\Keamanan\KunciHalamanService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class JebolinAwalSeeder extends Seeder
{
    public function run(): void
    {
        app(KunciHalamanService::class)->sinkronkanDefault();

        $daftarJalur = [
            [
                'slug' => 'cpns',
                'label' => 'CPNS / SKD',
                'nama_sub_brand' => 'Jebolin ASN',
                'warna_primer' => '#1E3A8A',
                'warna_aksen' => '#059669',
                'judul_hero' => 'Simulasi CAT SKD seperti ujian asli',
                'metadata_hero' => 'TWK, TIU, TKP sesuai ambang batas terbaru dengan ranking khusus formasi pilihanmu',
                'skala_skor_label' => 'Skor maks 550 · PG 311',
                'catatan_paket' => 'Tersedia 3 paket gratis (masing-masing 1× ikut) dan paket pendalaman Rp5.000.',
                'urutan' => 1,
                'subtes' => [
                    ['kode' => 'TWK', 'nama' => 'Tes Wawasan Kebangsaan', 'metode' => MetodeSkoring::BinerBkn, 'pg' => 65, 'maks' => 150],
                    ['kode' => 'TIU', 'nama' => 'Tes Inteligensi Umum', 'metode' => MetodeSkoring::BinerBkn, 'pg' => 80, 'maks' => 175],
                    ['kode' => 'TKP', 'nama' => 'Tes Karakteristik Pribadi', 'metode' => MetodeSkoring::SkalaTkp, 'pg' => 166, 'maks' => 225],
                ],
                'jadwal' => [
                    'judul_tahap' => 'Seleksi Kompetensi Dasar (SKD)',
                    'keterangan' => 'Jadwal resmi diperbarui mengikuti pengumuman BKN',
                    'hari_lagi' => 14,
                ],
                'paket' => [
                    ['slug' => 'cpns-gratis-1', 'judul' => 'Tryout SKD Gratis 1', 'tipe' => 'gratis', 'ringkasan' => 'Level 1 — Dasar · Pemetaan Awal · 15 menit', 'komposisi' => ['Level' => 'Dasar', 'TWK' => '1 soal', 'TIU' => '2 soal', 'TKP' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'cpns-gratis-2', 'judul' => 'Tryout SKD Gratis 2', 'tipe' => 'gratis', 'ringkasan' => 'Level 2 — Menengah · Standar Seleksi · 15 menit', 'komposisi' => ['Level' => 'Menengah', 'TWK' => '1 soal', 'TIU' => '2 soal', 'TKP' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'cpns-gratis-3', 'judul' => 'Tryout SKD Gratis 3', 'tipe' => 'gratis', 'ringkasan' => 'Level 3 — HOTS · Simulasi Skor Aman · 15 menit', 'komposisi' => ['Level' => 'HOTS', 'TWK' => '1 soal', 'TIU' => '2 soal', 'TKP' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'cpns-premium-1', 'judul' => 'Tryout SKD Premium HOTS 1', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['TWK' => 'Penalaran', 'TIU' => 'Cepat 10 dtk', 'TKP' => 'Studi kasus'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                    ['slug' => 'cpns-premium-2', 'judul' => 'Tryout SKD Premium HOTS 2', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['TWK' => 'Integritas', 'TIU' => 'Silogisme', 'TKP' => 'Pelayanan'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                    ['slug' => 'cpns-premium-3', 'judul' => 'Tryout SKD Premium HOTS 3', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['TWK' => 'Bela Negara', 'TIU' => 'Matriks & Deret', 'TKP' => 'TIK'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                    ['slug' => 'cpns-bank-soal-2026', 'judul' => 'Bank Soal SKD 2026 + Pembahasan Per Opsi', 'tipe' => 'reguler', 'kategori_produk' => 'bank_soal', 'ringkasan' => 'Latihan mendalam + kunci & penjelasan alasan setiap opsi A–E gaya UWorld', 'komposisi' => ['TWK' => 'Kisi-kisi 2026', 'TIU' => 'HOTS', 'TKP' => 'Skala 1–5'], 'durasi' => 30, 'gratis' => false, 'harga' => 15000],
                    ['slug' => 'cpns-tryout-akbar-2026', 'judul' => 'Tryout Akbar SKD Nasional Batch 1', 'tipe' => 'reguler', 'kategori_produk' => 'tryout_akbar', 'is_tryout_akbar' => true, 'ringkasan' => 'Event serentak 1× ikut · Peringkat live-updating nasional, provinsi & formasi', 'komposisi' => ['Aturan' => '1× Ikut', 'Jadwal' => 'Berlangsung', 'Peringkat' => 'Live'], 'durasi' => 25, 'gratis' => false, 'harga' => 15000],
                ],
            ],
            [
                'slug' => 'bumn',
                'label' => 'BUMN',
                'nama_sub_brand' => 'Jebolin BUMN',
                'warna_primer' => '#0F766E',
                'warna_aksen' => '#0284C7',
                'judul_hero' => 'Taklukkan TKD, AKHLAK & Inggris RBB',
                'metadata_hero' => 'Simulasi bertimer ketat per sesi sesuai format Rekrutmen Bersama BUMN',
                'skala_skor_label' => 'Skor maks 100 · PG 58',
                'catatan_paket' => '3 paket gratis (1× ikut per akun) dan paket pendalaman Rp5.000.',
                'urutan' => 2,
                'subtes' => [
                    ['kode' => 'TKD', 'nama' => 'Tes Kemampuan Dasar', 'metode' => MetodeSkoring::BinerBkn, 'pg' => 58, 'maks' => 100],
                    ['kode' => 'AKHLAK', 'nama' => 'Core Values AKHLAK', 'metode' => MetodeSkoring::SkalaTkp, 'pg' => 65, 'maks' => 100],
                ],
                'jadwal' => [
                    'judul_tahap' => 'Tes Online Tahap 1 RBB',
                    'keterangan' => 'TKD, Core Values AKHLAK, dan Wawasan Kebangsaan',
                    'hari_lagi' => 22,
                ],
                'paket' => [
                    ['slug' => 'bumn-gratis-1', 'judul' => 'Tryout RBB Gratis 1', 'tipe' => 'gratis', 'ringkasan' => 'Level 1 — Dasar · Pemetaan Awal · 15 menit', 'komposisi' => ['Level' => 'Dasar', 'TKD' => '3 soal', 'AKHLAK' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'bumn-gratis-2', 'judul' => 'Tryout RBB Gratis 2', 'tipe' => 'gratis', 'ringkasan' => 'Level 2 — Menengah · Standar Seleksi · 15 menit', 'komposisi' => ['Level' => 'Menengah', 'TKD' => '3 soal', 'AKHLAK' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'bumn-gratis-3', 'judul' => 'Tryout RBB Gratis 3', 'tipe' => 'gratis', 'ringkasan' => 'Level 3 — HOTS · Simulasi Skor Aman · 15 menit', 'komposisi' => ['Level' => 'HOTS', 'TKD' => '3 soal', 'AKHLAK' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'bumn-premium-1', 'judul' => 'Tryout RBB Premium 1', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['TKD' => 'Numerik', 'AKHLAK' => 'Jebakan'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                    ['slug' => 'bumn-premium-2', 'judul' => 'Tryout RBB Premium 2', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['TKD' => 'Analogi', 'AKHLAK' => 'Amanah'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                    ['slug' => 'bumn-premium-3', 'judul' => 'Tryout RBB Premium 3', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['TKD' => 'Data', 'AKHLAK' => 'Kolaboratif'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                ],
            ],
            [
                'slug' => 'pppk',
                'label' => 'PPPK',
                'nama_sub_brand' => 'Jebolin PPPK',
                'warna_primer' => '#4338CA',
                'warna_aksen' => '#D97706',
                'judul_hero' => 'Simulasi CAT PPPK lintas formasi',
                'metadata_hero' => 'Teknis, Manajerial, Sosiokultural, dan Wawancara sesuai kisi-kisi terbaru',
                'skala_skor_label' => 'Skor maks 670',
                'catatan_paket' => '3 paket gratis untuk uji kemampuan awal dan paket Rp5.000.',
                'urutan' => 3,
                'subtes' => [
                    ['kode' => 'MAN-SOS', 'nama' => 'Manajerial & Sosiokultural', 'metode' => MetodeSkoring::SkalaTkp, 'pg' => 117, 'maks' => 180],
                    ['kode' => 'TEKNIS', 'nama' => 'Kompetensi Teknis Jabatan', 'metode' => MetodeSkoring::BinerBkn, 'pg' => 0, 'maks' => 450],
                    ['kode' => 'WWC', 'nama' => 'Wawancara Integritas', 'metode' => MetodeSkoring::SkalaTkp, 'pg' => 24, 'maks' => 40],
                ],
                'jadwal' => [
                    'judul_tahap' => 'Seleksi Kompetensi PPPK',
                    'keterangan' => 'Fokus formasi Guru, Tenaga Kesehatan, dan Teknis',
                    'hari_lagi' => 30,
                ],
                'paket' => [
                    ['slug' => 'pppk-gratis-1', 'judul' => 'Tryout PPPK Gratis 1', 'tipe' => 'gratis', 'ringkasan' => '5 soal · 15 menit', 'komposisi' => ['Manajerial' => '2 soal', 'Teknis' => '3 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'pppk-gratis-2', 'judul' => 'Tryout PPPK Gratis 2', 'tipe' => 'gratis', 'ringkasan' => '5 soal · 15 menit', 'komposisi' => ['Manajerial' => '2 soal', 'Teknis' => '3 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'pppk-gratis-3', 'judul' => 'Tryout PPPK Gratis 3', 'tipe' => 'gratis', 'ringkasan' => '5 soal · 15 menit', 'komposisi' => ['Manajerial' => '2 soal', 'Teknis' => '3 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'pppk-premium-1', 'judul' => 'Tryout PPPK Premium 1', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['Teknis' => 'Kasus', 'Sosiokultural' => 'Skala'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                    ['slug' => 'pppk-premium-2', 'judul' => 'Tryout PPPK Premium 2', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['Manajerial' => 'Keputusan', 'Wawancara' => 'Integritas'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                    ['slug' => 'pppk-premium-3', 'judul' => 'Tryout PPPK Premium 3', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['Teknis' => 'Evaluasi', 'Sosiokultural' => 'Empati'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                ],
            ],
            [
                'slug' => 'kedinasan',
                'label' => 'Kedinasan',
                'nama_sub_brand' => 'Jebolin Kedinasan',
                'warna_primer' => '#991B1B',
                'warna_aksen' => '#D97706',
                'judul_hero' => 'Latihan SKD STAN, STIS & IPDN',
                'metadata_hero' => 'Persiapan target skor tinggi untuk persaingan kuota sekolah kedinasan',
                'skala_skor_label' => 'Skor maks 550 · PG 301',
                'catatan_paket' => '3 paket gratis (1× ikut) dan paket simulasi Rp5.000.',
                'urutan' => 4,
                'subtes' => [
                    ['kode' => 'TWK', 'nama' => 'Tes Wawasan Kebangsaan', 'metode' => MetodeSkoring::BinerBkn, 'pg' => 65, 'maks' => 150],
                    ['kode' => 'TIU', 'nama' => 'Tes Inteligensi Umum', 'metode' => MetodeSkoring::BinerBkn, 'pg' => 80, 'maks' => 175],
                    ['kode' => 'TKP', 'nama' => 'Tes Karakteristik Pribadi', 'metode' => MetodeSkoring::SkalaTkp, 'pg' => 156, 'maks' => 225],
                ],
                'jadwal' => [
                    'judul_tahap' => 'SKD Sekolah Kedinasan',
                    'keterangan' => 'Simulasi persaingan per instansi & domisili',
                    'hari_lagi' => 45,
                ],
                'paket' => [
                    ['slug' => 'kedinasan-gratis-1', 'judul' => 'Tryout Kedinasan Gratis 1', 'tipe' => 'gratis', 'ringkasan' => '5 soal · 15 menit', 'komposisi' => ['TWK' => '1 soal', 'TIU' => '2 soal', 'TKP' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'kedinasan-gratis-2', 'judul' => 'Tryout Kedinasan Gratis 2', 'tipe' => 'gratis', 'ringkasan' => '5 soal · 15 menit', 'komposisi' => ['TWK' => '1 soal', 'TIU' => '2 soal', 'TKP' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'kedinasan-gratis-3', 'judul' => 'Tryout Kedinasan Gratis 3', 'tipe' => 'gratis', 'ringkasan' => '5 soal · 15 menit', 'komposisi' => ['TWK' => '1 soal', 'TIU' => '2 soal', 'TKP' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'kedinasan-premium-1', 'judul' => 'Tryout Kedinasan Premium 1', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['Target' => 'STAN / STIS / IPDN'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                    ['slug' => 'kedinasan-premium-2', 'judul' => 'Tryout Kedinasan Premium 2', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['TIU' => 'Numerik Cepat', 'TWK' => 'Pilar Negara'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                    ['slug' => 'kedinasan-premium-3', 'judul' => 'Tryout Kedinasan Premium 3', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['TKP' => 'Pelayanan', 'TIU' => 'Matriks'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                ],
            ],
            [
                'slug' => 'utbk',
                'label' => 'UTBK / PTN',
                'nama_sub_brand' => 'Jebolin PTN',
                'warna_primer' => '#6D28D9',
                'warna_aksen' => '#0284C7',
                'judul_hero' => 'Tryout UTBK-SNBT dengan skor IRT',
                'metadata_hero' => 'Persiapan skolastik & literasi untuk menembus prodi PTN impian',
                'skala_skor_label' => 'Skala IRT 0–1000',
                'catatan_paket' => '3 paket gratis (1× ikut) dan paket pendalaman Rp5.000.',
                'urutan' => 5,
                'subtes' => [
                    ['kode' => 'TPS', 'nama' => 'Tes Potensi Skolastik', 'metode' => MetodeSkoring::BinerBkn, 'pg' => 600, 'maks' => 1000],
                    ['kode' => 'LIT', 'nama' => 'Literasi Bahasa ID & EN', 'metode' => MetodeSkoring::BinerBkn, 'pg' => 600, 'maks' => 1000],
                    ['kode' => 'PM', 'nama' => 'Penalaran Matematika', 'metode' => MetodeSkoring::BinerBkn, 'pg' => 600, 'maks' => 1000],
                ],
                'jadwal' => [
                    'judul_tahap' => 'UTBK-SNBT Gelombang 1',
                    'keterangan' => 'Penilaian adaptif berbasis bobot kesulitan soal',
                    'hari_lagi' => 38,
                ],
                'paket' => [
                    ['slug' => 'utbk-gratis-1', 'judul' => 'Tryout SNBT Gratis 1', 'tipe' => 'gratis', 'ringkasan' => '5 soal · 15 menit', 'komposisi' => ['TPS' => '3 soal', 'Literasi' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'utbk-gratis-2', 'judul' => 'Tryout SNBT Gratis 2', 'tipe' => 'gratis', 'ringkasan' => '5 soal · 15 menit', 'komposisi' => ['TPS' => '3 soal', 'Literasi' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'utbk-gratis-3', 'judul' => 'Tryout SNBT Gratis 3', 'tipe' => 'gratis', 'ringkasan' => '5 soal · 15 menit', 'komposisi' => ['TPS' => '3 soal', 'Literasi' => '2 soal'], 'durasi' => 15, 'gratis' => true, 'harga' => 0],
                    ['slug' => 'utbk-premium-1', 'judul' => 'Tryout SNBT Premium 1', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['Fokus' => 'Penalaran & Literasi'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                    ['slug' => 'utbk-premium-2', 'judul' => 'Tryout SNBT Premium 2', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['TPS' => 'Kuantitatif', 'PM' => 'Pemodelan'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                    ['slug' => 'utbk-premium-3', 'judul' => 'Tryout SNBT Premium 3', 'tipe' => 'reguler', 'ringkasan' => '5 soal HOTS · 15 menit', 'komposisi' => ['Literasi' => 'ID & EN', 'TPS' => 'Logika'], 'durasi' => 15, 'gratis' => false, 'harga' => 5000],
                ],
            ],
        ];

        $mapJalur = [];
        $mapSubtes = [];
        $mapPaket = [];

        foreach ($daftarJalur as $data) {
            $jalur = JalurUjian::updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'label' => $data['label'],
                    'nama_sub_brand' => $data['nama_sub_brand'],
                    'warna_primer' => $data['warna_primer'],
                    'warna_aksen' => $data['warna_aksen'],
                    'judul_hero' => $data['judul_hero'],
                    'metadata_hero' => $data['metadata_hero'],
                    'skala_skor_label' => $data['skala_skor_label'],
                    'catatan_paket' => $data['catatan_paket'],
                    'is_aktif' => true,
                    'urutan' => $data['urutan'],
                ]
            );
            $mapJalur[$data['slug']] = $jalur;

            foreach ($data['subtes'] as $idx => $s) {
                $subtes = SubtesUjian::updateOrCreate(
                    ['jalur_ujian_id' => $jalur->id, 'kode' => $s['kode']],
                    [
                        'nama' => $s['nama'],
                        'metode_skoring' => $s['metode'],
                        'ambang_batas' => $s['pg'],
                        'skor_maksimal' => $s['maks'],
                        'urutan' => $idx + 1,
                    ]
                );
                $mapSubtes[$data['slug'].':'.$s['kode']] = $subtes;
            }

            JadwalSeleksi::updateOrCreate(
                ['jalur_ujian_id' => $jalur->id, 'judul_tahap' => $data['jadwal']['judul_tahap']],
                [
                    'keterangan' => $data['jadwal']['keterangan'],
                    'mulai_pada' => now()->addDays($data['jadwal']['hari_lagi'])->startOfDay(),
                    'is_aktif' => true,
                ]
            );

            foreach ($data['paket'] as $p) {
                $isAkbar = (bool) ($p['is_tryout_akbar'] ?? false);
                $paket = PaketTryout::updateOrCreate(
                    ['slug' => $p['slug']],
                    [
                        'jalur_ujian_id' => $jalur->id,
                        'judul' => $p['judul'],
                        'tipe' => $p['tipe'],
                        'kategori_produk' => (string) ($p['kategori_produk'] ?? 'tryout'),
                        'is_tryout_akbar' => $isAkbar,
                        'event_mulai_pada' => $isAkbar ? now()->subHours(2) : null,
                        'event_selesai_pada' => $isAkbar ? now()->addDays(3) : null,
                        'ringkasan' => $p['ringkasan'],
                        'komposisi_json' => $p['komposisi'],
                        'durasi_menit' => $p['durasi'],
                        'jumlah_soal' => 5,
                        'biaya_kredit' => 0,
                        'is_gratis' => $p['gratis'],
                        'batas_gratis_per_user' => 1,
                        'harga_rupiah' => $p['harga'],
                        'status' => 'aktif',
                    ]
                );
                $mapPaket[$p['slug']] = $paket;
            }
        }

        // Hubungkan soal ke paket
        $soalSkdIds = $this->seedSoalSkd($mapSubtes);
        foreach ($mapPaket as $slug => $paket) {
            if (str_starts_with($slug, 'bumn-')) {
                continue;
            }
            $syncData = [];
            foreach ($soalSkdIds as $urutan => $soalId) {
                $syncData[$soalId] = ['nomor_urut' => $urutan + 1];
            }
            $paket->daftarSoal()->sync($syncData);
        }

        $soalBumnIds = $this->seedSoalBumn($mapSubtes);
        foreach ($mapPaket as $slug => $paket) {
            if (! str_starts_with($slug, 'bumn-')) {
                continue;
            }
            $syncData = [];
            foreach ($soalBumnIds as $urutan => $soalId) {
                $syncData[$soalId] = ['nomor_urut' => $urutan + 1];
            }
            $paket->daftarSoal()->sync($syncData);
        }

        // 1 akun Admin IT utama pemilik (pantau semua, log aktivitas, pembayaran, akun)
        $adminItUtama = User::updateOrCreate(
            ['email' => 'admin.it@jebolin.com'],
            [
                'name' => 'Admin IT Jebolin',
                'password' => Hash::make('password123'),
                'role_slug' => RoleSlug::AdminIt,
                'kode_referral' => 'ADMINIT1',
                'jalur_fokus_id' => $mapJalur['cpns']->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $this->pastikanDompet($adminItUtama, 0, 0, 'Akun Admin IT utama');

        // 2 akun Admin untuk teman pengelola soal, paket, harga, dan konten dashboard (tanpa akses log & pembayaran)
        $adminTeman1 = User::updateOrCreate(
            ['email' => 'admin1@jebolin.com'],
            [
                'name' => 'Admin Konten 1',
                'password' => Hash::make('password123'),
                'role_slug' => RoleSlug::Admin,
                'kode_referral' => 'ADMKN001',
                'jalur_fokus_id' => $mapJalur['cpns']->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $this->pastikanDompet($adminTeman1, 0, 0, 'Akun Admin pengelola konten 1');

        $adminTeman2 = User::updateOrCreate(
            ['email' => 'admin2@jebolin.com'],
            [
                'name' => 'Admin Konten 2',
                'password' => Hash::make('password123'),
                'role_slug' => RoleSlug::Admin,
                'kode_referral' => 'ADMKN002',
                'jalur_fokus_id' => $mapJalur['cpns']->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ]
        );
        $this->pastikanDompet($adminTeman2, 0, 0, 'Akun Admin pengelola konten 2');

        PengumumanDashboard::updateOrCreate(
            ['judul' => 'Komposisi Resmi Simulasi SKD CPNS 2026 (110 Soal · 100 Menit)'],
            [
                'jalur_slug' => 'cpns',
                'isi' => 'Standar BKN terbaru terdiri dari 30 soal TWK (PG 65), 35 soal TIU (PG 80), dan 45 soal TKP (PG 166). Total skor maksimal 550.',
                'tipe' => 'info',
                'tautan_label' => 'Lihat Paket Tryout',
                'tautan_url' => '/paket-tryout',
                'is_aktif' => true,
                'urutan' => 1,
                'dibuat_oleh' => $adminItUtama->id,
            ]
        );

        // Seed perbandingan materi resmi 2024 vs 2026
        $this->seedPerbandinganMateri($mapJalur);
    }

    /**
     * @param  array<string, JalurUjian>  $mapJalur
     */
    private function seedPerbandinganMateri(array $mapJalur): void
    {
        $baris = [
            // CPNS TIU (KepmenPANRB 321/2024 vs 674/2026)
            ['cpns', 'TIU', 'Numerik — Aritmatika Berhitung', 2024, 'Operasi hitung dasar, pecahan, persentase, dan aljabar ringan', 2026, 'Operasi hitung cepat & estimasi numerik praktis', 'tetap', 'Wajib latih kecepatan di bawah 30 detik per soal.', 1],
            ['cpns', 'TIU', 'Numerik — Deret Angka', 2024, 'Pola aritmatika, geometri, dan deret loncat', 2026, 'Pola bertingkat ganda & kombinasi dua deret', 'tetap', 'Fokus kenali lonjakan selisih tingkat dua.', 2],
            ['cpns', 'TIU', 'Numerik — Perbandingan Kuantitatif', 2024, 'Hubungan 2 data (P dan Q)', 2026, 'Hubungan 2–3 data + soal kecukupan pernyataan', 'diperluas', 'Tingkat kesulitan naik; cek apakah data cukup sebelum menghitung.', 3],
            ['cpns', 'TIU', 'Numerik — Soal Cerita', 2024, 'Kecepatan, jarak, waktu, perbandingan, dan untung-rugi', 2026, 'Soal cerita kontekstual efisiensi kerja & anggaran', 'tetap', 'Ubah kalimat langsung menjadi tabel rasio sederhana.', 4],
            ['cpns', 'TIU', 'Verbal — Silogisme & Analitis', 2024, 'Penarikan simpulan premis & urutan duduk/jadwal', 2026, 'Silogisme logika ketat & analitis multi-syarat', 'tetap', 'Gunakan coret opsi untuk mengeliminasi simpulan yang melampaui premis.', 5],
            ['cpns', 'TIU', 'Verbal — Analogi Kata', 2024, 'Padanan hubungan dua pasangan kata', 2026, 'Dihapus dari kisi-kisi resmi 2026', 'dihapus', 'Jangan habiskan waktu di drill hafalan padanan kata lama.', 6],
            ['cpns', 'TIU', 'Verbal — Penalaran Induktif', 2024, 'Belum tercantum secara eksplisit', 2026, 'Menarik simpulan umum dari pola fakta/kasus', 'baru', 'Sub-materi pembeda utama pada SKD 2026.', 7],
            ['cpns', 'TIU', 'Figural — Serial & Analogi Gambar', 2024, 'Rotasi, pencerminan, dan perubahan elemen gambar', 2026, 'Serial & analogi pola visual lebih rapat', 'tetap', 'Latih pergerakan sudut 45°/90° dan jumlah elemen.', 8],
            ['cpns', 'TIU', 'Figural — Ketidaksamaan Gambar', 2024, 'Memilih 1 gambar paling berbeda', 2026, 'Dihapus dari kisi-kisi resmi 2026', 'dihapus', 'Alihkan porsi latihan figural ke Penalaran Matriks.', 9],
            ['cpns', 'TIU', 'Figural — Penalaran Matriks', 2024, 'Belum masuk format reguler 2024', 2026, 'Melengkapi sel kosong matriks 3×3 berbasis aturan baris/kolom', 'baru', 'Periksa pola horizontal, vertikal, lalu operasi gabung/hapus.', 10],

            // CPNS TWK
            ['cpns', 'TWK', 'Nasionalisme & Integritas', 2024, 'Konsep dasar nilai kebangsaan dan anti-korupsi', 2026, 'Studi kasus etika birokrasi & dilema gratifikasi nyata', 'diperluas', 'Kurangi hafalan tanggal; perbanyak latihan bedah kasus.', 11],
            ['cpns', 'TWK', 'Empat Konsensus Kebangsaan', 2024, 'Pancasila, UUD 1945, NKRI, Bhinneka Tunggal Ika', 2026, 'Ditegaskan sebagai Empat Konsensus Kebangsaan & pasal krusial', 'tetap', 'Kuasai kewenangan lembaga negara pasca-amandemen.', 12],
            ['cpns', 'TWK', 'Bahasa Negara', 2024, 'Kalimat efektif, ide pokok, dan ejaan', 2026, 'Kaidah bahasa baku & penalaran isi paragraf', 'tetap', 'Baca kalimat terakhir dulu untuk pertanyaan simpulan paragraf.', 13],

            // CPNS TKP
            ['cpns', 'TKP', 'Pelayanan Publik & Profesionalisme', 2024, 'Orientasi kepuasan masyarakat & tanggung jawab kerja', 2026, 'Situasi tekanan deadline & layanan digital terpadu', 'tetap', 'Pilih jawaban paling solutif yang tetap mematuhi prosedur.', 14],
            ['cpns', 'TKP', 'Adaptasi Teknologi Informasi (TIK)', 2024, 'Penggunaan dasar perangkat digital di kantor', 2026, 'Transformasi digital, keamanan data & etika media sosial ASN', 'diperluas', 'Selalu utamakan keamanan informasi dan kemauan belajar sistem baru.', 15],
            ['cpns', 'TKP', 'Jejaring, Sosial Budaya & Anti-Radikalisme', 2024, 'Kolaborasi lintas unit & moderasi beragama', 2026, 'Tetap dengan penekanan kasus keberagaman ruang kerja', 'tetap', 'Hindari opsi pasif atau menyalahkan pihak lain.', 16],

            // BUMN
            ['bumn', 'TKD', 'Numerik & Logika Analitik', 2024, 'Deret, perbandingan, aritmatika sosial, dan silogisme', 2026, 'Data interpretasi & hitung cepat dengan timer per sesi', 'diperluas', 'Gunakan batas 30 detik per nomor agar tidak habis waktu.', 1],
            ['bumn', 'TKD', 'Verbal & Analogi Bisnis', 2024, 'Padanan kata umum dan pemahaman paragraf singkat', 2026, 'Penalaran konteks kerja & akurasi bacaan cepat', 'tetap', 'Biasakan menyorot kata kunci saat membaca paragraf.', 2],
            ['bumn', 'AKHLAK', 'Core Values Amanah & Kompeten', 2024, 'Integritas anti-gratifikasi & pengembangan diri', 2026, 'Dilema kepatuhan vendor & tanggung jawab target tim', 'tetap', 'Pilih tindakan paling tegas pada aturan anti-gratifikasi.', 3],
            ['bumn', 'AKHLAK', 'Adaptif & Kolaboratif', 2024, 'Respons perubahan teknologi di unit kerja', 2026, 'Kasus kolaborasi lintas generasi dan inovasi layanan', 'diperluas', 'Utamakan solusi uji coba bertahap & pendampingan tim.', 4],
        ];

        foreach ($baris as [$slug, $subtes, $modul, $thLama, $matLama, $thBaru, $matBaru, $status, $catatan, $urutan]) {
            PerbandinganMateri::updateOrCreate(
                ['jalur_ujian_id' => $mapJalur[$slug]->id, 'subtes_kode' => $subtes, 'nama_modul' => $modul],
                [
                    'tahun_lama' => $thLama,
                    'materi_lama' => $matLama,
                    'tahun_baru' => $thBaru,
                    'materi_baru' => $matBaru,
                    'status_perubahan' => $status,
                    'catatan_analis' => $catatan,
                    'urutan' => $urutan,
                ]
            );
        }
    }

    /**
     * @param  array<string, SubtesUjian>  $mapSubtes
     * @return list<int>
     */
    private function seedSoalSkd(array $mapSubtes): array
    {
        $topikKonstitusi = TopikMateri::firstOrCreate(
            ['subtes_ujian_id' => $mapSubtes['cpns:TWK']->id, 'slug' => 'pilar-negara-konstitusi'],
            ['nama' => 'Pilar Negara & Konstitusi']
        );
        $topikSilogisme = TopikMateri::firstOrCreate(
            ['subtes_ujian_id' => $mapSubtes['cpns:TIU']->id, 'slug' => 'silogisme'],
            ['nama' => 'Silogisme']
        );
        $topikDeret = TopikMateri::firstOrCreate(
            ['subtes_ujian_id' => $mapSubtes['cpns:TIU']->id, 'slug' => 'deret-angka'],
            ['nama' => 'Deret Angka']
        );
        $topikPelayanan = TopikMateri::firstOrCreate(
            ['subtes_ujian_id' => $mapSubtes['cpns:TKP']->id, 'slug' => 'pelayanan-publik'],
            ['nama' => 'Pelayanan Publik']
        );
        $topikProfesional = TopikMateri::firstOrCreate(
            ['subtes_ujian_id' => $mapSubtes['cpns:TKP']->id, 'slug' => 'profesionalisme'],
            ['nama' => 'Profesionalisme']
        );

        $daftar = [
            [
                'kode' => 'SKD-TWK-001',
                'topik_id' => $topikKonstitusi->id,
                'metode' => MetodeSkoring::BinerBkn,
                'pertanyaan' => 'Dalam sistem ketatanegaraan Indonesia pasca-amandemen UUD 1945, kewenangan untuk memutus sengketa hasil pemilihan umum berada pada lembaga ...',
                'sorot' => 'Dalam sistem ketatanegaraan Indonesia pasca-amandemen UUD 1945, kewenangan untuk <mark class="sorotan">memutus sengketa hasil pemilihan umum</mark> berada pada lembaga ...',
                'pembahasan' => 'Berdasarkan Pasal 24C ayat (1) UUD 1945, Mahkamah Konstitusi berwenang memutus perselisihan tentang hasil pemilihan umum pada tingkat pertama dan terakhir.',
                'stat' => ['sampel' => 1420, 'benar' => 71.2, 'lewati' => 8.4, 'rata' => 36, 'topper' => 28],
                'opsi' => [
                    ['A', 'Mahkamah Agung', false, 0, 'MA mengadili kasasi & uji materi peraturan di bawah UU, bukan sengketa hasil pemilu.'],
                    ['B', 'Komisi Yudisial', false, 0, 'KY menjaga martabat dan mengusulkan pengangkatan hakim agung.'],
                    ['C', 'Mahkamah Konstitusi', true, 5, 'Tepat! Pasal 24C ayat (1) UUD 1945 memberikan kewenangan final kepada MK untuk memutus perselisihan hasil pemilu.'],
                    ['D', 'Dewan Perwakilan Rakyat', false, 0, 'DPR adalah lembaga legislatif, tidak berwenang memutus sengketa hukum pemilu.'],
                    ['E', 'Badan Pengawas Pemilu', false, 0, 'Bawaslu mengawasi proses & sengketa administrasi pemilu, bukan memutus hasil akhir sengketa PHPU.'],
                ],
            ],
            [
                'kode' => 'SKD-TIU-001',
                'topik_id' => $topikSilogisme->id,
                'metode' => MetodeSkoring::BinerBkn,
                'pertanyaan' => 'Semua pegawai yang lulus seleksi administrasi mengikuti ujian CAT. Sebagian peserta ujian CAT datang dari luar provinsi. Simpulan yang tepat adalah ...',
                'sorot' => '<mark class="sorotan">Semua</mark> pegawai yang lulus seleksi administrasi mengikuti ujian CAT. <mark class="sorotan">Sebagian</mark> peserta ujian CAT datang dari luar provinsi. Simpulan yang tepat adalah ...',
                'pembahasan' => 'Premis kedua tidak menghubungkan langsung status lulus administrasi dengan asal daerah, sehingga simpulan paling pasti adalah sebagian peserta ujian CAT mungkin berasal dari dalam provinsi.',
                'stat' => ['sampel' => 1390, 'benar' => 54.0, 'lewati' => 19.2, 'rata' => 52, 'topper' => 34],
                'opsi' => [
                    ['A', 'Semua peserta ujian CAT lulus seleksi administrasi', false, 0],
                    ['B', 'Semua pegawai dari luar provinsi lulus seleksi administrasi', false, 0],
                    ['C', 'Tidak ada peserta dari luar provinsi yang mengikuti ujian CAT', false, 0],
                    ['D', 'Sebagian peserta ujian CAT mungkin berasal dari dalam provinsi', true, 5],
                    ['E', 'Hanya pegawai dari luar provinsi yang mengikuti ujian CAT', false, 0],
                ],
            ],
            [
                'kode' => 'SKD-TIU-002',
                'topik_id' => $topikDeret->id,
                'metode' => MetodeSkoring::BinerBkn,
                'pertanyaan' => 'Tentukan bilangan berikutnya pada deret berikut: 4, 7, 13, 25, 49, ...',
                'sorot' => 'Tentukan bilangan berikutnya pada deret berikut: <mark class="sorotan">4, 7, 13, 25, 49, ...</mark>',
                'pembahasan' => 'Pola selisih berlipat dua: +3, +6, +12, +24, sehingga suku berikutnya 49 + 48 = 97 (atau pola ×2 − 1).',
                'stat' => ['sampel' => 1350, 'benar' => 48.5, 'lewati' => 31.0, 'rata' => 48, 'topper' => 25],
                'opsi' => [
                    ['A', '89', false, 0, 'Keliru menghitung selisih akhir; pola selisih selalu ×2 (+3, +6, +12, +24, +48).'],
                    ['B', '97', true, 5, 'Tepat! 49 + 48 = 97 (rumus cepat: suku × 2 − 1 → 49 × 2 − 1 = 97).'],
                    ['C', '95', false, 0, 'Meleset 2 angka karena menganggap selisih terakhir +46 bukan +48.'],
                    ['D', '101', false, 0, 'Terlalu besar; bukan hasil dari pola +48.'],
                    ['E', '85', false, 0, 'Terlalu kecil; keliru menjumlahkan 49 + 36.'],
                ],
            ],
            [
                'kode' => 'SKD-TKP-001',
                'topik_id' => $topikPelayanan->id,
                'metode' => MetodeSkoring::SkalaTkp,
                'pertanyaan' => 'Lima menit sebelum jam tutup loket, seorang warga lanjut usia datang membawa berkas permohonan yang belum lengkap sementara ia menempuh perjalanan jauh. Sikap Anda adalah ...',
                'sorot' => 'Lima menit sebelum jam tutup loket, seorang <mark class="sorotan">warga lanjut usia</mark> datang membawa <mark class="sorotan">berkas belum lengkap</mark> setelah perjalanan jauh. Sikap Anda adalah ...',
                'pembahasan' => 'Opsi B memperoleh poin 5 karena menggabungkan empati pelayanan publik, ketelitian prosedur (mencatat kekurangan), dan solusi jadwal prioritas tanpa melanggar aturan.',
                'stat' => ['sampel' => 1410, 'benar' => 66.0, 'lewati' => 4.8, 'rata' => 44, 'topper' => 38],
                'opsi' => [
                    ['A', 'Menolak dengan sopan dan meminta datang kembali besok pagi', false, 2, 'Poin 2: sopan tetapi kurang solutif dan tidak mempertimbangkan jarak tempuh lansia.'],
                    ['B', 'Membantu memeriksa seluruh berkas yang kurang, mencatat daftar perbaikannya, dan memberi solusi jadwal prioritas berikutnya', true, 5, 'Poin 5: empati tinggi, tetap disiplin prosedur, dan memberikan kepastian layanan.'],
                    ['C', 'Menerima berkas sementara tanpa catatan agar warga tidak kecewa', false, 4, 'Poin 4: menunjukkan empati tetapi berisiko administrasi tanpa catatan kekurangan.'],
                    ['D', 'Meminta petugas keamanan mengarahkan warga ke papan pengumuman', false, 1, 'Poin 1: pasif dan melempar tanggung jawab pelayanan publik.'],
                    ['E', 'Menyarankan warga mencari bantuan di kantor lain yang masih buka', false, 3, 'Poin 3: ada upaya membantu tetapi tidak menyelesaikan di unit Anda sendiri.'],
                ],
            ],
            [
                'kode' => 'SKD-TKP-002',
                'topik_id' => $topikProfesional->id,
                'metode' => MetodeSkoring::SkalaTkp,
                'pertanyaan' => 'Atasan Anda meminta laporan evaluasi diselesaikan hari ini, padahal data dari divisi lain baru masuk 60% dan Anda menemukan kejanggalan angka. Langkah Anda adalah ...',
                'sorot' => 'Atasan meminta laporan <mark class="sorotan">hari ini</mark>, data baru masuk 60%, dan ditemukan <mark class="sorotan">kejanggalan angka</mark>. Langkah Anda adalah ...',
                'pembahasan' => 'Opsi D memperoleh poin 5 karena menjaga akurasi data (integritas), koordinasi proaktif lintas divisi, serta komunikasi transparan mengenai estimasi penyelesaian.',
                'stat' => ['sampel' => 1395, 'benar' => 62.4, 'lewati' => 6.9, 'rata' => 41, 'topper' => 32],
                'opsi' => [
                    ['A', 'Tetap mengirim laporan lengkap menggunakan angka perkiraan pribadi', false, 3],
                    ['B', 'Menunda laporan tanpa memberi kabar kepada atasan', false, 1],
                    ['C', 'Menyalahkan divisi lain secara terbuka di grup kerja', false, 2],
                    ['D', 'Segera mengonfirmasi kejanggalan ke divisi terkait dan melaporkan progres transparan beserta estimasi waktu penyelesaian kepada atasan', true, 5],
                    ['E', 'Mengirimkan data 60% yang ada tanpa catatan verifikasi', false, 4],
                ],
            ],
        ];

        return $this->simpanDaftarSoal($daftar);
    }

    /**
     * @param  array<string, SubtesUjian>  $mapSubtes
     * @return list<int>
     */
    private function seedSoalBumn(array $mapSubtes): array
    {
        $topikNumerik = TopikMateri::firstOrCreate(
            ['subtes_ujian_id' => $mapSubtes['bumn:TKD']->id, 'slug' => 'numerik-analitik'],
            ['nama' => 'Numerik & Analitik']
        );
        $topikAkhlak = TopikMateri::firstOrCreate(
            ['subtes_ujian_id' => $mapSubtes['bumn:AKHLAK']->id, 'slug' => 'core-values-akhlak'],
            ['nama' => 'Core Values AKHLAK']
        );

        $daftar = [
            [
                'kode' => 'BUMN-TKD-001',
                'topik_id' => $topikNumerik->id,
                'metode' => MetodeSkoring::BinerBkn,
                'pertanyaan' => 'Sebuah proyek selesai dalam 12 hari oleh 8 teknisi. Jika target dipercepat menjadi 8 hari, berapa jumlah teknisi total yang dibutuhkan?',
                'sorot' => 'Sebuah proyek selesai dalam <mark class="sorotan">12 hari oleh 8 teknisi</mark>. Jika target menjadi <mark class="sorotan">8 hari</mark>, berapa total teknisi?',
                'pembahasan' => 'Perbandingan berbalik nilai: 12 × 8 = 96 orang-hari. Untuk 8 hari dibutuhkan 96 ÷ 8 = 12 teknisi.',
                'stat' => ['sampel' => 980, 'benar' => 68.5, 'lewati' => 11.2, 'rata' => 39, 'topper' => 24],
                'opsi' => [
                    ['A', '10 teknisi', false, 0],
                    ['B', '12 teknisi', true, 5],
                    ['C', '14 teknisi', false, 0],
                    ['D', '16 teknisi', false, 0],
                    ['E', '18 teknisi', false, 0],
                ],
            ],
            [
                'kode' => 'BUMN-TKD-002',
                'topik_id' => $topikNumerik->id,
                'metode' => MetodeSkoring::BinerBkn,
                'pertanyaan' => 'Harga paket layanan naik 20% lalu diberi diskon 20%. Dibanding harga awal, perubahan bersihnya adalah ...',
                'sorot' => 'Harga <mark class="sorotan">naik 20%</mark> lalu diberi <mark class="sorotan">diskon 20%</mark>. Perubahan bersihnya adalah ...',
                'pembahasan' => '1,2 × 0,8 = 0,96, sehingga harga akhir turun 4% dari harga awal.',
                'stat' => ['sampel' => 950, 'benar' => 59.0, 'lewati' => 14.5, 'rata' => 34, 'topper' => 19],
                'opsi' => [
                    ['A', 'Tetap 0%', false, 0],
                    ['B', 'Naik 4%', false, 0],
                    ['C', 'Turun 4%', true, 5],
                    ['D', 'Turun 2%', false, 0],
                    ['E', 'Naik 2%', false, 0],
                ],
            ],
            [
                'kode' => 'BUMN-TKD-003',
                'topik_id' => $topikNumerik->id,
                'metode' => MetodeSkoring::BinerBkn,
                'pertanyaan' => 'Analogi kata — AUDIT : LAPORAN KEUANGAN = KALIBRASI : ...',
                'sorot' => 'Analogi kata — <mark class="sorotan">AUDIT : LAPORAN KEUANGAN</mark> = <mark class="sorotan">KALIBRASI : ...</mark>',
                'pembahasan' => 'Audit dilakukan untuk memastikan keakuratan laporan keuangan; kalibrasi dilakukan untuk memastikan keakuratan alat ukur.',
                'stat' => ['sampel' => 1020, 'benar' => 76.4, 'lewati' => 5.2, 'rata' => 22, 'topper' => 14],
                'opsi' => [
                    ['A', 'Alat ukur', true, 5],
                    ['B', 'Karyawan baru', false, 0],
                    ['C', 'Dokumen kontrak', false, 0],
                    ['D', 'Anggaran tahunan', false, 0],
                    ['E', 'Gedung kantor', false, 0],
                ],
            ],
            [
                'kode' => 'BUMN-AKH-001',
                'topik_id' => $topikAkhlak->id,
                'metode' => MetodeSkoring::SkalaTkp,
                'pertanyaan' => 'Rekan satu tim mengusulkan pembaruan sistem pelaporan agar lebih cepat, namun sebagian anggota senior ragu karena belum terbiasa. Tindakan Anda adalah ...',
                'sorot' => 'Rekan mengusulkan <mark class="sorotan">pembaruan sistem</mark>, tetapi sebagian anggota senior <mark class="sorotan">belum terbiasa</mark>. Tindakan Anda ...',
                'pembahasan' => 'Menguji coba bertahap sambil mendampingi rekan senior mencerminkan nilai Adaptif dan Kolaboratif dalam Core Values AKHLAK.',
                'stat' => ['sampel' => 970, 'benar' => 64.1, 'lewati' => 6.0, 'rata' => 35, 'topper' => 26],
                'opsi' => [
                    ['A', 'Memaksa semua langsung pindah besok pagi', false, 2],
                    ['B', 'Membatalkan usulan agar suasana tim tenang', false, 1],
                    ['C', 'Mengusulkan uji coba terbatas disertai sesi pendampingan bersama rekan senior', true, 5],
                    ['D', 'Menggunakan sistem baru sendirian tanpa memberi tahu tim', false, 3],
                    ['E', 'Menunggu instruksi pusat tanpa evaluasi', false, 4],
                ],
            ],
            [
                'kode' => 'BUMN-AKH-002',
                'topik_id' => $topikAkhlak->id,
                'metode' => MetodeSkoring::SkalaTkp,
                'pertanyaan' => 'Vendor menawarkan bingkisan bernilai tinggi setelah proyek dinyatakan selesai. Sikap yang sesuai nilai Amanah adalah ...',
                'sorot' => 'Vendor menawarkan <mark class="sorotan">bingkisan bernilai tinggi</mark> setelah proyek selesai. Sikap sesuai nilai <mark class="sorotan">Amanah</mark> ...',
                'pembahasan' => 'Menolak secara santun dan melaporkan sesuai kebijakan anti-gratifikasi perusahaan adalah wujud integritas dan kepatuhan Amanah.',
                'stat' => ['sampel' => 995, 'benar' => 81.3, 'lewati' => 3.5, 'rata' => 28, 'topper' => 18],
                'opsi' => [
                    ['A', 'Menerima diam-diam karena proyek sudah tuntas', false, 1],
                    ['B', 'Menerima lalu dibagikan ke tim tanpa laporan', false, 2],
                    ['C', 'Meminta vendor menukar menjadi voucher', false, 1],
                    ['D', 'Menolak dengan sopan serta melaporkan penawaran tersebut sesuai prosedur kepatuhan perusahaan', true, 5],
                    ['E', 'Membiarkan bingkisan di meja resepsionis', false, 3],
                ],
            ],
        ];

        return $this->simpanDaftarSoal($daftar);
    }

    /**
     * @param  list<array<string, mixed>>  $daftar
     * @return list<int>
     */
    private function simpanDaftarSoal(array $daftar): array
    {
        $ids = [];
        foreach ($daftar as $item) {
            $soal = Soal::updateOrCreate(
                ['kode_internal' => $item['kode']],
                [
                    'topik_materi_id' => $item['topik_id'],
                    'pertanyaan_html' => $item['pertanyaan'],
                    'pertanyaan_sorot_html' => $item['sorot'],
                    'pembahasan_html' => $item['pembahasan'],
                    'metode_skoring' => $item['metode'],
                    'bobot_benar' => 5.00,
                    'bobot_salah' => 0.00,
                    'is_aktif' => true,
                ]
            );

            foreach ($item['opsi'] as $opsiItem) {
                $label = $opsiItem[0];
                $teks = $opsiItem[1];
                $isBenar = $opsiItem[2];
                $poin = $opsiItem[3];
                $penjelasan = $opsiItem[4] ?? null;

                OpsiJawaban::updateOrCreate(
                    ['soal_id' => $soal->id, 'label' => $label],
                    [
                        'isi_html' => $teks,
                        'is_benar' => $isBenar,
                        'poin_opsi' => $poin,
                        'penjelasan_opsi' => $penjelasan,
                    ]
                );
            }

            StatistikSoalGlobal::firstOrCreate(
                ['soal_id' => $soal->id],
                [
                    'total_sampel' => 0,
                    'persen_benar' => 0,
                    'persen_lewati' => 0,
                    'rata_waktu_detik' => 0,
                    'rata_waktu_topper_detik' => 0,
                    'diperbarui_pada' => now(),
                ]
            );

            $ids[] = $soal->id;
        }

        return $ids;
    }

    private function pastikanDompet(User $user, int $saldoKredit, int $saldoRupiah, string $keterangan): void
    {
        $dompet = DompetKredit::firstOrCreate(
            ['user_id' => $user->id],
            ['saldo_kredit' => $saldoKredit, 'saldo_rupiah' => $saldoRupiah, 'diperbarui_pada' => now()]
        );

        if ($dompet->wasRecentlyCreated) {
            MutasiKredit::create([
                'dompet_kredit_id' => $dompet->id,
                'jenis' => JenisMutasiKredit::BonusDaftar,
                'nominal_kredit' => $saldoRupiah,
                'saldo_sebelum' => 0,
                'saldo_sesudah' => $saldoRupiah,
                'referensi_tipe' => 'seed',
                'referensi_id' => $user->id,
                'keterangan' => $keterangan,
                'dibuat_pada' => now(),
            ]);
        }

        if (! $user->kode_referral) {
            $user->update(['kode_referral' => strtoupper(Str::random(8))]);
        }
    }
}
