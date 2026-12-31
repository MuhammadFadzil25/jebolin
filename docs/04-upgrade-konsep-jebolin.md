# Upgrade Konsep & Brainstorming Produk — Jebolin.com (v2)

Dokumen ini merangkum peningkatan arsitektur produk, model monetisasi, integrasi data formasi, serta mekanisme *exam lockdown* hasil penyempurnaan dari konsep awal.

---

## 1. Peran Strategis `jebolin.com` (Corporate & Trust Hub)

Halaman utama **`jebolin.com`** diposisikan sebagai **biografi perusahaan, etalase 5 ekosistem produk, bukti legalitas, dan pusat reputasi alumni**, sementara pengalaman simulasi teknis dipindahkan ke **Dashboard Peserta** dan halaman fokus tiap jalur.

- **Sweet Modal Fokus saat Pertama Dibuka:** Pengunjung baru disambut modal responsif yang memetakan tujuan secara langsung (contoh: **`Jebolin ASN`** — *"Yuk pelajari semuanya agar lulus ASN"*, **`Jebolin BUMN`**, **`Jebolin PPPK`**, **`Jebolin Kedinasan`**, **`Jebolin PTN`**) serta opsi *"Lihat Profil Jebolin Dulu"* agar pengunjung yang ingin membaca kredibilitas perusahaan tidak terganggu.
- **Navbar Ringkas:** `Beranda` · `Alumni` · `Produk` · `Masuk` (saat login berganti menjadi `Dashboard`, tombol saldo Rupiah, dan `Keluar`).

---

## 2. Integrasi API Formasi & Leaderboard Spesifik Formasi

### 2.1 Pola Adapter + Sinkronisasi Lokal (Anti-Downtime)
Mengakses langsung endpoint `api-sscasn.bkn.go.id` dari browser pengguna berisiko terkena *rate limit*, blokir CORS, atau server pemerintah yang sedang padat. Solusinya:
- Gunakan **`FormasiProviderInterface`** + DTO **`FormasiItemData`** yang sudah memetakan struktur field resmi SSCASN (`formasi_id`, `ins_nm`, `jp_nama`, `pendidikan_nm`, `lokasi_nm`, `jml_formasi`, `gaji_min`, `gaji_max`).
- Mode default **`local`** membaca data dari tabel `formasi_seleksi` melalui endpoint internal **`GET /api/v1/formasi?jalur=cpns&q=keuangan`**.
- Ketika API SSCASN resmi aktif pada musim seleksi, cukup tambahkan `SscasnFormasiProvider` / command sinkronisasi terjadwal tanpa mengubah satu baris pun pada controller atau tampilan Dashboard.

### 2.2 Upgrade Paling Kuat: Garis "Zona Aman Kuota" & "Zona SKB (3×)"
Leaderboard tidak lagi sekadar daftar skor nasional yang membingungkan:
- Peserta memilih **formasi target** di Dashboard.
- **Leaderboard hanya menampilkan sesama peserta yang memilih formasi yang sama** (diambil skor terbaik per akun dari sesi yang lulus *integritas bersih*).
- Dilengkapi penanda visual otomatis berdasarkan kuota formasi (`jml_formasi`):
  - **Zona Aman Kuota** (`Peringkat ≤ Kuota Formasi`)
  - **Zona Lolos SKB** (`Peringkat ≤ 3 × Kuota Formasi`)
  - **Perlu Tingkatkan Skor** (`Peringkat > 3 × Kuota Formasi`)

---

## 3. Skema Harga Transparan: 3 Paket Gratis (1×) + Rp5.000

| Kategori | Biaya | Aturan Akses | Tujuan |
| :--- | :--- | :--- | :--- |
| **3 Paket Gratis** | `Rp0` | Maksimal **1× kesempatan gratis** per akun untuk tiap paket | Memberi waktu cukup bagi calon pembeli merasakan kualitas soal, leaderboard formasi, dan analitik Topper Time. |
| **Paket Premium HOTS** | `Rp5.000` / paket | Dipotong dari **Saldo Rupiah** (isi cepat via QRIS `Rp5.000` / `Rp15.000` / `Rp25.000`) | Hambatan bayar sangat rendah, mudah viral di Threads/TikTok/WhatsApp, dan arus kas sehat. |

---

## 4. Mode Ujian "Seperti Masuk Game" (Exam Lockdown & Badge Integritas)

Agar skor di Leaderboard Formasi benar-benar terpercaya dan terasa menegangkan seperti ujian resmi:
1. **Pre-Game Ready Lobby:** Sebelum timer dimulai, muncul layar penuh berisi 4 aturan permainan dan tombol **"Masuk Layar Penuh & Mulai Ujian"**.
2. **Fullscreen & Anti-Distraksi:** Otomatis meminta `requestFullscreen()`, menyembunyikan seluruh tombol navigasi keluar, serta memblokir klik kanan, copy/paste, cetak, dan pintasan inspeksi (`F12`, `Ctrl+U`, `Ctrl+P`).
3. **Deteksi Pindah Tab / Keluar Fullscreen (3 Nyawa):** Setiap `visibilitychange`, `window.blur`, atau keluar fullscreen dicatat ke server (`POST /ujian/{sesi}/pelanggaran`) dengan peringatan jelas `1/3`, `2/3`.
4. **Auto-Submit Pelanggaran ke-3:** Jika melanggar 3 kali, sesi otomatis dikumpulkan dan peserta diarahkan ke rapor dengan `alasan_selesai = pelanggaran_batas`.
5. **Badge Integritas di Rapor & Leaderboard:** Hanya sesi dengan **0 pelanggaran (`integritas_bersih = true`)** yang berhak masuk ke **Leaderboard Formasi** agar ranking tetap adil dan prestisius.

---

## 5. Bukti Legalitas Transparan & Loop Ulasan Alumni

- Identitas penyelenggara dan status registrasi dibaca secara terstruktur dari `config/jebolin.php` (tidak pernah menampilkan nomor izin fiktif sebelum izin resmi terbit).
- Setelah menyelesaikan tryout di halaman **Rapor** maupun dari **Dashboard**, peserta langsung dapat memberikan **rating bintang (1–5) dan ulasan singkat** sehingga koleksi testimoni di halaman `/alumni` dan beranda terus bertumbuh dari data nyata.
