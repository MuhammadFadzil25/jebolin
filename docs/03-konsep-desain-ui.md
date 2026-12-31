# Konsep Desain UI & Sistem Tema — Jebolin

Dokumen ini mendefinisikan standar visual, token tipografi, matriks tema hero dinamis per jalur ujian, dan spesifikasi empat layar kunci agar seluruh antarmuka **konsisten, cepat dipindai, bersih seperti SaaS modern, dan siap dibagikan di media sosial**.

---

## 1. Prinsip Desain & Aturan Wajib UI

1. **Kanvas Terang & Formal:** Gunakan latar belakang terang `#F8FAFC` dengan permukaan kartu putih `#FFFFFF` dan batas tipis `#E2E8F0` agar mata peserta tidak cepat lelah saat ujian 100 menit.
2. **Tanpa Eyebrow / Kicker Label:** Jangan menempatkan teks kecil huruf kapital di atas judul section (mis. `JADWAL RESMI`, `PAKET PILIHAN`, `FITUR UNGGULAN`). Judul utama langsung berdiri sendiri.
3. **Tanpa Paragraf Pengantar Panjang:** Maksimal 1 baris metadata faktual di bawah judul utama (mis. jumlah soal, durasi, dan jadwal terdekat).
4. **Bebas Micro-Clutter:** Hindari garis aksen dekoratif kecil di atas angka KPI, tumpukan pill/badge yang tidak perlu, dan tombol CTA ganda di dalam kartu paket.
5. **Disiplin Tipografi:**
   - **`Plus Jakarta Sans` (`font-display`)** — bobot **`font-bold` (700)** khusus untuk judul utama (`h1`, `h2`, `h3` detail) dan angka KPI (skor, countdown, saldo kredit). Hindari penggunaan massal `font-extrabold` (800) atau `font-black` (900).
   - **`Figtree` (`font-sans`)** — untuk seluruh antarmuka UI: tombol & item tabel (`font-semibold` 600), label & metadata (`font-medium` 500), deskripsi & teks soal (`font-normal` 400).
6. **Bebas Istilah Teknis Server:** Di seluruh halaman publik dan layar peserta, gunakan bahasa yang langsung dipahami (mis. *"Sisa waktu ujian"*, bukan *"Server-authoritative timer Redis"*).

---

## 2. Token Warna Dasar

| Token | Nilai Hex | Penggunaan |
| :--- | :--- | :--- |
| `--surface-canvas` | `#F8FAFC` | Latar belakang utama halaman |
| `--surface-card` | `#FFFFFF` | Kartu paket, panel soal, modal, dan tabel |
| `--border-subtle` | `#E2E8F0` | Garis pemisah tipis tanpa bayangan berat |
| `--text-primary` | `#0F172A` | Judul utama, angka KPI, teks soal |
| `--text-secondary` | `#475569` | Metadata faktual, deskripsi singkat |
| `--text-muted` | `#64748B` | Waktu selesai, label sumbu, catatan kecil |
| `--status-success` | `#15803D` | Lolos passing grade, nomor terjawab |
| `--status-warning` | `#B45309` | Nomor ragu-ragu, peringatan *ceroboh* |
| `--status-danger` | `#B91C1C` | Belum lolos passing grade, peringatan *buang waktu* |

---

## 3. Matriks Tema Hero Dinamis per Jalur Ujian

Setiap rute subfolder (`/cpns`, `/bumn`, `/pppk`, `/kedinasan`, `/utbk`) mengganti variabel warna CSS (`--brand-primary`, `--brand-accent`), judul hero, sub-brand visual, jadwal countdown, dan papan skor teratas tanpa mengubah struktur tata letak.

| Jalur (Rute) | Sub-Brand | Warna Primer (`--brand-primary`) | Warna Aksen (`--brand-accent`) | Judul Hero Utama | Metadata 1 Baris |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **`/cpns`** | Jebol ASN | Navy `#0F294A` | Emerald `#15803D` | Simulasi CAT SKD seperti ujian asli | 110 soal, 100 menit — TWK, TIU, TKP |
| **`/bumn`** | Jebol BUMN | Royal Blue `#0B4F8A` | Teal `#0D9488` | Latihan TKD, AKHLAK & Inggris RBB | Timer per sesi — standar seleksi BUMN |
| **`/pppk`** | Jebol PPPK | Indigo `#312E81` | Amber `#D97706` | Simulasi CAT PPPK lintas formasi | Teknis, Manajerial, Sosiokultural, Wawancara |
| **`/kedinasan`** | Jebol Kedinasan | Maroon `#7F1D1D` | Gold `#B45309` | Latihan SKD STAN, STIS & IPDN | 110 soal, 100 menit — target skor tinggi |
| **`/utbk`** | Jebol PTN | Slate-Violet `#3B0764` | Sky `#0284C7` | Tryout UTBK-SNBT dengan skor IRT | 7 subtes skolastik & literasi |

---

## 4. Spesifikasi 4 Layar Kunci

