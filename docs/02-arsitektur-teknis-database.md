# Arsitektur Teknis & Skema Database — Jebolin

Blueprint teknis siap implementasi untuk platform tryout multi-vertikal berbasis **Laravel 13**, dirancang agar ringan saat pengembangan MVP dan tahan lonjakan trafik Tryout Akbar serentak.

---

## 1. Stack Teknologi & Infrastruktur

| Lapisan | Teknologi | Alasan Pemilihan |
| :--- | :--- | :--- |
| **Backend** | Laravel 13 (PHP 8.3–8.5), PSR-4 `App\`, Eloquent ORM | Struktur konfigurasi ringkas di `bootstrap/app.php` (tanpa `Kernel.php`), ekosistem matang untuk RBAC, Queue, dan Policy. |
| **Frontend** | Blade + Vite 8 + Tailwind CSS v4 (`@tailwindcss/vite`) + Alpine.js + Lucide Icons + SweetAlert2 | Cepat dimuat di jaringan seluler, SEO-friendly untuk halaman *Programmatic SEO*, tanpa beban SPA berat. |
| **Database Utama** | MySQL 8 | Integritas transaksi ACID untuk saldo kredit (`lockForUpdate()`) dan query agregat peringkat yang stabil. |
| **Cache, Queue & Buffer** | Redis | Cache papan peringkat ber-versi, antrean job asinkron, dan buffer *autosave* jawaban peserta selama ujian berlangsung. |
| **Dokumen & Laporan** | `barryvdh/laravel-dompdf` (PDF) & `maatwebsite/excel` (Excel) | Cetak rapor/sertifikat PDF dan impor/ekspor bank soal massal dengan *chunking*. |
| **Testing & Quality** | `phpunit/phpunit` 12 & `laravel/pint` | Pengujian otomatis logika skoring, anti-IDOR, dan transaksi kredit idempoten. |
| **Environment** | Docker / Laravel Sail (`compose.yaml`) | Layanan terpisah untuk `app`, `mysql`, `redis`, `queue`, dan `scheduler`. |

---

## 2. Struktur Folder Kanonik (Bilingual Domain-First)

```text
app/
├── Console/Commands/
│   ├── HitungUlangStatistikIrt.php       # Kalibrasi bobot IRT UTBK berkala
│   └── TutupSesiUjianKedaluwarsa.php     # Auto-submit sesi ujian melewati batas waktu server
├── Contracts/
│   └── PaymentGatewayInterface.php       # Adapter QRIS (simulasi | midtrans | xendit | tripay)
├── DTO/
│   ├── TransaksiQrisData.php
│   ├── HasilAnalisisTopperData.php
│   └── RingkasanSkorData.php
├── Enums/
│   ├── JalurUjianSlug.php                # cpns, bumn, pppk, kedinasan, utbk
│   ├── RoleSlug.php                      # peserta, tim_konten, admin_it
│   ├── StatusSesiUjian.php               # berjalan, selesai, kedaluwarsa, dibatalkan
│   ├── MetodeSkoring.php                 # biner_bkn, skala_tkp, bobot_irt
│   └── JenisMutasiKredit.php             # bonus_daftar, topup_qris, pakai_tryout, reward_streak, referral
├── Exports/ & Imports/
│   ├── BankSoalImport.php                # Impor massal soal + opsi + pembahasan
│   └── LaporanTransaksiExport.php
├── Http/
│   ├── Controllers/
│   │   ├── Publik/                       # BerandaHeroController, BankSoalMiniController, FormasiController, JadwalController
│   │   ├── Auth/                         # AuthController, GoogleOAuthController, ProfilController
│   │   ├── Peserta/                      # DasborController, UjianCatController, RaporController, DompetKreditController, RuangBelajarController
│   │   ├── Konten/                       # SoalController, PaketTryoutController, ArtikelSeoController
│   │   ├── AdminIT/                      # AkunController, TransaksiController, LogAktivitasController
│   │   └── Webhook/                      # QrisWebhookController
│   ├── Middleware/
│   │   ├── RoleMiddleware.php            # Alias 'role' di bootstrap/app.php
│   │   └── CatatAktivitasPenting.php
│   └── Requests/                         # FormRequest eksplisit (dilarang $request->all())
├── Jobs/
│   ├── HitungStatistikSoalGlobal.php     # Update rata_waktu_topper_detik & persen_lewati
│   ├── SegarkanPeringkatPaket.php        # Refresh cache peringkat setelah Tryout Akbar
│   └── KirimNotifikasiPembayaran.php
├── Models/                               # Singular PascalCase, menggunakan method casts()
├── Policies/
│   ├── SesiUjianPolicy.php               # Anti-IDOR sesi ujian & rapor
│   ├── TransaksiPembayaranPolicy.php
│   └── PaketTryoutPolicy.php
└── Services/
    ├── Ujian/
    │   ├── UjianCatService.php           # Mulai sesi, autosave Redis, submit & kunci jawaban server
    │   └── PenilaianSkorService.php      # Strategi skoring biner BKN, skala TKP, dan IRT
    ├── Analitik/
    │   ├── AnalitikTopperService.php     # Topper Time vs Your Time & Skip Analysis
    │   └── AutoDrillService.php          # Pembentukan paket 15 soal kelemahan otomatis
    ├── Kredit/
    │   └── DompetKreditService.php       # Mutasi append-only & webhook idempoten
    ├── Peringkat/
    │   └── PapanPeringkatService.php     # Cache ber-versi + sensor nama publik
    └── Seo/
        └── ProgrammaticSeoService.php    # Meta dinamis, JSON-LD, & sitemap otomatis

