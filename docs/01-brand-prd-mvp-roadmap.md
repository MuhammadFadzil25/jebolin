# Validasi Brand, PRD, dan Roadmap MVP — Jebolin

Dokumen ini menjadi acuan produk untuk platform tryout multi-vertikal berbasis web (`CPNS / SKD`, `BUMN`, `PPPK`, `Kedinasan`, dan `UTBK / PTN`) dengan pendekatan arsitektur satu domain payung dan tampilan hero dinamis.

---

## 1. Validasi Nama Brand & Arsitektur Domain

### 1.1 Evaluasi `Jebolin` dan Hasil Pengecekan Pasar
Berdasarkan penelusuran kompetitor lokal, kata dasar **lolos / lulus / tembus** sudah sangat padat digunakan platform aktif (`lolosasn.id`, `lulusku.com`, `bisalulustes.com`, `tembusincpns.com`, `yakintembuscasn.id`). Sebaliknya, kata **`Jebolin`**, **`jebolasn`**, dan **`jebolbumn`** belum digunakan oleh platform tryout digital aktif yang dominan di mesin pencari — istilah *Jebol CPNS* hanya ditemukan sebagai judul buku cetak lama.

| Kandidat Brand | Daya Ingat | Fleksibilitas Multi-Jalur | Risiko Tabrakan Merek | Catatan Evaluasi |
| :--- | :--- | :--- | :--- | :--- |
| **Jebolin** *(Rekomendasi Utama)* | Tinggi (kata kerja aktif, dekat dengan bahasa pejuang ujian) | Sangat tinggi (`Jebol ASN`, `Jebol BUMN`, `Jebol PPPK`, `Jebol Kedinasan`, `Jebol PTN`) | Rendah di ranah platform digital | Pastikan tampilan UI formal dan bersih agar tetap kredibel bagi segmen orang tua siswa. |
| **TaktisTes** | Sedang–Tinggi | Tinggi (netral untuk semua tes seleksi) | Rendah | Terasa kuat untuk strategi waktu/analitik, tetapi kurang memiliki daya dorong emosional untuk konten viral. |
| **SkorJebol** | Sedang | Tinggi | Rendah | Menonjolkan hasil skor, tetapi sedikit lebih panjang dan kaku saat diturunkan ke sub-brand. |
| **LulusCAT** | Tinggi untuk ASN | Rendah untuk UTBK/BUMN (terlalu terikat istilah CAT BKN) | Sedang (beririsan dengan `lulusku.com` & `bisalulustes.com`) | Tidak disarankan untuk ekspansi lintas vertikal ke PTN. |

### 1.2 Checklist Verifikasi Sebelum Go-Live
- [ ] Cek ketersediaan dan amankan `jebolin.com` serta `jebolin.id` sekaligus.
- [ ] Cek potensi benturan merek di PDKI DJKI (kelas 41: pendidikan & pelatihan; kelas 42: SaaS/platform digital).
- [ ] Amankan handle media sosial konsisten: `@jebolin.id` (Instagram, TikTok, Threads, X, YouTube).
- [ ] Jika anggaran tersedia, beli domain turunan (`jebolasn.com`, `jebolbumn.com`, `jebolptn.com`, `jebolkedinasan.com`) **hanya untuk 301 redirect** ke subfolder masing-masing agar tidak diserobot kompetitor.

### 1.3 Arsitektur URL: 1 Root Domain + Subfolder
**Keputusan:** Gunakan **subfolder**, bukan multi-domain terpisah atau subdomain.

| URL | Sub-Brand Visual | Vertikal Ujian |
| :--- | :--- | :--- |
| `jebolin.com/` | Jebolin | Portal switcher semua jalur + highlight jadwal aktif |
| `jebolin.com/cpns` | Jebol ASN | SKD CPNS (TWK, TIU, TKP) & latihan SKB |
| `jebolin.com/bumn` | Jebol BUMN | RBB BUMN (TKD, AKHLAK, Bahasa Inggris, Learning Agility) |
| `jebolin.com/pppk` | Jebol PPPK | Kompetensi Teknis, Manajerial, Sosiokultural, Wawancara |
| `jebolin.com/kedinasan` | Jebol Kedinasan | SKD Sekolah Kedinasan (STAN, STIS, IPDN, dll.) |
| `jebolin.com/utbk` | Jebol PTN | UTBK-SNBT berbasis skoring IRT |