### 4.1 Layar Beranda Hero Dinamis
- **Topbar Ringkas (64px):** Logo **Jebolin**, switcher 5 jalur ujian (CPNS, BUMN, PPPK, Kedinasan, UTBK), tombol navigasi inti (`Beranda`, `Bank Soal`, `Jadwal`), tombol saldo kredit (klik membuka modal QRIS), dan avatar/tombol masuk.
- **Area Hero 2 Kolom (Proporsi 7 : 5 di Desktop):**
  - *Kolom Kiri:* Judul `h1` `font-display font-bold` yang berubah sesuai jalur, 1 baris metadata faktual, **1 tombol utama** (`Mulai Tryout · 1 Kredit` / `Mulai Gratis`), 1 tautan sekunder ringan (`Tes Diagnostik 5 Menit`), serta 1 kartu tipis jadwal tahap seleksi berikutnya lengkap dengan countdown hari.
  - *Kolom Kanan:* Kartu **Skor Teratas** live (5 baris peserta teratas dengan nama tersensor `Ma***a Pu**i`, skor akhir, dan tombol `Lihat Peringkat`).
- **Grid Katalog Paket Tryout:** 3 kolom di desktop (1 kolom di mobile). Setiap kartu hanya menampilkan judul paket, ringkasan komposisi soal & ambang batas, harga kredit, dan 1 tombol aksi (`Mulai Paket`).

### 4.2 Layar Ujian CAT (Mode Fokus)
- **Topbar Minimalis:** Judul paket, sisa waktu ujian (angka monospace/tabular `font-display font-bold` yang berubah menjadi merah saat `< 5` menit), tombol **Mode Fokus** (menyembunyikan header halaman luar), dan tombol **Selesai**.
- **Area Soal (Proporsi 8 : 4 di Desktop):**
  - *Panel Kiri (Soal):* Nomor soal + kategori subtes, tombol **Sorot Kata Kunci** (mengaktifkan highlight visual pada kalimat kunci dalam bacaan panjang), teks soal `16px` dengan *line-height* `1.65`, dan daftar pilihan **A–E**.
  - Di sisi kanan setiap pilihan jawaban terdapat tombol ikon **Coret Opsi (*Strikethrough*)** agar peserta bisa mengeliminasi pengecoh seperti di UWorld.
  - Footer panel kiri: tombol `Sebelumnya`, `Ragu-Ragu` (aksen kuning), dan `Berikutnya`.
  - *Panel Kanan (Navigasi Nomor):* Grid nomor berkode warna bersih — **Hijau** (terjawab), **Kuning** (ragu-ragu), **Putih/Abu** (belum dijawab), dengan ring jumlah terjawab & tersisa.

### 4.3 Layar Rapor Analitik, Topper Time & Kartu Shareable
- **Ringkasan Skor & Ambang Batas:** Skor total besar (`font-display font-bold`), status `Lulus Ambang Batas` / `Belum Lulus`, peringkat nasional simulasi, serta kartu rincian tiap subtes (TWK, TIU, TKP) lengkap dengan bar progres terhadap ambang batas.
- **Analitik Kecepatan: Waktu Anda vs Top 1% & Skip Analysis:** Tabel bersih per soal yang menampilkan:
  - Nomor & subtopik
  - Hasil Anda (Benar / Salah / Dilewati)
  - **Waktu Anda** dibanding **Rata-rata Top 1%** (dengan bar perbandingan visual)
  - **% Peserta Benar** & **% Lewati (*Skip*)**
  - Label evaluasi ringkas: `Tepat`, `Salah Konsep`, `Ceroboh`, `Buang Waktu`, atau `Dilewati`.
- **Buku Kesalahan & Auto-Drill Kelemahan:** Panel ringkas yang mendaftar topik paling lemah dari sesi tersebut beserta 1 tombol utama `Latih 15 Soal Kelemahan`.
- **Pratinjau Kartu Rapor Shareable (Rasio Vertikal 9:16 / 4:5):** Kartu estetik berlatar warna jalur aktif berisi sub-brand, skor akhir, persentil `Top X%`, status ambang batas, rincian skor subtes, dan watermark halus `jebolin.com`. Dilengkapi tombol `Salin Ringkasan` untuk langsung dibagikan ke Threads, WhatsApp, atau X.

### 4.4 Modal Top-Up Kredit QRIS Instan
- Pilihan nominal ringkas dalam 3 kartu klik:
  - **Starter:** 3 Kredit — `Rp5.000`
  - **Hemat:** 7 Kredit — `Rp10.000` *(Paling Dipilih)*
  - **Intensif:** 20 Kredit — `Rp25.000`
- Menampilkan kode QRIS besar dan bersih, nomor transaksi, serta batas waktu bayar. Setelah pembayaran terkonfirmasi otomatis (di prototipe disimulasikan dengan tombol konfirmasi), saldo kredit pada topbar langsung bertambah.

---

## 5. Prototipe Interaktif
Versi HTML mandiri dari ketiga tampilan utama (Beranda Hero Dinamis + Modal QRIS, Simulasi CAT 5 soal, dan Rapor Analitik + Kartu Shareable) tersedia di:

`docs/mockup-ui/index.html`

Buka langsung file tersebut di browser untuk menguji interaksi switcher tema 5 jalur, coret opsi jawaban, sorot kata kunci, penanda ragu-ragu, penghitungan skor otomatis, dan modal top-up kredit.