resources/views/
├── layouts/                              # shell publik & shell fokus ujian CAT
├── partials/                             # modal-qris, kartu-skor-teratas, kartu-rapor-share
├── publik/                               # beranda, formasi, kalkulator, bank-soal, jadwal
├── peserta/                              # dasbor, ujian-cat, rapor, buku-kesalahan, ruang-belajar
├── konten/                               # manajemen paket & bank soal
├── admin-it/                             # akun, transaksi, log aktivitas
└── cetak/                                # rapor-pdf.blade.php, sertifikat-tryout.blade.php
```

---

## 3. Diagram Relasi Entitas (ERD)

```mermaid
erDiagram
    USERS ||--o{ SESI_UJIAN : mengerjakan
    USERS ||--|| DOMPET_KREDIT : memiliki
    USERS ||--o{ TRANSAKSI_PEMBAYARAN : membayar
    USERS ||--o{ LANGGANAN_PASS : berlangganan
    USERS ||--o{ BUKU_KESALAHAN : menyimpan
    USERS ||--o{ SESI_FOKUS_HARIAN : mencatat
    USERS ||--o{ LOG_AKTIVITAS : memicu

    JALUR_UJIAN ||--o{ SUBTES_UJIAN : memuat
    JALUR_UJIAN ||--o{ PAKET_TRYOUT : mengelompokkan
    JALUR_UJIAN ||--o{ JADWAL_SELEKSI : menjadwalkan
    JALUR_UJIAN ||--o{ ARTIKEL_SEO : menerbitkan
    JALUR_UJIAN ||--o{ INSTANSI : menaungi

    SUBTES_UJIAN ||--o{ TOPIK_MATERI : merinci
    TOPIK_MATERI ||--o{ SOAL : mengategorikan

    PAKET_TRYOUT ||--o{ PAKET_SOAL : berisi
    SOAL ||--o{ PAKET_SOAL : digunakan_di
    SOAL ||--o{ OPSI_JAWABAN : memiliki
    SOAL ||--|| STATISTIK_SOAL_GLOBAL : diringkas_di

    PAKET_TRYOUT ||--o{ SESI_UJIAN : disimulasikan_pada
    SESI_UJIAN ||--o{ JAWABAN_PESERTA : merekam
    SOAL ||--o{ JAWABAN_PESERTA : dijawab_pada
    SOAL ||--o{ BUKU_KESALAHAN : tercatat_di

    DOMPET_KREDIT ||--o{ MUTASI_KREDIT : membukukan
    TRANSAKSI_PEMBAYARAN ||--o{ MUTASI_KREDIT : mengisi_saldo

    INSTANSI ||--o{ FORMASI_SELEKSI : membuka
    RUANG_BELAJAR ||--o{ SESI_FOKUS_HARIAN : menampung
```

---

## 4. Spesifikasi Tabel Database Utama & Index

Seluruh nama tabel dan kolom menggunakan `snake_case`. Setiap foreign key dan kolom filter utama wajib diberi index.

### 4.1 Master Kurikulum & Bank Soal
| Tabel | Kolom Penting | Index & Constraint Penting |
| :--- | :--- | :--- |
| `users` | `id`, `name`, `email`, `password`, `google_id`, `role_slug`, `kode_referral` (unik), `referred_by_id`, `is_active`, `timestamps` | `UNIQUE(email)`, `UNIQUE(kode_referral)`, `INDEX(role_slug)` |
| `jalur_ujian` | `id`, `slug` (`cpns`/`bumn`/`pppk`/`kedinasan`/`utbk`), `nama_sub_brand` (`Jebol ASN`), `warna_primer`, `warna_aksen`, `judul_hero`, `is_aktif`, `urutan` | `UNIQUE(slug)`, `INDEX(is_aktif, urutan)` |
| `subtes_ujian` | `id`, `jalur_ujian_id`, `kode` (`TWK`/`TIU`/`TKP`/`AKHLAK`), `nama`, `metode_skoring`, `ambang_batas`, `urutan` | `UNIQUE(jalur_ujian_id, kode)` |
| `topik_materi` | `id`, `subtes_ujian_id`, `slug`, `nama`, `deskripsi_ringkas` | `UNIQUE(subtes_ujian_id, slug)` |
| `paket_tryout` | `id`, `jalur_ujian_id`, `slug`, `judul`, `tipe` (`diagnostik`/`reguler`/`akbar`/`auto_drill`), `durasi_menit`, `jumlah_soal`, `biaya_kredit`, `mulai_pada`, `selesai_pada`, `status` | `UNIQUE(slug)`, `INDEX(jalur_ujian_id, tipe, status)` |
| `soal` | `id`, `topik_materi_id`, `kode_internal`, `pertanyaan_html`, `gambar_path`, `pembahasan_html`, `metode_skoring`, `bobot_benar`, `bobot_salah`, `tingkat_kesulitan` *(param `b` IRT)*, `daya_beda` *(param `a` IRT)*, `is_aktif`, `versi_revisi` | `INDEX(topik_materi_id, is_aktif)`, `UNIQUE(kode_internal)` |
| `opsi_jawaban` | `id`, `soal_id`, `label` (`A`–`E`), `isi_html`, `is_benar`, `poin_opsi` *(skala 1–5 untuk TKP)* | `UNIQUE(soal_id, label)` |
| `paket_soal` | `id`, `paket_tryout_id`, `soal_id`, `nomor_urut` | `UNIQUE(paket_tryout_id, nomor_urut)`, `UNIQUE(paket_tryout_id, soal_id)` |

### 4.2 Eksekusi Ujian CAT, Analitik Topper & Buku Kesalahan
| Tabel | Kolom Penting | Index & Constraint Penting |
| :--- | :--- | :--- |
| `sesi_ujian` | `id`, `user_id`, `paket_tryout_id`, `status` (`berjalan`/`selesai`/`kedaluwarsa`), `mulai_pada`, `batas_akhir_pada` *(server-authoritative)*, `selesai_pada`, `total_skor`, `rincian_subtes_json`, `lulus_ambang_batas`, `persentil_nasional`, `kode_duel` (nullable) | `INDEX(paket_tryout_id, status, total_skor)`, `INDEX(user_id, status)`, `INDEX(kode_duel)` |
| `jawaban_peserta` | `id`, `sesi_ujian_id`, `soal_id`, `opsi_terpilih_id` (nullable), `skor_diperoleh`, `is_benar`, `durasi_detik`, `jumlah_ganti_jawaban`, `ganti_benar_ke_salah`, `ditandai_ragu`, `opsi_dicoret_json`, `sorotan_json`, `status_evaluasi` (`benar_cepat`/`benar_lambat`/`salah_konsep`/`ceroboh`/`buang_waktu`/`dilewati`) | `UNIQUE(sesi_ujian_id, soal_id)`, `INDEX(soal_id, is_benar)` |
| `statistik_soal_global` | `soal_id` (PK), `total_sampel`, `persen_benar`, `persen_lewati`, `rata_waktu_detik`, `rata_waktu_topper_detik` *(persentil 99 / skor top 1%)*, `diperbarui_pada` | `PRIMARY(soal_id)` |
| `buku_kesalahan` | `id`, `user_id`, `soal_id`, `topik_materi_id`, `sumber_sesi_id`, `alasan_masuk` (`salah`/`ragu`/`ceroboh`), `jumlah_salah`, `sudah_dikuasai`, `terakhir_diulang_pada` | `UNIQUE(user_id, soal_id)`, `INDEX(user_id, sudah_dikuasai, topik_materi_id)` |

### 4.3 Monetisasi Kredit, Transaksi QRIS & Referral (Append-Only Ledger)
| Tabel | Kolom Penting | Index & Constraint Penting |
| :--- | :--- | :--- |
| `dompet_kredit` | `id`, `user_id` (unik), `saldo_kredit`, `diperbarui_pada` | `UNIQUE(user_id)` |
| `mutasi_kredit` | `id`, `dompet_kredit_id`, `jenis`, `nominal_kredit` (+/-), `saldo_sebelum`, `saldo_sesudah`, `referensi_tipe`, `referensi_id`, `keterangan`, `dibuat_pada` *(tanpa update/delete)* | `INDEX(dompet_kredit_id, dibuat_pada)` |
| `transaksi_pembayaran` | `id`, `user_id`, `nomor_invoice` (unik), `idempotency_key` (unik), `jenis_item` (`paket_kredit`/`pass_musiman`), `nominal_rupiah`, `jumlah_kredit`, `provider` (`midtrans`/`xendit`/`tripay`/`simulasi`), `payload_qris`, `status` (`menunggu`/`lunas`/`kedaluwarsa`/`gagal`), `dibayar_pada` | `UNIQUE(nomor_invoice)`, `UNIQUE(idempotency_key)`, `INDEX(user_id, status)` |
| `langganan_pass` | `id`, `user_id`, `jalur_ujian_id`, `mulai_pada`, `berakhir_pada`, `status` | `INDEX(user_id, jalur_ujian_id, berakhir_pada)` |
| `referral_klaim` | `id`, `pengajak_id`, `teman_id` (unik), `sesi_syarat_id`, `diklaim_pada` | `UNIQUE(teman_id)`, `INDEX(pengajak_id)` |

### 4.4 Sosial Belajar, Programmatic SEO & Audit Log
| Tabel | Kolom Penting | Index & Constraint Penting |
| :--- | :--- | :--- |
| `ruang_belajar` | `id`, `jalur_ujian_id`, `nama`, `target_instansi`, `kode_gabung` (unik), `kuota_anggota`, `is_publik` | `UNIQUE(kode_gabung)`, `INDEX(jalur_ujian_id, is_publik)` |
| `sesi_fokus_harian` | `id`, `user_id`, `ruang_belajar_id` (nullable), `tanggal_lokal`, `total_menit`, `jumlah_soal_harian` | `UNIQUE(user_id, tanggal_lokal)`, `INDEX(ruang_belajar_id, tanggal_lokal)` |
| `instansi` | `id`, `jalur_ujian_id`, `slug`, `nama`, `kategori` | `UNIQUE(jalur_ujian_id, slug)` |
| `formasi_seleksi` | `id`, `instansi_id`, `slug`, `jabatan`, `kualifikasi_pendidikan`, `kuota_formasi`, `estimasi_gaji`, `skor_aman_historis` | `UNIQUE(instansi_id, slug)`, `INDEX(jabatan)` |
| `jadwal_seleksi` | `id`, `jalur_ujian_id`, `judul_tahap`, `mulai_pada`, `selesai_pada`, `sumber_resmi_url`, `is_aktif` | `INDEX(jalur_ujian_id, is_aktif, mulai_pada)` |
| `artikel_seo` | `id`, `jalur_ujian_id`, `slug`, `judul`, `ringkasan_meta`, `konten_html`, `status`, `terbit_pada` | `UNIQUE(slug)`, `INDEX(jalur_ujian_id, status, terbit_pada)` |
| `log_aktivitas` | `id`, `actor_id`, `role_aktif`, `aksi`, `objek_tipe`, `objek_id`, `ringkasan_json`, `ip_address`, `dibuat_pada` *(append-only)* | `INDEX(actor_id, dibuat_pada)`, `INDEX(objek_tipe, objek_id)` |

---

## 5. Arsitektur Performa, Skalabilitas & Keamanan

### 5.1 Alur Ujian CAT Tahan Lonjakan (10.000+ Peserta Serentak)
1. **Timer Otoritatif Server:** Saat peserta klik mulai, server menetapkan `batas_akhir_pada = now()->addMinutes($paket->durasi_menit)`. Client hanya menampilkan hitungan mundur berdasarkan waktu server. Kunci jawaban (`is_benar`, `poin_opsi`, `pembahasan_html`) **tidak pernah dikirim** ke browser selama status sesi masih `berjalan`.
2. **Debounced Autosave ke Redis:** Setiap kali peserta memilih jawaban, mencoret opsi, menandai ragu, atau berpindah soal, frontend mengirim batch ringan (debounce 2 detik) ke endpoint simpan sementara yang menulis ke Hash Redis `jebolin:sesi:{sesi_id}:jawaban`.
3. **Bulk Flush saat Submit:** Ketika peserta menekan *Selesai* (atau saat command `TutupSesiUjianKedaluwarsa` berjalan), `UjianCatService` melakukan `upsert` massal ke `jawaban_peserta`, menghitung skor melalui `PenilaianSkorService`, memasukkan kesalahan ke `buku_kesalahan`, lalu memicu job asinkron `HitungStatistikSoalGlobal`.

### 5.2 Klasifikasi Analitik Topper & Kesalahan (Backend Rule)
- **`salah_konsep`**: Jawaban salah dan `durasi_detik` normal–lama (`>= 15` detik) atau belum pernah dicatat benar.
- **`ceroboh`**: Jawaban salah dengan `durasi_detik < 10` detik **atau** `ganti_benar_ke_salah = true`.
- **`buang_waktu`**: Durasi pengerjaan `> 2.2 × rata_waktu_topper_detik` sementara `persen_lewati` tinggi.
- **`topper_time`**: Job `HitungStatistikSoalGlobal` menghitung rata-rata waktu hanya dari sesi yang berada di persentil **95–99** (Top 1–5%) agar angka pembanding realistis dan bersih dari anomali klik acak.

### 5.3 Keamanan Saldo Kredit & Webhook QRIS
- Seluruh perubahan saldo **wajib** melalui `DompetKreditService` di dalam `DB::transaction()` menggunakan `SELECT ... FOR UPDATE` (`lockForUpdate()`) pada baris `dompet_kredit`.
- Tabel `mutasi_kredit` bersifat *append-only* (tidak ada edit/hapus baris historis).
- Endpoint `QrisWebhookController` memverifikasi *signature HMAC* provider, lalu mengecek `idempotency_key` unik agar webhook yang terkirim dua kali tidak pernah menambah kredit ganda.

### 5.4 Caching Papan Peringkat Ber-Versi & Zero N+1
- Format kunci Redis: `jebolin:peringkat:{paket_id}:v{versi}` dengan TTL 5 menit.
- `PapanPeringkatService::invalidateCache(int $paketId)` menaikkan angka `versi` setiap kali ada gelombang *submit* selesai atau penutupan Tryout Akbar.
- Nama peserta di papan peringkat publik disensor otomatis di level DTO (`Ma***a Pu**i`), tanpa mengekspos email, ID akun, atau nomor telepon.
- Seluruh tabel daftar/API wajib menggunakan `with()` untuk mencegah N+1 query.

### 5.5 Kebijakan Akses (RBAC + Anti-IDOR)
- Middleware alias `'role' => RoleMiddleware::class` didaftarkan di `bootstrap/app.php`.
- `SesiUjianPolicy::view()` memastikan hanya pemilik `user_id` yang dapat melihat detail jawaban dan rapor pribadinya.
- Rate limiting (`throttle`):
  - Login & register: `10/menit` per IP.
  - Tes diagnostik & bank soal mini publik: `30/menit` per IP.
  - Simpan sementara CAT: `120/menit` per sesi.
  - Webhook pembayaran: `60/menit` dengan verifikasi signature.
- Semua unggahan aset soal gambar diproses dengan validasi MIME ketat (`jpg/png/webp`, maks 2 MB) dan disimpan terpisah dari berkas ekspor rapor privat (`storage/app/private`).
