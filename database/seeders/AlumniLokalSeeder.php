<?php

namespace Database\Seeders;

use App\Models\JalurUjian;
use App\Models\UlasanAlumni;
use Illuminate\Database\Seeder;

class AlumniLokalSeeder extends Seeder
{
    public function run(): void
    {
        $fotoPool = [
            'images/alumni-1-cutout.png',
            'images/alumni-2-cutout.png',
            'images/alumni-3-cutout.png',
        ];

        $dataPerJalur = [
            'cpns' => [
                ['nama' => 'Rizky Pratama', 'instansi' => 'Kementerian Keuangan', 'awal' => 305, 'akhir' => 448, 'komentar' => 'Fitur ambang aman 2024 membantu saya memilih formasi yang realistis. Autopsi poin hilang benar-benar membuka mata!'],
                ['nama' => 'Cut Nabila Putri', 'instansi' => 'Pemerintah Provinsi Aceh', 'awal' => 292, 'akhir' => 432, 'komentar' => 'Mode ujian terkunci membuat saya terbiasa fokus penuh 100 menit tanpa melirik catatan atau pindah tab.'],
                ['nama' => 'Dimas Saputra', 'instansi' => 'Kejaksaan Republik Indonesia', 'awal' => 318, 'akhir' => 456, 'komentar' => 'Pembahasan TKP skala 1–5 sangat logis, lalu link video Mr. Bayu mempercepat pengerjaan TIU deret saya.'],
                ['nama' => 'Ayu Rahmadani', 'instansi' => 'Badan Pemeriksa Keuangan', 'awal' => 298, 'akhir' => 441, 'komentar' => 'Filter eksklusif ≤2 jurusan membuat saingan langsung jauh lebih terukur dibanding sekadar menebak di SSCASN.'],
            ],
            'bumn' => [
                ['nama' => 'Fajar Nugroho', 'instansi' => 'Bank Mandiri', 'awal' => 54, 'akhir' => 86, 'komentar' => 'Timer ketat per subtes TKD dan Core Values AKHLAK membuat saya lebih tenang saat tes daring tahap 1.'],
                ['nama' => 'Siti Aulia', 'instansi' => 'PT Pertamina (Persero)', 'awal' => 52, 'akhir' => 84, 'komentar' => 'Evaluasi kecepatan per nomor membantu memangkas waktu pada soal aritmatika dan analogi verbal.'],
                ['nama' => 'Bagas Mahendra', 'instansi' => 'PT Telkom Indonesia', 'awal' => 58, 'akhir' => 89, 'komentar' => 'Tampilan Broken White yang tenang nyaman sekali untuk latihan berjam-jam tanpa membuat mata cepat lelah.'],
                ['nama' => 'Intan Permata', 'instansi' => 'PT PLN (Persero)', 'awal' => 50, 'akhir' => 82, 'komentar' => 'Klinik Evaluasi menarget langsung nomor yang sering salah konsep sehingga progres terasa nyata tiap minggu.'],
            ],
            'pppk' => [
                ['nama' => 'Hendra Wijaya', 'instansi' => 'Kementerian Kesehatan', 'awal' => 360, 'akhir' => 542, 'komentar' => 'Latihan teknis jabatan ditambah pembahasan manajerial membuat skor seleksi kompetensi saya naik drastis.'],
                ['nama' => 'Rahmawati', 'instansi' => 'Pemkab Aceh Besar', 'awal' => 348, 'akhir' => 528, 'komentar' => 'Peta sebaran daerah memudahkan saya memantau kompetisi sesama peserta PPPK dari provinsi yang sama.'],
                ['nama' => 'Budi Santoso', 'instansi' => 'Kemendikdasmen', 'awal' => 355, 'akhir' => 536, 'komentar' => 'Wawancara integritas dan sosiokultural dibedah rapi berdasarkan skala skor tertinggi.'],
                ['nama' => 'Lestari Handayani', 'instansi' => 'Pemprov Sumatera Utara', 'awal' => 340, 'akhir' => 519, 'komentar' => 'Notifikasi email kuis harian membantu saya tetap konsisten belajar di sela jam kerja.'],
            ],
            'kedinasan' => [
                ['nama' => 'Muhammad Farhan', 'instansi' => 'PKN STAN', 'awal' => 312, 'akhir' => 461, 'komentar' => 'Standar SKD yang ketat melatih mental bersaing di kuota nasional sekolah kedinasan.'],
                ['nama' => 'Nadia Kusuma', 'instansi' => 'Politeknik Statistika STIS', 'awal' => 308, 'akhir' => 454, 'komentar' => 'TIU numerik dan perbandingan kuantitatif benar-benar menantang dan melatih kecepatan hitung.'],
                ['nama' => 'Alif Akbar', 'instansi' => 'IPDN', 'awal' => 296, 'akhir' => 439, 'komentar' => 'Rapor PNG 9:16 dengan QR verifikasi seru dipakai untuk evaluasi bareng teman satu perjuangan.'],
                ['nama' => 'Tania Azzahra', 'instansi' => 'Poltek SSN', 'awal' => 302, 'akhir' => 446, 'komentar' => 'Simulasi tanpa bocoran kunci dan batas pindah tab memberi tekanan realistis seperti hari ujian.'],
            ],
            'utbk' => [
                ['nama' => 'Kevin Hartono', 'instansi' => 'Institut Teknologi Bandung (ITB)', 'awal' => 540, 'akhir' => 748, 'komentar' => 'Bedah modul per sub-materi membuat saya tahu persis bab penalaran mana yang harus dikejar duluan.'],
                ['nama' => 'Aisyah Putri', 'instansi' => 'Universitas Indonesia (UI)', 'awal' => 525, 'akhir' => 731, 'komentar' => 'Rekomendasi video remedial langsung tersambung ke topik yang salah saat simulasi.'],
                ['nama' => 'Raka Pradana', 'instansi' => 'Universitas Gadjah Mada (UGM)', 'awal' => 510, 'akhir' => 718, 'komentar' => 'Tidak ada distraksi berlebihan, fokus ke evaluasi waktu dan akurasi pengerjaan per nomor.'],
                ['nama' => 'Dinda Maharani', 'instansi' => 'Universitas Syiah Kuala (USK)', 'awal' => 495, 'akhir' => 694, 'komentar' => 'Kuis harian 3 menit lewat email sangat efektif membangun kebiasaan belajar menjelang SNBT.'],
            ],
        ];

        foreach ($dataPerJalur as $slug => $items) {
            $jalur = JalurUjian::where('slug', $slug)->first();
            if (! $jalur) {
                continue;
            }

            foreach ($items as $idx => $item) {
                UlasanAlumni::updateOrCreate(
                    [
                        'jalur_ujian_id' => $jalur->id,
                        'nama_tampil' => $item['nama'],
                    ],
                    [
                        'user_id' => null,
                        'foto_cutout_path' => $fotoPool[$idx % count($fotoPool)],
                        'instansi_tujuan' => $item['instansi'],
                        'tahun_lulus' => 2024,
                        'skor_awal' => $item['awal'],
                        'skor_akhir' => $item['akhir'],
                        'rating' => 5,
                        'komentar' => $item['komentar'],
                        'is_terverifikasi' => true,
                        'is_tampil' => true,
                    ]
                );
            }
        }
    }
}