**Alasan Bisnis & SEO:** Seluruh backlink, artikel viral, dan reputasi domain terkumpul pada satu root domain. Ketika musim UTBK selesai (Juni) dan musim CPNS/BUMN dimulai (Juli–Desember), halaman baru langsung terindeks dan naik peringkat lebih cepat dengan satu sistem akun (SSO) untuk *cross-selling* antar jalur.

---

## 2. Product Requirements Document (PRD)

### 2.1 Segmentasi Pengguna & Alur Ujian Nyata
| Vertikal | Segmen Utama | Struktur Ujian & Skoring Standar | Ambang Batas / Target |
| :--- | :--- | :--- | :--- |
| **CPNS / SKD** | Lulusan SMA–S2 pencari formasi ASN | 110 soal, 100 menit (TWK 30, TIU 35, TKP 45). Benar +5/0 untuk TWK & TIU; skala 1–5 untuk TKP. | PG umum: TWK 65, TIU 80, TKP 166 (total maks 550) |
| **BUMN (RBB)** | Fresh graduate & experienced hire | TKD, Core Values AKHLAK, Bahasa Inggris, dan Learning Agility dengan timer ketat per sesi. | Skor lulus per tahap sesuai standar FHCI & peringkat kuota |
| **PPPK** | Tenaga honorer / profesional instansi | Kompetensi Teknis, Manajerial, Sosiokultural, dan Wawancara berbasis CAT. | Bobot kumulatif & nilai ambang per jenis formasi |
| **Kedinasan** | Siswa kelas 12 / gap year | SKD 110 soal, 100 menit (format sama dengan CPNS). | Persaingan ketat per sekolah tujuan & kuota provinsi |
| **UTBK / PTN** | Siswa SMA/SMK/MA & gap year | Penalaran Umum, PPU, PBM, Kuantitatif, Literasi Indonesia/Inggris, Penalaran Matematika. | Skoring **IRT (Item Response Theory)** berbasis bobot soal |

### 2.2 Matriks Fitur Pembeda ("Unfair Advantage")
Platform ini menggabungkan keunggulan referensi lokal dengan inovasi EdTech Korea Selatan, Singapura, dan Global:

| Pilar Fitur | Inspirasi Benchmark | Deskripsi Fungsional | Nilai Bagi Pengguna / Bisnis |
| :--- | :--- | :--- | :--- |
| **Hero Dinamis & Live Top Score** | `skdku.com` | Satu klik ganti jalur ujian mengubah judul hero, aksen warna, countdown seleksi resmi, dan daftar skor tertinggi tersensor. | *Instant trust* dan FOMO yang mendorong klik pertama & tangkapan layar organik. |
| **Tes Diagnostik 10 Soal (5 Menit)** | Riiid / Santa (Korea) | Pengguna baru mengerjakan 10 soal adaptif tanpa harus meluangkan 100 menit; langsung mendapat estimasi skor & 3 kelemahan teratas. | Konversi pengunjung iklan/sosmed ke akun terdaftar jauh lebih tinggi. |
| **CAT + Coret Opsi, Highlight & Ragu-Ragu** | UWorld (AS) + `tesasn.com` | Layar simulasi CAT dengan fitur mencoret pilihan jawaban yang salah (*strikethrough*), menyorot kalimat kunci soal, dan menandai ragu-ragu. | Pengalaman mengerjakan terasa setara ujian profesional, membedakan diri dari kompetitor lokal. |
| **Topper Time vs Your Time & Skip Analysis** | Testbook (India) | Setiap soal dievaluasi waktunya terhadap rata-rata Top 1% peserta, lengkap dengan persentase peserta yang benar dan melewati soal (*skip*). | Peserta tahu persis di soal mana ia membuang waktu dan kapan seharusnya melewati soal. |
| **Buku Kesalahan & Auto-Drill Kelemahan** | Geniebook (Singapura) | Seluruh soal salah/ragu otomatis masuk ke Buku Kesalahan; 1 klik membentuk paket latihan ulang 15 soal fokus pada subtopik lemah. | Meningkatkan efisiensi belajar dan mendorong pengguna kembali tiap hari. |
| **Klasifikasi Salah Konsep vs Ceroboh** | Practicle (Singapura) | Sistem membedakan kesalahan akibat belum paham konsep vs ceroboh/terburu-buru (durasi `<10` detik atau mengubah jawaban benar menjadi salah). | Evaluasi lebih jujur dan tajam daripada sekadar menampilkan kunci jawaban. |
| **Mode Kompe, Duel 1v1 & Ruang Belajar** | Yeolpumta / YPT (Korea) | Ruang belajar virtual per target instansi/kampus dengan live timer, duel 10 soal lewat link undangan, dan kalender *heatmap* konsistensi. | Efek akunabilitas sosial dan bahan konten viral bagi tim marketing. |
| **Kartu Rapor Shareable, Referral & Streak** | Growth Loops (Global) | Kartu hasil vertikal siap unggah ke Threads/IG Story (skor, persentil, status PG, watermark halus) + reward kredit bagi referral & *streak* 7 hari. | Akuisisi organik berbiaya rendah (*user-generated promotion*). |

### 2.3 Skema Monetisasi Hybrid
| Tingkat | Harga (Acuan Awal) | Fasilitas Utama | Tujuan Bisnis |
| :--- | :--- | :--- | :--- |
| **Gratis (Akuisisi)** | Rp0 | 1x Tes Diagnostik (10 soal) + 1x Tryout Penuh perdana + 1x duel 1v1/hari + kalkulator skor. | Menghilangkan hambatan awal dan memicu *word-of-mouth*. |
| **Kredit Eceran (QRIS)** | Rp2.000 / kredit *(bundel hemat: 5 kredit Rp9.000, 15 kredit Rp24.000)* | 1 kredit = 1 sesi tryout penuh atau 1 sesi Auto-Drill lengkap dengan pembahasan & analitik Topper Time. | Konversi impulsif tanpa beban langganan besar. |
| **Pass Musiman** | Rp89.000 – Rp149.000 / musim (6–12 bulan per jalur) | Akses penuh semua paket di 1 jalur, *unlimited attempt*, Buku Kesalahan penuh, Auto-Drill tanpa batas, dan laporan PDF. | Arus kas di muka (*upfront cashflow*) & retensi pengguna serius. |

> **Catatan Prinsip Finansial:** Jangan menggunakan skema *refund pass* bersyarat rumit seperti beberapa bimbel Korea karena berisiko merusak kepercayaan merek. Ganti dengan **Streak Challenge berhadiah kredit** (mis. latihan 10 soal selama 7 hari beruntun → bonus 1–2 kredit).

### 2.4 Strategi Programmatic SEO (Amunisi Tim Marketing)
1. **Direktori Formasi & Ambang Batas** (`/cpns/formasi/{instansi}/{jabatan}`): Data kualifikasi pendidikan, kuota, kisaran penghasilan, dan tombol *"Uji Peluang Formasi Ini"*.
2. **Kalkulator Skor & Peluang** (`/kalkulator-skd`, `/kalkulator-utbk`): Alat interaktif gratis tanpa login untuk menghitung jarak ke ambang batas.
3. **Bank Soal Mini SEO** (`/bank-soal/{jalur}/{subtopik}`): 5 soal interaktif yang langsung bisa dijawab tanpa login; pembahasan lengkap dan prediksi skor terbuka setelah masuk dengan akun Google.
4. **Kalender Jadwal Seleksi** (`/jadwal/{jalur}`): Halaman *evergreen* berisi tahapan resmi dan *countdown* menuju seleksi berikutnya.

