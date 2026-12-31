<?php

return [
    'TIU' => [
        'kode' => 'TIU',
        'nama' => 'Tes Inteligensi Umum',
        'jumlah_soal' => 35,
        'pg' => 80,
        'maks' => 175,
        'ringkas' => 'Mengukur kemampuan verbal, numerik (termasuk ragam deret bilangan), dan figural secara cepat dan presisi.',
        'kategori' => [
            [
                'judul' => 'Kemampuan Verbal',
                'deskripsi' => 'Penalaran bahasa dan logika deduktif maupun induktif dari premis dan teks bacaan.',
                'topik' => [
                    [
                        'nama' => 'Silogisme',
                        'status_2026' => 'tetap',
                        'rincian' => 'Penarikan kesimpulan logis dari dua atau lebih premis.',
                        'poin' => [
                            'Modus Ponens (Jika P maka Q; P terjadi ⇒ Q)',
                            'Modus Tollens (Jika P maka Q; bukan Q ⇒ bukan P)',
                            'Silogisme Kategorial (Semua, Sebagian, Tidak ada)',
                            'Ekuivalensi & Negasi Pernyataan Kuantor',
                        ],
                    ],
                    [
                        'nama' => 'Penalaran Analitis',
                        'status_2026' => 'tetap',
                        'rincian' => 'Menyusun urutan, posisi duduk, jadwal, dan syarat bersarang dari cerita singkat.',
                        'poin' => [
                            'Urutan peringkat / posisi sejajar (baris)',
                            'Susunan meja bundar (melingkar)',
                            'Jadwal bergilir & penugasan bersyarat',
                            'Eliminasi kemungkinan dengan tabel cepat',
                        ],
                    ],
                    [
                        'nama' => 'Penalaran Induktif',
                        'status_2026' => 'baru',
                        'rincian' => 'Menarik generalisasi atau simpulan paling didukung fakta dalam teks.',
                        'poin' => [
                            'Memperkuat atau melemahkan argumen',
                            'Menemukan asumsi tersembunyi pada pernyataan',
                            'Simpulan paling relevan dari tren data teks',
                            'Menilai hubungan sebab-akibat langsung',
                        ],
                    ],
                    [
                        'nama' => 'Analogi Kata (Hubungan Padanan)',
                        'status_2026' => 'dihapus',
                        'rincian' => 'Pada pembaruan 2026, fokus padanan kata digeser ke penalaran induktif berbasis konteks.',
                        'poin' => [
                            'Tetap berguna untuk latihan logika dasar & BUMN',
                            'Di SKD 2026 prioritas dialihkan ke Penalaran Induktif',
                        ],
                    ],
                ],
            ],
            [
                'judul' => 'Kemampuan Numerik',
                'deskripsi' => 'Kemampuan hitung cepat, pengenalan pola deret angka, perbandingan kuantitatif, dan aritmatika sosial.',
                'topik' => [
                    [
                        'nama' => 'Deret Angka & Pola Bilangan',
                        'status_2026' => 'tetap',
                        'rincian' => 'Menentukan suku berikutnya atau angka yang salah dalam urutan bilangan. Kuasai 8 jenis pola utama:',
                        'sub_jenis' => [
                            ['nama' => 'Deret Aritmatika', 'pola' => 'Beda tetap (+b atau −b)', 'contoh' => '3, 7, 11, 15, 19 → +4'],
                            ['nama' => 'Deret Geometri', 'pola' => 'Rasio tetap (×r atau ÷r)', 'contoh' => '2, 6, 18, 54, 162 → ×3'],
                            ['nama' => 'Deret Bertingkat', 'pola' => 'Selisih berubah teratur (tingkat 2 & 3)', 'contoh' => '2, 4, 8, 14, 22 → beda +2, +4, +6, +8'],
                            ['nama' => 'Deret Fibonacci', 'pola' => 'Suku = jumlah 2 suku sebelumnya', 'contoh' => '1, 1, 2, 3, 5, 8, 13 → Un-1 + Un-2'],
                            ['nama' => 'Deret Larik Ganda / Lompat', 'pola' => '2 atau 3 deret disisipkan selang-seling', 'contoh' => '2, 10, 4, 20, 6, 30 → (2,4,6) & (10,20,30)'],
                            ['nama' => 'Deret Pangkat (Kuadrat & Kubik)', 'pola' => 'n², n³, atau n² ± k', 'contoh' => '1, 4, 9, 16, 25 → 1², 2², 3², 4², 5²'],
                            ['nama' => 'Deret Bilangan Prima', 'pola' => 'Urutan bilangan prima atau selisih prima', 'contoh' => '2, 3, 5, 7, 11, 13, 17'],
                            ['nama' => 'Deret Kombinasi Operasi', 'pola' => 'Selang-seling dua operasi (mis. ×2, +3)', 'contoh' => '3, 6, 9, 18, 21, 42 → ×2 lalu +3'],
                        ],
                    ],
                    [
                        'nama' => 'Berhitung Cepat',
                        'status_2026' => 'tetap',
                        'rincian' => 'Penyederhanaan operasi hitung tanpa kalkulator dalam < 25 detik per soal.',
                        'poin' => [
                            'Konversi cepat pecahan, desimal, dan persentase',
                            'Identitas aljabar: a² − b² = (a+b)(a−b)',
                            'Sifat eksponen, akar kuadrat & aproksimasi nilai',
                            'Urutan operasi hitung campuran (PEMDAS)',
                        ],
                    ],
                    [
                        'nama' => 'Perbandingan Kuantitatif',
                        'status_2026' => 'diperluas',
                        'rincian' => 'Membandingkan hubungan dua hingga tiga kuantitas (X, Y, Z) termasuk kecukupan data.',
                        'poin' => [
                            'Perbandingan 2 kuantitas (X vs Y)',
                            'Perbandingan 3 kuantitas (X, Y, Z) — Diperluas 2026',
                            'Menilai apakah data cukup untuk mengambil keputusan',
                            'Manipulasi pertidaksamaan & variabel bertanda negatif',
                        ],
                    ],
                    [
                        'nama' => 'Soal Cerita (Aritmatika Sosial)',
                        'status_2026' => 'tetap',
                        'rincian' => 'Penerapan matematika pada situasi kerja, perdagangan, dan logistik.',
                        'poin' => [
                            'Perbandingan senilai & berbalik nilai (pekerja vs hari)',
                            'Kecepatan, jarak, waktu (berpapasan & menyusul)',
                            'Rata-rata gabungan, median, & persentase perubahan',
                            'Untung, rugi, diskon bertingkat, bunga & debit air',
                        ],
                    ],
                ],
            ],
            [
                'judul' => 'Kemampuan Figural',
                'deskripsi' => 'Penalaran visual-spasial berdasarkan pola rotasi, refleksi, dan hubungan antar elemen gambar.',
                'topik' => [
                    [
                        'nama' => 'Analogi Gambar',
                        'status_2026' => 'tetap',
                        'rincian' => 'Menerapkan pola transformasi dari pasangan gambar pertama ke pasangan kedua.',
                        'poin' => ['Rotasi 45° / 90° / 180°', 'Pencerminan horizontal & vertikal', 'Inversi warna hitam–putih'],
                    ],
                    [
                        'nama' => 'Serial Gambar',
                        'status_2026' => 'tetap',
                        'rincian' => 'Melanjutkan deret 4–5 gambar sesuai aturan perubahan posisi atau jumlah elemen.',
                        'poin' => ['Pergeseran searah / berlawanan jarum jam', 'Penambahan atau pengurangan sisi bangun', 'Dua elemen bergerak dengan kecepatan berbeda'],
                    ],
                    [
                        'nama' => 'Penalaran Matriks',
                        'status_2026' => 'baru',
                        'rincian' => 'Melengkapi sel kosong pada kisi gambar 3×3 menggunakan aturan baris, kolom, atau diagonal.',
                        'poin' => ['Aturan overlay / XOR antar kolom', 'Penjumlahan atau pengurangan garis/simbol per baris', 'Rotasi progresif horizontal dan vertikal'],
                    ],
                    [
                        'nama' => 'Ketidaksamaan Gambar',
                        'status_2026' => 'dihapus',
                        'rincian' => 'Digeser penekanannya ke Penalaran Matriks yang lebih terukur pada SKD 2026.',
                        'poin' => ['Dapat tetap dipakai sebagai pemanasan figural'],
                    ],
                ],
            ],
        ],
    ],
    'TWK' => [
        'kode' => 'TWK',
        'nama' => 'Tes Wawasan Kebangsaan',
        'jumlah_soal' => 30,
        'pg' => 65,
        'maks' => 150,
        'ringkas' => 'Mengukur penguasaan dan implementasi nilai kebangsaan dalam studi kasus peran ASN.',
        'kategori' => [
            [
                'judul' => '5 Pilar Materi TWK',
                'deskripsi' => 'Fokus soal kini berbasis penalaran situasi nyata, bukan sekadar hafalan pasal atau tanggal.',
                'topik' => [
                    [
                        'nama' => 'Nasionalisme',
                        'status_2026' => 'tetap',
                        'rincian' => 'Mewujudkan kepentingan nasional melalui cita-cita dan tujuan yang sama tanpa chauvinisme.',
                        'poin' => ['Semangat kebangsaan & persatuan lintas suku', 'Studi kasus konflik kepentingan lokal vs nasional', 'Keteladanan tokoh pergerakan nasional'],
                    ],
                    [
                        'nama' => 'Integritas',
                        'status_2026' => 'tetap',
                        'rincian' => 'Menjunjung tinggi kejujuran, ketangguhan, komitmen, dan sikap antikorupsi.',
                        'poin' => ['9 nilai integritas KPK (jujur, disiplin, berani, dll.)', 'Pencegahan gratifikasi & benturan kepentingan', 'Akuntabilitas dalam pengambilan keputusan publik'],
                    ],
                    [
                        'nama' => 'Bela Negara',
                        'status_2026' => 'tetap',
                        'rincian' => 'Peran aktif warga dan ASN dalam menjaga kedaulatan dari ancaman militer maupun non-militer.',
                        'poin' => ['5 nilai dasar bela negara', 'Ancaman siber, hoaks, ekonomi & lingkungan', 'Kontribusi sesuai profesi dalam melayani masyarakat'],
                    ],
                    [
                        'nama' => 'Pilar Negara',
                        'status_2026' => 'tetap',
                        'rincian' => 'Pengamalan Pancasila, UUD NRI 1945, NKRI, dan Bhinneka Tunggal Ika.',
                        'poin' => ['Hubungan Pancasila & butir pengamalan sila 1–5', 'Kelembagaan negara pasca amandemen UUD 1945', 'Otonomi daerah & wawasan nusantara'],
                    ],
                    [
                        'nama' => 'Bahasa Negara',
                        'status_2026' => 'tetap',
                        'rincian' => 'Ketepatan penggunaan Bahasa Indonesia baku dalam naskah dan komunikasi resmi.',
                        'poin' => ['Ejaan yang Disempurnakan (EYD V) & tanda baca', 'Kalimat efektif, ide pokok & simpulan paragraf', 'Penulisan kata serapan & singkatan resmi'],
                    ],
                ],
            ],
        ],
    ],
    'TKP' => [
        'kode' => 'TKP',
        'nama' => 'Tes Karakteristik Pribadi',
        'jumlah_soal' => 45,
        'pg' => 166,
        'maks' => 225,
        'ringkas' => 'Mengukur sikap kerja dan pelayanan melalui 6 aspek penilaian skala 1–5 (tidak ada jawaban nilai 0 kecuali kosong).',
        'kategori' => [
            [
                'judul' => '6 Aspek Penilaian TKP',
                'deskripsi' => 'Setiap opsi memiliki bobot 1 sampai 5. Pilih opsi paling solutif, taat prosedur, dan berorientasi layanan.',
                'topik' => [
                    [
                        'nama' => 'Pelayanan Publik',
                        'status_2026' => 'tetap',
                        'rincian' => 'Keramahan, kecepatan, dan keadilan dalam membantu kebutuhan masyarakat sesuai SOP.',
                        'poin' => ['Mengutamakan kepuasan & kemudahan warga', 'Tetap objektif tanpa diskriminasi', 'Memberikan solusi nyata saat ada kendala sistem'],
                    ],
                    [
                        'nama' => 'Jejaring Kerja',
                        'status_2026' => 'tetap',
                        'rincian' => 'Kemampuan membina kerja sama lintas tim, instansi, dan pemangku kepentingan.',
                        'poin' => ['Koordinasi proaktif & komunikasi terbuka', 'Saling mendukung target bersama tanpa ego sektoral'],
                    ],
                    [
                        'nama' => 'Sosial Budaya',
                        'status_2026' => 'tetap',
                        'rincian' => 'Adaptasi di lingkungan masyarakat majemuk dengan empati dan toleransi.',
                        'poin' => ['Menghargai tradisi & keberagaman lokal', 'Menjadi penengah yang adil dalam gesekan sosial'],
                    ],
                    [
                        'nama' => 'Teknologi Informasi & Komunikasi',
                        'status_2026' => 'diperluas',
                        'rincian' => 'Pemanfaatan digitalisasi layanan, SPBE, keamanan data pribadi, dan literasi AI.',
                        'poin' => ['Adaptasi aplikasi kerja & otomasi layanan', 'Menjaga kerahasiaan data & etika digital', 'Mencegah kebocoran akun dan phishing di kantor'],
                    ],
                    [
                        'nama' => 'Profesionalisme',
                        'status_2026' => 'tetap',
                        'rincian' => 'Menuntaskan tugas sesuai target mutu, tanggung jawab, dan etika kerja.',
                        'poin' => ['Fokus kerja meski di bawah tekanan waktu', 'Menjaga batas pribadi dan kepentingan dinas'],
                    ],
                    [
                        'nama' => 'Anti Radikalisme',
                        'status_2026' => 'tetap',
                        'rincian' => 'Mendeteksi dan merespons potensi paham ekstrem, intoleransi, serta hoaks pemecah belah.',
                        'poin' => ['Menolak ajakan intoleran dengan tegas & santun', 'Melaporkan konten/perilaku berbahaya lewat jalur resmi'],
                    ],
                ],
            ],
        ],
    ],
];