### 2.5 Kriteria Keberhasilan (Metrik Kunci)
- **Aktivasi:** ≥45% pengunjung yang mendaftar menyelesaikan minimal 1 tes diagnostik atau tryout pertama.
- **Konversi Pembayaran:** ≥8% pengguna aktif gratis melakukan top-up kredit QRIS pertama dalam 14 hari.
- **Viralitas Organik:** ≥15% peserta yang selesai tryout membagikan Kartu Rapor Shareable atau mengirim link referral/duel.
- **Retensi Harian:** ≥25% peserta aktif kembali pada H+7 melalui pengingat Buku Kesalahan / *Streak Challenge*.

---

## 3. Roadmap MVP (12 Minggu — 3 Fase)

### Fase 1: Go-Live Cepat (Minggu 1–4)
**Target:** Produk siap menerima trafik iklan dan viral pertama pada vertikal **CPNS / SKD** dan **BUMN**.
- Arsitektur Laravel 13, autentikasi email + Google OAuth, RBAC dasar (Peserta, Tim Konten, Admin IT).
- Beranda dengan **Hero Dinamis** (switcher jalur CPNS & BUMN aktif; jalur PPPK/Kedinasan/UTBK berstatus segera hadir atau katalog awal), countdown seleksi, dan **Skor Teratas** live tersensor.
- Engine simulasi **CAT** (timer server, auto-save Redis, **Coret Opsi**, **Highlight Kata Kunci**, tanda **Ragu-Ragu**, panel navigasi nomor).
- Rapor hasil ujian: skor per subtes, status passing grade, pembahasan soal, analitik **Topper Time vs Your Time & Skip Analysis**, dan deteksi awal *Salah Konsep vs Ceroboh*.
- Dompet kredit (`append-only ledger`) + pembayaran **QRIS** otomatis via adapter gateway (`simulasi | midtrans/xendit/tripay`).
- **Kartu Rapor Shareable** (ekspor gambar/salin ringkasan) + halaman SEO dasar (`Jadwal`, `Bank Soal Mini`, `Artikel`).
- Panel admin untuk impor massal bank soal lewat Excel (`maatwebsite/excel`) dan pantauan transaksi.

### Fase 2: Mesin Retensi & Viral (Minggu 5–8)
**Target:** Meningkatkan kunjungan berulang dan menurunkan biaya akuisisi lewat pertumbuhan organik.
- **Tes Diagnostik 10 Soal (5 Menit)** dengan prediksi skor instan untuk *landing page* iklan.
- **Buku Kesalahan Otomatis** + generator **Auto-Drill Kelemahan** (15 soal fokus subtopik terlemah).
- **Mode Kompe & Duel 1v1** (buat ruangan via link undangan, skor head-to-head real-time).
- **Referral Koin Otomatis** (ajak 1 teman → setelah teman selesai diagnostik, keduanya dapat 1 kredit).
- **Streak Challenge** 7 hari berhadiah kredit + **Programmatic SEO Direktori Formasi** & **Kalkulator SKD**.

### Fase 3: Ekspansi Multi-Vertikal & Skala (Minggu 9–12)
**Target:** Menangkap siklus seleksi sepanjang tahun (UTBK → Kedinasan → CPNS/PPPK → BUMN).
- Aktivasi penuh vertikal **PPPK**, **Kedinasan**, dan **UTBK-SNBT** (termasuk mesin skoring **IRT**).
- **Ruang Belajar Virtual** ala YPT Korea (target instansi/PTN, timer fokus bersama, kalender *heatmap* bulanan).
- **Tryout Akbar Nasional** serentak dengan kapasitas lonjakan 10.000+ peserta bersamaan & antrean kalkulasi peringkat asinkron.
- **Program Afiliasi Kreator / Kode Promo** untuk tim marketing & KOL pendidikan.
- Ekspor **Rapor & Sertifikat PDF** (`barryvdh/laravel-dompdf`) dan notifikasi pengingat jadwal ujian.
