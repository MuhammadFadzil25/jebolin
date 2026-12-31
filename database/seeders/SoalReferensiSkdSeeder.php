<?php

namespace Database\Seeders;

use App\Enums\LevelKesulitanSoal;
use App\Enums\MetodeSkoring;
use App\Enums\StatusArsipSoal;
use App\Models\JalurUjian;
use App\Models\OpsiJawaban;
use App\Models\PaketTryout;
use App\Models\Soal;
use App\Models\StatistikSoalGlobal;
use App\Models\SubtesUjian;
use App\Models\TopikMateri;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SoalReferensiSkdSeeder extends Seeder
{
    public function run(): void
    {
        $cpns = JalurUjian::where('slug', 'cpns')->first();
        if (! $cpns) {
            return;
        }

        $subtesMap = SubtesUjian::query()
            ->where('jalur_ujian_id', $cpns->id)
            ->get()
            ->keyBy(fn (SubtesUjian $s): string => strtoupper(trim($s->kode)));

        if (! $subtesMap->has('TWK') || ! $subtesMap->has('TIU') || ! $subtesMap->has('TKP')) {
            return;
        }

        $paketMudahIds = [];
        $paketMenengahIds = [];
        $paketSusahIds = [];
        $soalKedinasanIds = [
            'TWK' => [],
            'TIU' => [],
            'TKP' => [],
        ];

        DB::transaction(function () use ($subtesMap, &$paketMudahIds, &$paketMenengahIds, &$paketSusahIds, &$soalKedinasanIds): void {
            foreach ($this->daftarSoalOrisinal() as $item) {
                $subtesKode = strtoupper($item['subtes']);
                $subtes = $subtesMap->get($subtesKode);
                if (! $subtes) {
                    continue;
                }

                $topik = TopikMateri::firstOrCreate(
                    [
                        'subtes_ujian_id' => $subtes->id,
                        'slug' => Str::slug($subtesKode.'-'.$item['topik']),
                    ],
                    [
                        'nama' => $item['topik'],
                    ]
                );

                $isTkp = $subtesKode === 'TKP';
                $metode = $isTkp ? MetodeSkoring::SkalaTkp : MetodeSkoring::BinerBkn;

                $tingkatDesimal = match ($item['level']) {
                    LevelKesulitanSoal::Mudah => 0.30,
                    LevelKesulitanSoal::Menengah => 0.58,
                    LevelKesulitanSoal::Susah => 0.84,
                };

                $soal = Soal::updateOrCreate(
                    ['kode_internal' => $item['kode']],
                    [
                        'topik_materi_id' => $topik->id,
                        'pertanyaan_html' => $item['pertanyaan'],
                        'pertanyaan_sorot_html' => $item['sorot'] ?? $item['pertanyaan'],
                        'pembahasan_html' => $item['pembahasan'],
                        'metode_skoring' => $metode,
                        'bobot_benar' => 5.00,
                        'bobot_salah' => 0.00,
                        'tingkat_kesulitan' => $tingkatDesimal,
                        'level_kesulitan' => $item['level'],
                        'tahun_referensi' => $item['tahun'],
                        'sumber_referensi' => $item['sumber'],
                        'jenis_ujian_referensi' => $item['jenis'],
                        'status_arsip' => StatusArsipSoal::Aktif,
                        'diarsipkan_pada' => null,
                        'catatan_kurasi' => $item['catatan'],
                        'is_aktif' => true,
                    ]
                );

                foreach ($item['opsi'] as [$label, $isi, $poin, $penjelasan]) {
                    $isBenar = $poin === 5;
                    OpsiJawaban::updateOrCreate(
                        ['soal_id' => $soal->id, 'label' => $label],
                        [
                            'isi_html' => $isi,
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
                        'rata_waktu_detik' => match ($item['level']) {
                            LevelKesulitanSoal::Mudah => 35,
                            LevelKesulitanSoal::Menengah => 50,
                            LevelKesulitanSoal::Susah => 65,
                        },
                        'rata_waktu_topper_detik' => match ($item['level']) {
                            LevelKesulitanSoal::Mudah => 22,
                            LevelKesulitanSoal::Menengah => 32,
                            LevelKesulitanSoal::Susah => 45,
                        },
                        'diperbarui_pada' => now(),
                    ]
                );

                if ($item['level'] === LevelKesulitanSoal::Mudah) {
                    $paketMudahIds[] = $soal->id;
                } elseif ($item['level'] === LevelKesulitanSoal::Menengah) {
                    $paketMenengahIds[] = $soal->id;
                } else {
                    $paketSusahIds[] = $soal->id;
                }

                if ($item['kedinasan_pool'] ?? false) {
                    $soalKedinasanIds[$subtesKode][] = $soal->id;
                }
            }

            $this->sinkronPaket(
                'cpns-gratis-1',
                $paketMudahIds,
                20,
                'Level 1 — Mudah · Fondasi Konsep SKD (Adaptasi Pola FR 2024) · 20 menit',
                ['Level' => 'Mudah', 'TWK' => '5 soal', 'TIU' => '5 soal', 'TKP' => '5 soal']
            );

            $this->sinkronPaket(
                'cpns-gratis-2',
                $paketMenengahIds,
                20,
                'Level 2 — Menengah · Standar Seleksi BKN (FR 2024 & Kedinasan 2025) · 20 menit',
                ['Level' => 'Menengah', 'TWK' => '5 soal', 'TIU' => '5 soal', 'TKP' => '5 soal']
            );

            $this->sinkronPaket(
                'cpns-gratis-3',
                $paketSusahIds,
                20,
                'Level 3 — Susah (HOTS) · Simulasi Skor Aman (FR 2024 & Kedinasan 2025) · 20 menit',
                ['Level' => 'Susah (HOTS)', 'TWK' => '5 soal', 'TIU' => '5 soal', 'TKP' => '5 soal']
            );

            $kedinasanGabung = array_merge(
                array_slice($soalKedinasanIds['TWK'], 0, 5),
                array_slice($soalKedinasanIds['TIU'], 0, 5),
                array_slice($soalKedinasanIds['TKP'], 0, 5),
            );
            $this->sinkronPaket(
                'kedinasan-gratis-1',
                $kedinasanGabung,
                20,
                'Paket Referensi Terkalibrasi · TWK, TIU & TKP (Pola Kedinasan 2025) · 20 menit',
                ['Level' => 'Campuran', 'TWK' => '5 soal', 'TIU' => '5 soal', 'TKP' => '5 soal']
            );
        });
    }

    /**
     * @param  list<int>  $soalIds
     * @param  array<string, string>  $komposisi
     */
    private function sinkronPaket(string $slug, array $soalIds, int $durasiMenit, string $ringkasan, array $komposisi): void
    {
        $paket = PaketTryout::where('slug', $slug)->first();
        if (! $paket || $soalIds === []) {
            return;
        }

        $syncData = [];
        foreach (array_values($soalIds) as $urutan => $id) {
            $syncData[$id] = ['nomor_urut' => $urutan + 1];
        }
        $paket->daftarSoal()->sync($syncData);

        $paket->update([
            'jumlah_soal' => count($soalIds),
            'durasi_menit' => $durasiMenit,
            'ringkasan' => $ringkasan,
            'komposisi_json' => $komposisi,
        ]);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function daftarSoalOrisinal(): array
    {
        return array_merge(
            $this->soalMudah(),
            $this->soalMenengah(),
            $this->soalSusah(),
        );
    }

    /**
     * 15 soal Level 1 — Mudah (5 TWK, 5 TIU, 5 TKP) untuk cpns-gratis-1.
     *
     * @return list<array<string, mixed>>
     */
    private function soalMudah(): array
    {
        return [
            [
                'kode' => 'SKD24-MDH-TWK-01',
                'subtes' => 'TWK',
                'topik' => 'Pancasila & Pilar Negara',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => true,
                'catatan' => 'Pengamalan sila ke-4 pada forum warga/instansi.',
                'pertanyaan' => 'Dalam rapat penetapan program kerja desa, ketua rapat membuka kesempatan bagi seluruh peserta untuk menyampaikan usulan dan memilih keputusan yang disepakati bersama tanpa memaksakan kehendak pribadi. Sikap tersebut paling tepat mencerminkan pengamalan Pancasila sila ke-...',
                'sorot' => 'Dalam rapat penetapan program kerja desa, ketua rapat membuka kesempatan bagi seluruh peserta untuk <mark class="sorotan">menyampaikan usulan dan memilih keputusan yang disepakati bersama</mark> tanpa memaksakan kehendak pribadi. Sikap tersebut paling tepat mencerminkan pengamalan Pancasila sila ke-...',
                'pembahasan' => 'Mengutamakan musyawarah untuk mufakat serta tidak memaksakan kehendak kepada orang lain adalah inti pengamalan sila ke-4: Kerakyatan yang dipimpin oleh hikmat kebijaksanaan dalam permusyawaratan/perwakilan.',
                'opsi' => [
                    ['A', 'Pertama', 0, 'Sila ke-1 mengatur kebebasan beragama dan toleransi antarumat beragama.'],
                    ['B', 'Kedua', 0, 'Sila ke-2 menekankan kemanusiaan, empati, dan penghormatan harkat manusia.'],
                    ['C', 'Ketiga', 0, 'Sila ke-3 menekankan persatuan bangsa di atas kepentingan golongan.'],
                    ['D', 'Keempat', 5, 'Tepat: musyawarah mufakat dan anti-pemaksaan kehendak merupakan butir sila ke-4.'],
                    ['E', 'Kelima', 0, 'Sila ke-5 berfokus pada keadilan sosial dan keseimbangan hak serta kewajiban.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TWK-02',
                'subtes' => 'TWK',
                'topik' => 'UUD 1945 & Lembaga Negara',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Kewenangan dasar lembaga tinggi negara pasca-amandemen.',
                'pertanyaan' => 'Menurut UUD Negara Republik Indonesia Tahun 1945 hasil amandemen, lembaga negara yang memiliki tugas memeriksa pengelolaan dan tanggung jawab tentang keuangan negara adalah ...',
                'pembahasan' => 'Pasal 23E ayat (1) UUD 1945 menegaskan bahwa untuk memeriksa pengelolaan dan tanggung jawab tentang keuangan negara diadakan satu Badan Pemeriksa Keuangan (BPK) yang bebas dan mandiri.',
                'opsi' => [
                    ['A', 'Otoritas Jasa Keuangan (OJK)', 0, 'OJK mengawasi sektor jasa keuangan perbankan dan non-bank, bukan APBN negara.'],
                    ['B', 'Badan Pemeriksa Keuangan (BPK)', 5, 'Tepat: amanat Pasal 23E ayat (1) UUD 1945 memberikan tugas pemeriksaan keuangan negara kepada BPK.'],
                    ['C', 'Komisi Pemberantasan Korupsi (KPK)', 0, 'KPK fokus pada pencegahan dan penindakan tindak pidana korupsi.'],
                    ['D', 'Bank Indonesia (BI)', 0, 'BI adalah bank sentral yang menjaga stabilitas nilai rupiah.'],
                    ['E', 'Dewan Perwakilan Daerah (DPD)', 0, 'DPD menjalankan fungsi legislasi dan pengawasan terkait otonomi daerah.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TWK-03',
                'subtes' => 'TWK',
                'topik' => 'Integritas ASN',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Identifikasi nilai dasar integritas pegawai baru.',
                'pertanyaan' => 'Raka adalah pegawai baru di kantor perizinan. Ketika seorang pemohon menyelipkan amplop di balik berkas agar izinnya dipercepat, Raka segera mengembalikan amplop tersebut di depan kamera layanan dan memproses berkas sesuai urutan. Nilai integritas yang paling menonjol ditunjukkan Raka adalah ...',
                'pembahasan' => 'Menolak uang pelicin dan tetap taat prosedur menunjukkan kejujuran serta konsistensi antara perkataan, aturan, dan tindakan.',
                'opsi' => [
                    ['A', 'Jujur', 5, 'Tepat: menolak suap secara terbuka dan tidak mengambil keuntungan tidak sah adalah wujud utama kejujuran.'],
                    ['B', 'Mandiri', 0, 'Mandiri lebih menekankan kemampuan menyelesaikan tugas tanpa bergantung pada orang lain.'],
                    ['C', 'Sederhana', 0, 'Sederhana berkaitan dengan gaya hidup tidak berlebih-lebihan.'],
                    ['D', 'Peduli', 0, 'Peduli berfokus pada kepekaan membantu kesulitan orang lain.'],
                    ['E', 'Berani berinovasi', 0, 'Kasus ini tidak membahas gagasan kreatif baru, melainkan penolakan suap.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TWK-04',
                'subtes' => 'TWK',
                'topik' => 'Bhinneka Tunggal Ika',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Makna semboyan negara dan sumber kitab sejarah.',
                'pertanyaan' => 'Semboyan Bhinneka Tunggal Ika yang tertulis pada pita lambang negara Garuda Pancasila berasal dari sebuah kakawin berbahasa Jawa Kuno peninggalan masa Majapahit, yaitu Kitab ...',
                'pembahasan' => 'Semboyan Bhinneka Tunggal Ika diambil dari Kakawin Sutasoma karya Mpu Tantular pada masa Kerajaan Majapahit.',
                'opsi' => [
                    ['A', 'Negarakertagama', 0, 'Negarakertagama ditulis Mpu Prapanca yang menceritakan kejayaan Majapahit.'],
                    ['B', 'Pararaton', 0, 'Pararaton menceritakan silsilah raja-raja Singhasari dan Majapahit.'],
                    ['C', 'Sutasoma', 5, 'Tepat: frasa Bhinneka Tunggal Ika Tan Hana Dharma Mangrwa berasal dari Kakawin Sutasoma karya Mpu Tantular.'],
                    ['D', 'Arjunawiwaha', 0, 'Arjunawiwaha adalah karya Mpu Kanwa pada era Airlangga.'],
                    ['E', 'Bharatayuddha', 0, 'Bharatayuddha ditulis Mpu Sedah dan Mpu Panuluh.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TWK-05',
                'subtes' => 'TWK',
                'topik' => 'Bahasa Negara',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Kalimat efektif sesuai kaidah EYD V.',
                'pertanyaan' => 'Manakah kalimat berikut yang paling efektif dan sesuai kaidah bahasa Indonesia baku?',
                'pembahasan' => 'Kalimat efektif tidak menggunakan kata depan sebelum subjek dan tidak mengandung pengulangan makna (pleonasme).',
                'opsi' => [
                    ['A', 'Bagi seluruh peserta ujian dimohon agar segera masuk ke ruang tes.', 0, 'Kata "Bagi" mengaburkan subjek kalimat sehingga tidak efektif.'],
                    ['B', 'Para ibu-ibu peserta seminar sedang mengisi daftar hadir di meja depan.', 0, 'Pleonasme: "para" dan bentuk ulang "ibu-ibu" tidak perlu dipakai bersamaan.'],
                    ['C', 'Peserta ujian memasuki ruang tes sepuluh menit sebelum jadwal dimulai.', 5, 'Tepat: subjek, predikat, objek, dan keterangan waktu tersusun jelas serta hemat kata.'],
                    ['D', 'Pengumuman hasil seleksi itu saling tolong-menolong dibagikan oleh panitia.', 0, 'Penggunaan frasa "saling tolong-menolong" tidak sesuai konteks kalimat pasif.'],
                    ['E', 'Di dalam laporan tersebut menjelaskan mengenai kenaikan jumlah pelamar.', 0, 'Preposisi "Di dalam" menghilangkan fungsi subjek kalimat.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TIU-01',
                'subtes' => 'TIU',
                'topik' => 'Analogi Verbal',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Hubungan profesi dan alat ukur/kerja utama.',
                'pertanyaan' => 'KOMPAS : ARAH = TERMOMETER : ...',
                'pembahasan' => 'Hubungan kata adalah alat ukur dengan besaran yang ditentukan: kompas digunakan untuk menentukan arah, sedangkan termometer digunakan untuk mengukur suhu.',
                'opsi' => [
                    ['A', 'Angin', 0, 'Kecepatan angin diukur dengan anemometer.'],
                    ['B', 'Suhu', 5, 'Tepat: termometer adalah alat untuk mengukur suhu.'],
                    ['C', 'Tekanan', 0, 'Tekanan udara diukur dengan barometer.'],
                    ['D', 'Kelembapan', 0, 'Kelembapan udara diukur dengan higrometer.'],
                    ['E', 'Hujan', 0, 'Curah hujan diukur dengan ombrometer.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TIU-02',
                'subtes' => 'TIU',
                'topik' => 'Silogisme Dasar',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Silogisme universal + partikular positif.',
                'pertanyaan' => 'Semua peserta yang lolos tahap administrasi memperoleh kartu ujian. Dinda adalah peserta yang lolos tahap administrasi. Simpulan yang paling tepat adalah ...',
                'pembahasan' => 'Premis 1 berlaku universal (Semua A adalah B) dan premis 2 menyatakan Dinda termasuk A, sehingga berlaku pasti bahwa Dinda memperoleh kartu ujian (modus ponens).',
                'opsi' => [
                    ['A', 'Dinda pasti lulus seleksi wawancara.', 0, 'Terlalu jauh; premis tidak membahas tahap wawancara.'],
                    ['B', 'Sebagian peserta yang lolos administrasi tidak mendapat kartu ujian.', 0, 'Bertentangan dengan premis universal "semua".'],
                    ['C', 'Dinda memperoleh kartu ujian.', 5, 'Tepat: kesimpulan langsung dan sah berdasarkan modus ponens.'],
                    ['D', 'Semua pemilik kartu ujian adalah Dinda.', 0, 'Membalik subjek-predikat secara keliru.'],
                    ['E', 'Tidak dapat ditarik simpulan.', 0, 'Premis lengkap dan saling terhubung sehingga simpulan pasti ada.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TIU-03',
                'subtes' => 'TIU',
                'topik' => 'Deret Angka',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Deret aritmetika selisih konstan + tambah bertahap.',
                'pertanyaan' => 'Tentukan bilangan berikutnya pada deret: 4, 7, 11, 16, 22, ...',
                'pembahasan' => 'Selisih antarsuku berturut-turut bertambah satu: +3, +4, +5, +6. Oleh karena itu selisih berikutnya adalah +7, sehingga 22 + 7 = 29.',
                'opsi' => [
                    ['A', '27', 0, 'Hasil jika hanya menambah +5.'],
                    ['B', '28', 0, 'Hasil jika selisih tetap +6.'],
                    ['C', '29', 5, 'Tepat: 22 + 7 = 29.'],
                    ['D', '30', 0, 'Kelebihan 1 dari pola selisih +7.'],
                    ['E', '31', 0, 'Hasil jika menambah +9.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TIU-04',
                'subtes' => 'TIU',
                'topik' => 'Hitung Cepat Pecahan & Persen',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Konversi persen ke pecahan istimewa.',
                'pertanyaan' => 'Nilai dari 25% × 160 + 1/5 × 200 adalah ...',
                'pembahasan' => '25% sama dengan 1/4, sehingga 1/4 × 160 = 40. Lalu 1/5 × 200 = 40. Totalnya 40 + 40 = 80.',
                'opsi' => [
                    ['A', '60', 0, 'Keliru menghitung salah satu suku menjadi 20.'],
                    ['B', '70', 0, 'Kurang 10 dari penjumlahan tepat.'],
                    ['C', '80', 5, 'Tepat: 40 + 40 = 80.'],
                    ['D', '85', 0, 'Kelebihan 5.'],
                    ['E', '90', 0, 'Kelebihan 10.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TIU-05',
                'subtes' => 'TIU',
                'topik' => 'Perbandingan Senilai',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Perbandingan senilai konsumsi bahan bakar.',
                'pertanyaan' => 'Sebuah mobil membutuhkan 6 liter bahan bakar untuk menempuh jarak 72 km. Jika mobil tersebut memiliki 10 liter bahan bakar, jarak maksimum yang dapat ditempuh adalah ...',
                'pembahasan' => 'Jarak tempuh per liter = 72 ÷ 6 = 12 km/liter. Maka untuk 10 liter: 10 × 12 = 120 km.',
                'opsi' => [
                    ['A', '100 km', 0, 'Keliru menganggap 1 liter = 10 km.'],
                    ['B', '110 km', 0, 'Kurang 10 km dari hasil benar.'],
                    ['C', '116 km', 0, 'Salah dalam perkalian dasar.'],
                    ['D', '120 km', 5, 'Tepat: (10/6) × 72 = 120 km.'],
                    ['E', '132 km', 0, 'Ini adalah jarak untuk 11 liter bahan bakar.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TKP-01',
                'subtes' => 'TKP',
                'topik' => 'Pelayanan Publik',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Respons ramah terhadap warga lansia yang bingung mengisi formulir.',
                'pertanyaan' => 'Seorang warga lanjut usia tampak kebingungan saat diminta mengisi formulir pendaftaran digital di loket layanan Anda. Tindakan Anda yang paling tepat adalah ...',
                'pembahasan' => 'Aspek Pelayanan Publik menuntut kepekaan, keramahan, dan bantuan konkret tanpa mengabaikan ketertiban antrean.',
                'opsi' => [
                    ['A', 'Memintanya membaca panduan yang sudah tertempel di dinding ruang tunggu.', 2, 'Poin 2: kurang membantu kebutuhan spesifik warga lansia.'],
                    ['B', 'Menyarankannya pulang dulu untuk meminta bantuan anggota keluarganya.', 1, 'Poin 1: menolak melayani secara halus dan menyulitkan warga.'],
                    ['C', 'Menjelaskan langkah pengisian secara singkat dari balik loket sambil memanggil antrean berikutnya.', 3, 'Poin 3: cukup membantu namun kurang tuntas memastikan warga paham.'],
                    ['D', 'Meminta petugas keamanan untuk membantu warga tersebut agar antrean loket tetap lancar.', 4, 'Poin 4: solutif menjaga antrean, namun bantuan langsung atau serah-terima hangat lebih baik.'],
                    ['E', 'Menyapa dengan ramah, membantu mengisikan sesuai keterangan beliau secara teliti, atau mengarahkan ke meja pendamping khusus hingga selesai.', 5, 'Poin 5: empatik, proaktif, ramah, dan tuntas melayani.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TKP-02',
                'subtes' => 'TKP',
                'topik' => 'Jejaring Kerja',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Kolaborasi awal di unit kerja baru.',
                'pertanyaan' => 'Anda baru saja dimutasi ke unit kerja baru dan belum mengenal sebagian besar rekan satu divisi. Hal pertama yang sebaiknya Anda lakukan adalah ...',
                'pembahasan' => 'Jejaring Kerja menilai inisiatif membangun komunikasi positif, menghargai rekan, dan berkolaborasi cepat.',
                'opsi' => [
                    ['A', 'Bekerja sendiri di meja dan hanya bicara saat ditanya atasan.', 1, 'Poin 1: menutup diri dan menghambat kerja tim.'],
                    ['B', 'Menunggu rekan senior memperkenalkan diri terlebih dahulu.', 2, 'Poin 2: terlalu pasif dalam beradaptasi.'],
                    ['C', 'Berkenalan dengan rekan yang duduk tepat di sebelah meja saja.', 3, 'Poin 3: sudah memulai tetapi lingkup kolaborasi terlalu sempit.'],
                    ['D', 'Memperkenalkan diri di grup obrolan kerja lalu fokus mempelajari berkas tugas.', 4, 'Poin 4: sopan dan profesional, namun interaksi langsung akan mempercepat keakraban.'],
                    ['E', 'Memperkenalkan diri secara ramah kepada seluruh tim, aktif bertanya alur kerja, dan menawarkan bantuan sesuai peran.', 5, 'Poin 5: inisiatif tinggi membangun jejaring kerja dan koordinasi.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TKP-03',
                'subtes' => 'TKP',
                'topik' => 'Sosial Budaya',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Sikap toleransi terhadap kebiasaan rekan berbeda daerah.',
                'pertanyaan' => 'Rekan satu ruangan Anda berasal dari daerah berbeda dan sesekali membawa makanan khas beraroma cukup kuat saat jam makan siang. Sikap Anda adalah ...',
                'pembahasan' => 'Sosial Budaya mengutamakan keterbukaan, toleransi, serta komunikasi santun tanpa menyinggung latar belakang.',
                'opsi' => [
                    ['A', 'Mengeluh kepada rekan lain agar suasana ruangan terasa tidak nyaman baginya.', 1, 'Poin 1: memicu konflik dan tidak toleran.'],
                    ['B', 'Langsung menegur dengan nada kesal agar ia tidak membawa makanan itu lagi.', 2, 'Poin 2: komunikasi tidak santun dan menyinggung perbedaan budaya.'],
                    ['C', 'Diam saja sambil menutup hidung agar ia mengerti sendiri.', 3, 'Poin 3: menahan diri namun tetap kurang komunikatif dan berisiko menyinggung.'],
                    ['D', 'Mengajak seluruh tim bersepakat menggunakan ruang makan bersama saat jam istirahat.', 4, 'Poin 4: bijaksana menjaga kenyamanan bersama tanpa menyalahkan individu.'],
                    ['E', 'Menghargai kebiasaan tersebut dengan santun dan mengusulkan secara terbuka agar acara makan bersama dilakukan di area pantry/ruang makan agar semua nyaman.', 5, 'Poin 5: sangat toleran, inklusif, dan solutif bagi semua pihak.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TKP-04',
                'subtes' => 'TKP',
                'topik' => 'Teknologi Informasi & Komunikasi',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Adaptasi terhadap pembaruan aplikasi absensi/laporan.',
                'pertanyaan' => 'Kantor mulai beralih dari laporan kertas ke aplikasi daring baru mulai bulan depan. Sebagai pegawai yang belum terbiasa dengan aplikasi tersebut, sikap Anda adalah ...',
                'pembahasan' => 'Aspek TIK menilai kemauan belajar cepat, memanfaatkan teknologi untuk efisiensi, dan membantu rekan beradaptasi.',
                'opsi' => [
                    ['A', 'Tetap mengirim laporan kertas seperti biasa karena sudah nyaman.', 1, 'Poin 1: menolak perubahan dan menghambat digitalisasi.'],
                    ['B', 'Meminta rekan yang lebih muda mengerjakan input laporan milik saya.', 2, 'Poin 2: menghindari tanggung jawab belajar mandiri.'],
                    ['C', 'Mengikuti pelatihan kantor sekadar untuk memenuhi absensi.', 3, 'Poin 3: hadir tetapi tidak menunjukkan kemauan menguasai alat baru.'],
                    ['D', 'Mempelajari panduan resmi aplikasi secara mandiri hingga mampu menggunakannya.', 4, 'Poin 4: baik dan mandiri dalam beradaptasi.'],
                    ['E', 'Aktif mengikuti pelatihan, mempraktikkan fitur laporan hingga lancar, dan berbagi catatan ringkas kepada rekan lain.', 5, 'Poin 5: adaptif teknologi sekaligus memberi dampak positif bagi tim.'],
                ],
            ],
            [
                'kode' => 'SKD24-MDH-TKP-05',
                'subtes' => 'TKP',
                'topik' => 'Profesionalisme',
                'level' => LevelKesulitanSoal::Mudah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Ketepatan waktu penyelesaian laporan.',
                'pertanyaan' => 'Anda diberi tenggat menyerahkan rekap data bulanan pada pukul 16.00. Saat pukul 14.30 pekerjaan Anda sudah selesai. Langkah paling profesional adalah ...',
                'pembahasan' => 'Profesionalisme berarti menjaga kualitas hasil kerja, teliti, serta tidak menunda atau bekerja asal selesai.',
                'opsi' => [
                    ['A', 'Langsung bersantai bermain gawai sampai jam pulang tiba.', 1, 'Poin 1: tidak produktif dan tidak memeriksa ulang kualitas kerja.'],
                    ['B', 'Langsung mengirim berkas tanpa dicek lagi agar cepat lega.', 2, 'Poin 2: berisiko meninggalkan kesalahan ketik atau angka.'],
                    ['C', 'Menunggu hingga pukul 15.55 baru mengirim agar terlihat sibuk bekerja.', 3, 'Poin 3: tidak efisien dan tidak berorientasi mutu.'],
                    ['D', 'Memeriksa ulang akurasi angka sebelum mengirimkannya lebih awal.', 4, 'Poin 4: teliti dan bertanggung jawab terhadap kualitas.'],
                    ['E', 'Memeriksa ulang akurasi dan format laporan, mengirimkannya sebelum tenggat, lalu membantu tugas mendesak tim jika masih ada waktu.', 5, 'Poin 5: teliti, tepat waktu, dan menunjukkan etos kerja kolaboratif.'],
                ],
            ],
        ];
    }

    /**
     * 15 soal Level 2 — Menengah / Standar BKN (5 TWK, 5 TIU, 5 TKP) untuk cpns-gratis-2.
     *
     * @return list<array<string, mixed>>
     */
    private function soalMenengah(): array
    {
        return [
            [
                'kode' => 'SKD24-MNG-TWK-01',
                'subtes' => 'TWK',
                'topik' => 'Bela Negara',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TWK Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => true,
                'catatan' => 'Bela negara modern menghadapi disinformasi/hoaks di ruang digital.',
                'pertanyaan' => 'Menjelang pengumuman kebijakan publik strategis, beredar pesan berantai provokatif tanpa sumber resmi yang mulai memecah kepercayaan masyarakat di lingkungan tempat tinggal Anda. Tindakan yang paling mencerminkan sikap Bela Negara sesuai konteks era digital adalah ...',
                'pembahasan' => 'Bela negara masa kini tidak hanya bersifat fisik, tetapi juga menjaga ketahanan informasi dan persatuan bangsa dengan saring sebelum sharing serta merujuk sumber resmi.',
                'opsi' => [
                    ['A', 'Meneruskan pesan tersebut ke grup keluarga agar mereka segera bersiap menghadapi kemungkinan terburuk.', 0, 'Menyebarkan informasi belum terverifikasi justru memperluas kepanikan dan hoaks.'],
                    ['B', 'Membiarkan saja karena klarifikasi sepenuhnya adalah tugas aparat keamanan.', 0, 'Sikap apatis tidak menunjukkan peran aktif warga negara dalam menjaga ketahanan nasional.'],
                    ['C', 'Memeriksa kebenaran informasi ke kanal resmi pemerintah, lalu membagikan klarifikasi faktual secara santun agar warga tetap tenang.', 5, 'Tepat: literasi digital dan penyebaran klarifikasi resmi melindungi persatuan masyarakat sebagai bentuk bela negara non-militer.'],
                    ['D', 'Menyerang akun penyebar pesan dengan kata-kata kasar agar jera.', 0, 'Tindakan provokatif justru memicu konflik horizontal dan melanggar etika digital.'],
                    ['E', 'Menutup seluruh akun media sosial agar tidak terdampak berita apa pun.', 0, 'Menghindar secara total tidak membantu masyarakat mendapatkan kebenaran.'],
                ],
            ],
            [
                'kode' => 'SKD24-MNG-TWK-02',
                'subtes' => 'TWK',
                'topik' => 'UUD 1945 & Lembaga Negara',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => true,
                'catatan' => 'Perbedaan kewenangan MK, MA, dan KY (stem aman tanpa bocoran uji).',
                'pertanyaan' => 'Seorang warga merasa hak konstitusionalnya dirugikan oleh sebuah pasal dalam Undang-Undang yang baru disahkan. Untuk meminta pengujian undang-undang tersebut terhadap UUD 1945, jalur lembaga yang tepat adalah mengajukan permohonan ke ...',
                'pembahasan' => 'Pengujian undang-undang terhadap UUD 1945 merupakan kewenangan Mahkamah Konstitusi (MK). Sementara itu, Mahkamah Agung (MA) menguji peraturan perundang-undangan di bawah undang-undang terhadap undang-undang.',
                'opsi' => [
                    ['A', 'Mahkamah Agung', 0, 'MA berwenang menguji peraturan di bawah UU terhadap UU, bukan UU terhadap UUD.'],
                    ['B', 'Mahkamah Konstitusi', 5, 'Tepat: MK berwenang melakukan judicial review undang-undang terhadap UUD 1945.'],
                    ['C', 'Komisi Yudisial', 0, 'KY bertugas menjaga kehormatan hakim dan mengusulkan pengangkatan hakim agung.'],
                    ['D', 'Dewan Perwakilan Rakyat', 0, 'DPR adalah lembaga pembentuk UU, bukan lembaga peradilan penguji konstitusionalitas.'],
                    ['E', 'Ombudsman Republik Indonesia', 0, 'Ombudsman mengawasi penyelenggaraan pelayanan publik oleh lembaga negara.'],
                ],
            ],
            [
                'kode' => 'SKD24-MNG-TWK-03',
                'subtes' => 'TWK',
                'topik' => 'Pancasila & Pilar Negara',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TWK Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => true,
                'catatan' => 'Membedakan pengamalan Sila 3 (persatuan) dari Sila 5 (keadilan).',
                'pertanyaan' => 'Sebuah pemerintah daerah memiliki keterbatasan anggaran perbaikan jalan. Alih-alih memprioritaskan jalan menuju kompleks elite, anggaran diarahkan untuk memperbaiki jembatan penghubung desa terpencil yang menjadi akses sekolah dan pasar rakyat lintas kecamatan. Kebijakan tersebut paling kuat mencerminkan nilai Pancasila sila ke-...',
                'pembahasan' => 'Pemerataan akses layanan dasar dan pembangunan bagi wilayah tertinggal guna mengurangi ketimpangan sosial-ekonomi adalah wujud langsung Keadilan Sosial bagi Seluruh Rakyat Indonesia (sila ke-5).',
                'opsi' => [
                    ['A', 'Pertama', 0, 'Tidak secara langsung terkait aspek ketuhanan atau kebebasan beribadah.'],
                    ['B', 'Kedua', 0, 'Walau bernuansa kemanusiaan, fokus utama kebijakan distribusi anggaran publik adalah keadilan sosial.'],
                    ['C', 'Ketiga', 0, 'Persatuan menjadi dampak ikutannya, bukan inti distribusi sumber daya publik.'],
                    ['D', 'Keempat', 0, 'Soal tidak menyoroti proses musyawarah atau mekanisme perwakilan politik.'],
                    ['E', 'Kelima', 5, 'Tepat: kebijakan anggaran yang adil dan merata bagi warga terpencil mewujudkan keadilan sosial sila ke-5.'],
                ],
            ],
            [
                'kode' => 'SKD24-MNG-TWK-04',
                'subtes' => 'TWK',
                'topik' => 'Integritas ASN',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => true,
                'catatan' => 'Gratifikasi terselubung pasca-proyek pengadaan.',
                'pertanyaan' => 'Tiga bulan setelah proses pengadaan perangkat komputer selesai tanpa kendala, penyedia barang mengirim voucer belanja elektronik ke nomor ponsel ketua panitia sebagai "ucapan terima kasih pribadi". Menurut ketentuan antikorupsi ASN, langkah yang paling benar adalah ...',
                'pembahasan' => 'Pemberian yang berhubungan dengan jabatan meski diberikan setelah pekerjaan selesai tetap termasuk gratifikasi. Penerima wajib menolak atau melaporkannya kepada Unit Pengendalian Gratifikasi (UPG) / KPK.',
                'opsi' => [
                    ['A', 'Menerima dan membagikannya kepada seluruh staf kantor agar tidak dianggap menikmati sendiri.', 0, 'Tetap melanggar aturan karena sumber pemberian terkait jabatan dan pengadaan.'],
                    ['B', 'Menerima saja karena proses pengadaan sudah ditutup dan nilainya tidak besar.', 0, 'Waktu pemberian setelah proyek selesai tidak menghapus unsur gratifikasi.'],
                    ['C', 'Menolak dengan santun dan segera melaporkan kejadian tersebut ke Unit Pengendalian Gratifikasi (UPG) atau KPK.', 5, 'Tepat: pelaporan gratifikasi melindungi integritas ASN dan menjaga akuntabilitas pengadaan.'],
                    ['D', 'Mendiamkan voucer tersebut di ponsel sampai masa berlakunya habis tanpa melapor.', 0, 'Tidak ada kejelasan status hukum bila tidak dilaporkan secara resmi.'],
                    ['E', 'Menukarnya untuk keperluan operasional kantor tanpa membuat bukti pencatatan.', 0, 'Dana operasional harus berasal dari anggaran resmi dan tercatat akuntabel.'],
                ],
            ],
            [
                'kode' => 'SKD24-MNG-TWK-05',
                'subtes' => 'TWK',
                'topik' => 'Bahasa Negara',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => true,
                'catatan' => 'Menentukan gagasan utama paragraf deduktif-variatif.',
                'pertanyaan' => 'Bacalah paragraf berikut: "Digitalisasi arsip kependudukan bukan sekadar memindahkan berkas kertas ke dalam layar komputer. Tanpa standar keamanan data yang ketat dan pelatihan rutin bagi petugas, sistem baru justru rentan mengalami kebocoran serta memperlambat layanan saat terjadi gangguan jaringan. Oleh karena itu, kesiapan sumber daya manusia dan tata kelola perlindungan data harus berjalan seiring dengan investasi perangkat." Gagasan utama paragraf tersebut adalah ...',
                'pembahasan' => 'Kalimat simpulan "Oleh karena itu..." merangkum inti seluruh paragraf: keberhasilan digitalisasi arsip membutuhkan kesiapan SDM dan perlindungan data seiring investasi teknologi.',
                'opsi' => [
                    ['A', 'Digitalisasi arsip selalu mempercepat pelayanan di setiap instansi.', 0, 'Bertentangan dengan teks yang mengingatkan risiko perlambatan bila tanpa kesiapan.'],
                    ['B', 'Keberhasilan digitalisasi arsip menuntut kesiapan SDM dan tata kelola keamanan data selain perangkat.', 5, 'Tepat: mencakup keseluruhan gagasan utama paragraf secara presisi.'],
                    ['C', 'Berkas kertas masih jauh lebih aman dibandingkan seluruh sistem digital modern.', 0, 'Teks tidak membandingkan untuk menolak digitalisasi, melainkan menegaskan syaratnya.'],
                    ['D', 'Investasi perangkat komputer merupakan satu-satunya prioritas instansi publik.', 0, 'Berlawanan dengan pesan utama paragraf.'],
                    ['E', 'Gangguan jaringan tidak pernah memengaruhi layanan kependudukan.', 0, 'Justru disebutkan sebagai salah satu risiko pada kalimat kedua.'],
                ],
            ],
            [
                'kode' => 'SKD25-MNG-TIU-01',
                'subtes' => 'TIU',
                'topik' => 'Silogisme Penalaran',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TIU Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => true,
                'catatan' => 'Modus tollens dengan pernyataan kondisional negatif.',
                'pertanyaan' => 'Jika anggaran proyek disetujui, maka pembangunan jembatan dimulai bulan depan. Ternyata pembangunan jembatan belum dimulai bulan depan. Simpulan yang paling tepat adalah ...',
                'pembahasan' => 'Bentuk p → q dengan fakta ~q menghasilkan ~p (modus tollens). Jadi, anggaran proyek tidak disetujui.',
                'opsi' => [
                    ['A', 'Anggaran proyek disetujui tetapi pelaksanaannya tertunda.', 0, 'Bertentangan dengan aturan implikasi jika p pasti q.'],
                    ['B', 'Anggaran proyek tidak disetujui.', 5, 'Tepat: berdasarkan modus tollens (p → q, ~q maka ~p).'],
                    ['C', 'Jembatan tidak akan pernah dibangun.', 0, 'Terlalu luas; hanya menyatakan kondisi bulan depan.'],
                    ['D', 'Sebagian anggaran dialihkan ke proyek lain.', 0, 'Informasi tambahan yang tidak terdapat pada premis.'],
                    ['E', 'Jika anggaran tidak disetujui, proyek tetap berjalan.', 0, 'Berlawanan dengan struktur premis.'],
                ],
            ],
            [
                'kode' => 'SKD25-MNG-TIU-02',
                'subtes' => 'TIU',
                'topik' => 'Penalaran Analitis',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TIU Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => true,
                'catatan' => 'Urutan posisi 5 peserta dari kiri ke kanan (solusi tunggal terverifikasi).',
                'pertanyaan' => 'Lima peserta ujian — Andi, Bela, Citra, Dani, dan Eka — duduk berjajar dari kursi 1 (paling kiri) hingga kursi 5 (paling kanan). Andi duduk tepat di sebelah kiri Bela. Citra berada di kursi paling kanan dan Dani berada di kursi paling kiri. Eka tidak duduk di sebelah Andi. Siapakah yang duduk di kursi nomor 2?',
                'pembahasan' => 'Dani = 1 dan Citra = 5. Tersisa kursi 2, 3, dan 4 untuk pasangan berurutan (Andi, Bela) serta Eka. Jika (Andi, Bela) = (3, 4), maka Eka = 2 yang justru bersebelahan dengan Andi (melanggar syarat). Maka satu-satunya susunan sah adalah (Andi, Bela) = (2, 3) dan Eka = 4. Jadi kursi nomor 2 ditempati Andi.',
                'opsi' => [
                    ['A', 'Andi', 5, 'Tepat: susunan unik yang memenuhi semua syarat adalah Dani (1), Andi (2), Bela (3), Eka (4), Citra (5).'],
                    ['B', 'Bela', 0, 'Jika Bela di kursi 2 maka Andi harus di kursi 1, bertentangan dengan Dani di kursi 1.'],
                    ['C', 'Citra', 0, 'Citra sudah pasti berada di kursi paling kanan (nomor 5).'],
                    ['D', 'Dani', 0, 'Dani sudah pasti berada di kursi paling kiri (nomor 1).'],
                    ['E', 'Eka', 0, 'Jika Eka di kursi 2, maka pasangan Andi-Bela hanya bisa di (3, 4) sehingga Eka bersebelahan dengan Andi — melanggar syarat.'],
                ],
            ],
            [
                'kode' => 'SKD25-MNG-TIU-03',
                'subtes' => 'TIU',
                'topik' => 'Deret Angka',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TIU Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => true,
                'catatan' => 'Deret dua larik berselang-seling.',
                'pertanyaan' => 'Tentukan dua bilangan berikutnya pada deret: 3, 20, 6, 17, 12, 14, 24, 11, ... , ...',
                'pembahasan' => 'Pecah menjadi dua larik berselang: larik ganjil = 3, 6, 12, 24 (dikali 2) → suku berikutnya 48. Larik genap = 20, 17, 14, 11 (dikurang 3) → suku berikutnya 8.',
                'opsi' => [
                    ['A', '36, 8', 0, 'Larik ganjil dikali 2 bukan ditambah 12.'],
                    ['B', '48, 8', 5, 'Tepat: larik ganjil 24 × 2 = 48 dan larik genap 11 − 3 = 8.'],
                    ['C', '48, 9', 0, 'Larik genap berkurang 3 sehingga 11 − 3 = 8, bukan 9.'],
                    ['D', '46, 8', 0, 'Kesalahan menghitung 24 × 2.'],
                    ['E', '30, 7', 0, 'Kedua larik tidak mengikuti pola kali 2 dan kurang 3.'],
                ],
            ],
            [
                'kode' => 'SKD25-MNG-TIU-04',
                'subtes' => 'TIU',
                'topik' => 'Perbandingan Kuantitatif',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TIU Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => true,
                'catatan' => 'Diskon bertingkat vs diskon tunggal (jebakan populer SKD).',
                'pertanyaan' => 'Sebuah toko memberikan harga awal tas Rp200.000. Nilai P adalah harga tas setelah diskon tunggal 40%. Nilai Q adalah harga tas setelah diskon bertingkat 20% + 20%. Manakah hubungan yang benar antara P dan Q?',
                'pembahasan' => 'P = Rp200.000 × 0,60 = Rp120.000. Q = Rp200.000 × 0,80 × 0,80 = Rp128.000. Jadi jelas P < Q.',
                'opsi' => [
                    ['A', 'P > Q', 0, 'Diskon tunggal 40% justru lebih murah daripada diskon bertingkat 20% + 20%.'],
                    ['B', 'P < Q', 5, 'Tepat: P = Rp120.000 sedangkan Q = Rp128.000.'],
                    ['C', 'P = Q', 0, 'Jebakan umum: diskon bertingkat 20% + 20% hanya setara diskon total 36%, bukan 40%.'],
                    ['D', '2P = Q', 0, 'Rp240.000 tidak sama dengan Rp128.000.'],
                    ['E', 'Hubungan P dan Q tidak dapat ditentukan', 0, 'Kedua nilai dapat dihitung secara pasti.'],
                ],
            ],
            [
                'kode' => 'SKD25-MNG-TIU-05',
                'subtes' => 'TIU',
                'topik' => 'Hitung Cepat Aljabar',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TIU Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => true,
                'catatan' => 'Identitas selisih kuadrat a² - b² untuk hitung cepat.',
                'pertanyaan' => 'Tanpa menghitung kuadrat satu per satu, nilai dari (64² − 36²) ÷ 28 adalah ...',
                'pembahasan' => 'Gunakan sifat selisih kuadrat: a² − b² = (a − b)(a + b). Maka (64 − 36)(64 + 36) ÷ 28 = (28 × 100) ÷ 28 = 100.',
                'opsi' => [
                    ['A', '28', 0, 'Ini hanya hasil dari (64 − 36).'],
                    ['B', '56', 0, 'Keliru menyederhanakan faktor.'],
                    ['C', '72', 0, 'Bukan hasil identitas selisih kuadrat.'],
                    ['D', '100', 5, 'Tepat: (64 − 36)(64 + 36) ÷ 28 = 28 × 100 ÷ 28 = 100.'],
                    ['E', '128', 0, 'Kelebihan 28 dari jawaban tepat.'],
                ],
            ],
            [
                'kode' => 'SKD24-MNG-TKP-01',
                'subtes' => 'TKP',
                'topik' => 'Pelayanan Publik',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => true,
                'catatan' => 'Dilema antrean membeludak vs berkas kurang satu lembar.',
                'pertanyaan' => 'Menjelang penutupan loket, seorang pemohon yang menempuh perjalanan jauh datang dengan satu berkas fotokopi yang kurang lengkap, sementara sistem pencetakan di gedung tersedia. Antrean masih menyisakan tiga orang. Langkah terbaik Anda adalah ...',
                'pembahasan' => 'Pelayanan Publik unggul memadukan empati terhadap kondisi warga dengan kepatuhan penuh pada kelengkapan persyaratan.',
                'opsi' => [
                    ['A', 'Meloloskan berkasnya tanpa fotokopi agar ia segera pulang.', 1, 'Poin 1: melanggar prosedur kelengkapan dokumen resmi.'],
                    ['B', 'Menolak berkasnya dan menyuruh datang kembali minggu depan.', 2, 'Poin 2: terlalu kaku tanpa mencoba memberi solusi yang tersedia.'],
                    ['C', 'Menyarankannya mencari tempat fotokopi di luar gedung dan kembali sebelum loket tutup.', 3, 'Poin 3: taat aturan, namun kurang memanfaatkan fasilitas bantu yang ada.'],
                    ['D', 'Meminta ia menunggu seluruh antrean selesai baru dibantu memeriksa ulang kekurangannya.', 4, 'Poin 4: menjaga keadilan antrean tetapi kurang proaktif memberi solusi cepat.'],
                    ['E', 'Menjelaskan berkas yang kurang secara ramah, mengarahkannya melengkapi menggunakan fasilitas cetak/salin resmi di area layanan, lalu tetap memproses sesuai urutan yang adil.', 5, 'Poin 5: empatik, solutif, adil bagi antrean lain, dan tetap patuh SOP.'],
                ],
            ],
            [
                'kode' => 'SKD24-MNG-TKP-02',
                'subtes' => 'TKP',
                'topik' => 'Jejaring Kerja',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => true,
                'catatan' => 'Perbedaan format data lintas bidang menjelang tenggat.',
                'pertanyaan' => 'Tim Anda membutuhkan data dari divisi keuangan untuk laporan pimpinan besok pagi, tetapi format berkas yang dikirim divisi lain berbeda dengan template Anda sehingga perlu waktu penyesuaian. Sikap Anda adalah ...',
                'pembahasan' => 'Jejaring Kerja menekankan komunikasi langsung yang konstruktif dan kerja sama mencari solusi cepat tanpa saling menyalahkan.',
                'opsi' => [
                    ['A', 'Melaporkan langsung kepada pimpinan bahwa divisi keuangan lambat dan tidak rapi.', 1, 'Poin 1: menyalahkan rekan lintas unit merusak sinergi kerja.'],
                    ['B', 'Menolak berkas dan mengirim email tegas meminta mereka mengulang semuanya malam ini.', 2, 'Poin 2: komunikasi konfrontatif dan kurang kolaboratif.'],
                    ['C', 'Mengubah sendiri seluruh format data semalaman tanpa memberi tahu divisi keuangan.', 3, 'Poin 3: bertanggung jawab tetapi masalah koordinasi akan terulang bulan depan.'],
                    ['D', 'Menghubungi narahubung divisi keuangan dengan sopan untuk mengonfirmasi kolom mana saja yang bisa dipetakan ulang.', 4, 'Poin 4: komunikasi baik dan menjaga hubungan antarunit.'],
                    ['E', 'Berkoordinasi ramah dengan divisi keuangan untuk menyamakan pemetaan data bersama hari ini sekaligus menyepakati template baku untuk periode berikutnya.', 5, 'Poin 5: menyelesaikan masalah segera sekaligus mencegah hambatan berulang secara kolaboratif.'],
                ],
            ],
            [
                'kode' => 'SKD24-MNG-TKP-03',
                'subtes' => 'TKP',
                'topik' => 'Anti-Radikalisme',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TKP Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => true,
                'catatan' => 'Merespons tautan ajakan intoleran di grup komunikasi kerja.',
                'pertanyaan' => 'Di grup obrolan pegawai tidak resmi, seorang rekan membagikan tautan artikel yang merendahkan kelompok warga tertentu dan mengajak rekan lain menolak dilayani oleh petugas dari latar belakang tersebut. Respons Anda adalah ...',
                'pembahasan' => 'Anti-Radikalisme menuntut sikap tegas menjaga netralitas ASN, menolak ujaran kebencian secara bijak, dan melapor melalui saluran resmi bila berlanjut.',
                'opsi' => [
                    ['A', 'Ikut menanggapi dengan komentar serupa agar terlihat akrab dengan rekan satu grup.', 1, 'Poin 1: sangat berbahaya karena ikut menyebarkan intoleransi.'],
                    ['B', 'Keluar dari grup secara diam-diam tanpa mengambil sikap apa pun.', 2, 'Poin 2: menghindari masalah tanpa melindungi integritas ruang kerja.'],
                    ['C', 'Membaca saja dan tidak pernah membuka tautan tersebut.', 3, 'Poin 3: tidak terpengaruh tetapi bersikap pasif terhadap pelanggaran nilai ASN.'],
                    ['D', 'Menegur dengan santun di grup agar diskusi tetap menghormati seluruh warga tanpa membeda-bedakan.', 4, 'Poin 4: tegas dan bijak mengembalikan etika komunikasi.'],
                    ['E', 'Mengingatkan secara santun bahwa ASN wajib melayani semua warga setara, menyimpan bukti bila ajakan berlanjut, dan berkoordinasi dengan atasan/unit etik sesuai prosedur.', 5, 'Poin 5: tegas menjaga nilai kebangsaan, tenang, dan menempuh jalur resmi bila perlu.'],
                ],
            ],
            [
                'kode' => 'SKD24-MNG-TKP-04',
                'subtes' => 'TKP',
                'topik' => 'Teknologi Informasi & Komunikasi',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => true,
                'catatan' => 'Keamanan siber dasar (tautan phishing mengatasnamakan instansi).',
                'pertanyaan' => 'Anda menerima email mendesak yang mencatut nama pimpinan instansi dan meminta Anda memasukkan kata sandi sistem kepegawaian melalui tautan asing untuk "verifikasi ulang". Sikap Anda adalah ...',
                'pembahasan' => 'Kesadaran keamanan informasi merupakan bagian penting aspek TIK bagi ASN untuk mencegah kebocoran data.',
                'opsi' => [
                    ['A', 'Langsung mengisi kata sandi karena pengirim mencatut nama pimpinan.', 1, 'Poin 1: sangat berisiko menjadi korban phishing.'],
                    ['B', 'Meneruskan tautan tersebut ke grup staf untuk menanyakan siapa yang sudah mengisi.', 2, 'Poin 2: justru berisiko membuat rekan lain ikut mengklik tautan berbahaya.'],
                    ['C', 'Menghapus email tersebut tanpa melapor ke siapa pun.', 3, 'Poin 3: menyelamatkan diri sendiri tetapi rekan lain tetap berisiko.'],
                    ['D', 'Mengonfirmasi keaslian email langsung ke pimpinan atau bagian TI sebelum melakukan apa pun.', 4, 'Poin 4: hati-hati dan proaktif memverifikasi.'],
                    ['E', 'Tidak mengklik tautan, memverifikasi lewat kanal resmi ke bagian TI, dan melaporkan email phishing tersebut agar seluruh pegawai mendapat peringatan.', 5, 'Poin 5: melindungi data pribadi sekaligus keamanan seluruh instansi.'],
                ],
            ],
            [
                'kode' => 'SKD24-MNG-TKP-05',
                'subtes' => 'TKP',
                'topik' => 'Sosial Budaya',
                'level' => LevelKesulitanSoal::Menengah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => true,
                'catatan' => 'Penempatan dinas di daerah terpencil dengan adat istiadat berbeda.',
                'pertanyaan' => 'Anda ditempatkan di kabupaten yang mayoritas warganya menggunakan bahasa daerah dalam komunikasi sehari-hari, sementara Anda sama sekali belum menguasainya. Hal terbaik yang Anda lakukan adalah ...',
                'pembahasan' => 'Aspek Sosial Budaya menguji kemampuan adaptasi, rasa hormat pada budaya lokal, dan efektivitas pelayanan.',
                'opsi' => [
                    ['A', 'Mewajibkan seluruh warga menggunakan bahasa Indonesia baku saja tanpa kompromi.', 1, 'Poin 1: kaku dan kurang menghormati kondisi sosial warga.'],
                    ['B', 'Segera mengajukan permohonan pindah ke kota asal karena merasa tidak cocok.', 2, 'Poin 2: menyerah dan tidak menunjukkan kesiapan pengabdian.'],
                    ['C', 'Tetap ramah namun hanya berkomunikasi singkat seperlunya saja.', 3, 'Poin 3: belum cukup membantu warga memahami informasi layanan.'],
                    ['D', 'Meminta rekan lokal mendampingi saat melayani warga sekaligus mulai mempelajari ungkapan dasar bahasa daerah.', 4, 'Poin 4: adaptif dan memastikan komunikasi layanan tidak terputus.'],
                    ['E', 'Belajar aktif bahasa serta adat sopan santun setempat dari rekan dan tokoh masyarakat sambil tetap memberikan layanan ramah dan jelas.', 5, 'Poin 5: adaptasi maksimal, inklusif, dan memperkuat kepercayaan publik.'],
                ],
            ],
        ];
    }

    /**
     * 15 soal Level 3 — Susah / HOTS Skor Aman (5 TWK, 5 TIU, 5 TKP) untuk cpns-gratis-3.
     *
     * @return list<array<string, mixed>>
     */
    private function soalSusah(): array
    {
        return [
            [
                'kode' => 'SKD24-SSH-TWK-01',
                'subtes' => 'TWK',
                'topik' => 'Nasionalisme & Bela Negara',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Pembedaan presisi Nasionalisme vs Patriotisme vs Bela Negara vs Chauvinisme.',
                'pertanyaan' => 'Seorang insinyur muda menolak tawaran gaji tiga kali lipat dari perusahaan luar negeri agar tetap mengembangkan sistem navigasi maritim murah bagi nelayan tradisional di kepulauan terluar Indonesia, meskipun harus bekerja dengan fasilitas terbatas dan tekanan waktu tinggi. Konsep yang paling tepat menggambarkan motivasi utama insinyur tersebut adalah ...',
                'pembahasan' => 'Kesediaan berkorban secara nyata (melepas imbalan finansial jauh lebih tinggi dan bekerja di kondisi terbatas) demi kepentingan serta keselamatan masyarakat bangsa adalah ciri paling spesifik dari Patriotisme.',
                'opsi' => [
                    ['A', 'Chauvinisme', 0, 'Chauvinisme adalah rasa cinta berlebihan yang merendahkan bangsa lain.'],
                    ['B', 'Etnosentrisme', 0, 'Etnosentrisme berfokus pada menganggap suku sendiri lebih unggul daripada suku lain.'],
                    ['C', 'Patriotisme', 5, 'Tepat: kata kunci pengorbanan nyata (menolak gaji tinggi demi kepentingan bangsa dalam keterbatasan) menegaskan sikap patriotisme.'],
                    ['D', 'Kosmopolitanisme', 0, 'Kosmopolitanisme menekankan identitas warga dunia tanpa batas negara.'],
                    ['E', 'Eksklusivisme ekonomi', 0, 'Menutup diri dari kerja sama ekonomi luar negeri tidak sama dengan pengorbanan tenaga bagi rakyat.'],
                ],
            ],
            [
                'kode' => 'SKD24-SSH-TWK-02',
                'subtes' => 'TWK',
                'topik' => 'Integritas ASN',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Konflik kepentingan pejabat sesuai asas ketidakberpihakan.',
                'pertanyaan' => 'Seorang pejabat pembuat komitmen mendapati bahwa salah satu dari tiga perusahaan yang masuk tahap akhir evaluasi tender ternyata dipimpin oleh adik iparnya. Harga dan mutu dokumen penawaran perusahaan tersebut kebetulan sedikit lebih unggul. Tindakan yang paling sesuai dengan prinsip tata kelola pemerintahan yang bersih adalah ...',
                'pembahasan' => 'Potensi konflik kepentingan (afiliasi keluarga) tetap harus diungkap dan dihindari meski penawaran terlihat baik, agar objektivitas, keadilan, dan kepercayaan publik tidak tercoreng.',
                'opsi' => [
                    ['A', 'Langsung memenangkan perusahaan adik ipar karena secara dokumen unggul.', 0, 'Mengabaikan konflik kepentingan melanggar asas ketidakberpihakan.'],
                    ['B', 'Langsung menggugurkan perusahaan adik ipar tanpa alasan teknis tertulis.', 0, 'Menggugurkan secara sewenang-wenang juga melanggar prinsip objektivitas pengadaan.'],
                    ['C', 'Mengungkapkan potensi konflik kepentingan secara tertulis kepada atasan dan mengundurkan diri dari proses penilaian paket tersebut.', 5, 'Tepat: deklarasi konflik kepentingan dan recusal menjaga keadilan sekaligus transparansi proses evaluasi.'],
                    ['D', 'Tetap menilai seperti biasa namun meminta adik iparnya mengganti nama direktur sementara.', 0, 'Menyamarkan hubungan keluarga merupakan pelanggaran etika berat.'],
                    ['E', 'Menanyakan pendapat rekan sesama panitia secara lisan agar tidak disalahkan kelak.', 0, 'Konflik kepentingan harus ditangani secara formal dan tertulis, bukan sekadar konsultasi lisan.'],
                ],
            ],
            [
                'kode' => 'SKD24-SSH-TWK-03',
                'subtes' => 'TWK',
                'topik' => 'UUD 1945 & Lembaga Negara',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Analisis Pasal 33 ayat (3) & (4) dalam kebijakan pengelolaan sumber daya.',
                'pertanyaan' => 'Pemerintah menetapkan bahwa perusahaan tambang swasta tetap diperbolehkan berinvestasi mengelola mineral strategis, tetapi wajib membangun fasilitas pemurnian di dalam negeri, menyisihkan dana pemulihan lingkungan, dan memberi porsi saham bagi BUMD daerah setempat. Kebijakan tersebut paling sesuai dengan prinsip konstitusional Pasal 33 UUD 1945 tentang ...',
                'pembahasan' => 'Pasal 33 ayat (3) dan (4) UUD 1945 menegaskan demokrasi ekonomi berprinsip kemandirian, berwawasan lingkungan, berkelanjutan, dan penguasaan negara untuk sebesar-besar kemakmuran rakyat.',
                'opsi' => [
                    ['A', 'Monopoli mutlak seluruh sektor industri oleh badan usaha milik negara.', 0, 'Kebijakan tetap memberi ruang investasi swasta dengan syarat kemandirian dan lingkungan.'],
                    ['B', 'Liberalisasi pasar penuh tanpa intervensi negara pada sumber daya alam.', 0, 'Bertentangan dengan Pasal 33 yang menegaskan peran penguasaan negara.'],
                    ['C', 'Demokrasi ekonomi berwawasan lingkungan dan berkelanjutan untuk sebesar-besar kemakmuran rakyat.', 5, 'Tepat: menggabungkan nilai tambah domestik, pelestarian lingkungan, dan manfaat bagi daerah.'],
                    ['D', 'Sentralisasi penerimaan sumber daya alam sepenuhnya di pemerintah pusat.', 0, 'Justru terdapat kewajiban penyertaan porsi saham BUMD daerah.'],
                    ['E', 'Larangan menyeluruh terhadap pemanfaatan mineral strategis dalam jangka panjang.', 0, 'Mineral tetap dikelola secara terukur dan bertanggung jawab.'],
                ],
            ],
            [
                'kode' => 'SKD24-SSH-TWK-04',
                'subtes' => 'TWK',
                'topik' => 'Bela Negara',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TWK Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => false,
                'catatan' => 'Ancaman non-militer terhadap kedaulatan siber dan layanan publik.',
                'pertanyaan' => 'Sebuah serangan ransomware melumpuhkan server layanan rumah sakit daerah sehingga data pasien tidak dapat diakses. Tim pengembang dalam negeri segera bergotong royong memulihkan cadangan terenkripsi dan memperkuat keamanan tanpa meminta tebusan. Dari perspektif Sistem Pertahanan dan Keamanan Rakyat Semesta (Sishankamrata), peran tim pengembang tersebut merupakan wujud menghadapi ancaman ...',
                'pembahasan' => 'Serangan siber pada infrastruktur vital publik dikategorikan sebagai ancaman non-militer (nirmiliter) berdimensi teknologi yang dihadapi melalui kesiapsiagaan komponen pendukung dan masyarakat.',
                'opsi' => [
                    ['A', 'Militer tradisional lintas perbatasan darat.', 0, 'Tidak melibatkan pengerahan angkatan bersenjata konvensional.'],
                    ['B', 'Non-militer berdimensi teknologi/siber terhadap layanan vital bangsa.', 5, 'Tepat: serangan terhadap server rumah sakit mengancam keselamatan publik melalui jalur nirmiliter siber.'],
                    ['C', 'Ideologi transnasional bersenjata.', 0, 'Kasus ini murni serangan digital pemerasan, bukan konflik ideologi bersenjata.'],
                    ['D', 'Politik luar negeri akibat sengketa diplomatik.', 0, 'Tidak disebutkan adanya hubungan diplomatik negara lain.'],
                    ['E', 'Sosial budaya karena perubahan pola konsumsi masyarakat.', 0, 'Tidak relevan dengan insiden peretasan ransomware.'],
                ],
            ],
            [
                'kode' => 'SKD24-SSH-TWK-05',
                'subtes' => 'TWK',
                'topik' => 'Bahasa Negara',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Simpulan logis dari dua wacana kebijakan yang saling berkaitan.',
                'pertanyaan' => 'Cermati dua pernyataan berikut: (1) Rasio keterisian tempat tidur rumah sakit di daerah kepulauan masih tinggi karena keterbatasan dokter spesialis tetap. (2) Program beasiswa spesialis daerah selama ini belum menyertakan skema retensi fasilitas tempat tinggal dan tunjangan kinerja yang kompetitif setelah masa studi selesai. Simpulan kebijakan yang paling padu dan akurat dari kedua pernyataan tersebut adalah ...',
                'pembahasan' => 'Simpulan paling padu mengaitkan akar masalah (ketiadaan retensi) dengan akibat langsungnya (kurangnya dokter spesialis tetap di kepulauan).',
                'opsi' => [
                    ['A', 'Seluruh rumah sakit di kota besar harus ditutup agar dokter pindah ke kepulauan.', 0, 'Kesimpulan ekstrem dan tidak didukung wacana.'],
                    ['B', 'Pembangunan gedung rumah sakit baru saja otomatis menyelesaikan masalah tenaga dokter.', 0, 'Tidak menjawab persoalan retensi dokter spesialis.'],
                    ['C', 'Pemberian beasiswa spesialis perlu diiringi skema retensi layak agar ketersediaan dokter tetap di daerah kepulauan meningkat.', 5, 'Tepat: menjembatani sebab di pernyataan (2) dan akibat di pernyataan (1) secara logis.'],
                    ['D', 'Program beasiswa spesialis terbukti sepenuhnya tidak bermanfaat bagi dunia kesehatan.', 0, 'Wacana tidak menyatakan gagal total, hanya kurang skema retensi.'],
                    ['E', 'Daerah kepulauan tidak membutuhkan dokter spesialis tetap selama layanan rujukan berjalan.', 0, 'Bertentangan dengan masalah yang diuraikan pada pernyataan (1).'],
                ],
            ],
            [
                'kode' => 'SKD25-SSH-TIU-01',
                'subtes' => 'TIU',
                'topik' => 'Silogisme Penalaran',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TIU Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => false,
                'catatan' => 'Silogisme 3 premis berantai dengan kuantor sebagian.',
                'pertanyaan' => 'Semua analis data menguasai statistik dasar. Semua yang menguasai statistik dasar wajib mengikuti pelatihan visualisasi. Sebagian pegawai biro perencanaan adalah analis data. Simpulan yang paling sah adalah ...',
                'pembahasan' => 'Rantai implikasi universal: Analis data → kuasai statistik dasar → wajib ikut pelatihan visualisasi. Karena sebagian pegawai biro perencanaan adalah analis data, maka sebagian pegawai biro perencanaan pasti wajib mengikuti pelatihan visualisasi.',
                'opsi' => [
                    ['A', 'Semua pegawai biro perencanaan adalah analis data.', 0, 'Premis hanya menyebut "sebagian".'],
                    ['B', 'Sebagian pegawai biro perencanaan tidak menguasai statistik dasar.', 0, 'Tidak bisa dipastikan; kata "sebagian" dalam logika formal tidak menjamin sisanya negatif.'],
                    ['C', 'Sebagian pegawai biro perencanaan wajib mengikuti pelatihan visualisasi.', 5, 'Tepat: kesimpulan langsung dari rantai dua premis universal dan satu premis partikular positif.'],
                    ['D', 'Semua peserta pelatihan visualisasi berasal dari biro perencanaan.', 0, 'Membalik relasi himpunan secara keliru.'],
                    ['E', 'Tidak ada pegawai biro perencanaan yang menguasai statistik dasar.', 0, 'Langsung bertentangan dengan premis ketiga.'],
                ],
            ],
            [
                'kode' => 'SKD25-SSH-TIU-02',
                'subtes' => 'TIU',
                'topik' => 'Penalaran Analitis',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TIU Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => false,
                'catatan' => 'Penjadwalan 5 hari kerja dengan 4 kendala saling terkait.',
                'pertanyaan' => 'Lima mata materi — P, Q, R, S, dan T — dijadwalkan tepat satu materi per hari dari Senin sampai Jumat dengan ketentuan: (1) Q harus dijadwalkan sebelum R; (2) P tepat satu hari sebelum S; (3) T dijadwalkan pada hari Rabu; (4) S tidak boleh dijadwalkan pada hari Jumat. Materi apakah yang pasti dijadwalkan pada hari Kamis?',
                'pembahasan' => 'T = Rabu (posisi 3). Pasangan berurutan (P, S) harus menempati dua hari berturutan selain Rabu, yaitu (Senin, Selasa) atau (Kamis, Jumat). Karena S tidak boleh Jumat, (P, S) WAJIB di (Senin, Selasa): Senin = P, Selasa = S. Tersisa Kamis dan Jumat untuk Q dan R. Karena Q sebelum R, maka Kamis = Q dan Jumat = R.',
                'opsi' => [
                    ['A', 'P', 0, 'P harus berada di hari Senin agar berpasangan dengan S di Selasa.'],
                    ['B', 'Q', 5, 'Tepat: susunan unik Senin=P, Selasa=S, Rabu=T, Kamis=Q, Jumat=R.'],
                    ['C', 'R', 0, 'R berada setelah Q sehingga menempati hari Jumat.'],
                    ['D', 'S', 0, 'S tidak boleh Jumat sehingga menempati hari Selasa.'],
                    ['E', 'T', 0, 'T sudah ditetapkan pada hari Rabu.'],
                ],
            ],
            [
                'kode' => 'SKD25-SSH-TIU-03',
                'subtes' => 'TIU',
                'topik' => 'Deret Angka',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TIU Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => false,
                'catatan' => 'Deret Fibonacci 3 suku berturutan (pola populer Mr.Bayu/TIU HOTS).',
                'pertanyaan' => 'Tentukan suku berikutnya pada deret: 1, 2, 3, 6, 11, 20, 37, ...',
                'pembahasan' => 'Ini adalah pola Fibonacci 3 suku (Tribonacci): setiap suku mulai suku ke-4 adalah jumlah 3 suku sebelumnya. 1+2+3=6; 2+3+6=11; 3+6+11=20; 6+11+20=37. Maka suku berikutnya = 11 + 20 + 37 = 68.',
                'opsi' => [
                    ['A', '57', 0, 'Hasil bila hanya menjumlah dua suku terakhir (20 + 37).'],
                    ['B', '62', 0, 'Kurang 6 dari jumlah tiga suku terakhir.'],
                    ['C', '66', 0, 'Salah penjumlahan satuan pada 11 + 20 + 37.'],
                    ['D', '68', 5, 'Tepat: 11 + 20 + 37 = 68.'],
                    ['E', '74', 0, 'Hasil bila mengalikan 37 × 2.'],
                ],
            ],
            [
                'kode' => 'SKD25-SSH-TIU-04',
                'subtes' => 'TIU',
                'topik' => 'Perbandingan Berbalik Nilai',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR SKD ASN 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Proyek terhenti di tengah jalan — wajib hitung tambahan pekerja.',
                'pertanyaan' => 'Sebuah proyek perbaikan jalan direncanakan selesai dalam 30 hari oleh 16 pekerja. Setelah bekerja 10 hari, proyek terpaksa dihentikan selama 4 hari karena cuaca buruk. Agar proyek tetap selesai tepat waktu sesuai jadwal awal, berapa tambahan pekerja yang diperlukan?',
                'pembahasan' => 'Sisa pekerjaan normal = 16 pekerja × (30 − 10) hari = 320 hari-orang. Sisa hari efektif = 30 − 10 − 4 = 16 hari. Total pekerja dibutuhkan = 320 ÷ 16 = 20 pekerja. Karena sudah ada 16 pekerja, maka TAMBAHAN pekerja = 20 − 16 = 4 pekerja.',
                'opsi' => [
                    ['A', '2 pekerja', 0, 'Kurang; hanya menghasilkan 18 pekerja untuk 16 hari.'],
                    ['B', '4 pekerja', 5, 'Tepat: 20 total pekerja − 16 pekerja awal = 4 tambahan pekerja.'],
                    ['C', '6 pekerja', 0, 'Kelebihan 2 pekerja dari kebutuhan tepat waktu.'],
                    ['D', '16 pekerja', 0, 'Ini adalah jumlah pekerja awal atau sisa hari efektif, bukan tambahan.'],
                    ['E', '20 pekerja', 0, 'Jebakan klasik: 20 adalah TOTAL pekerja, sedangkan yang ditanyakan adalah TAMBAHAN pekerja.'],
                ],
            ],
            [
                'kode' => 'SKD25-SSH-TIU-05',
                'subtes' => 'TIU',
                'topik' => 'Perbandingan Kuantitatif',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TIU Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => false,
                'catatan' => 'Jebakan pangkat ganjil/genap pada bilangan negatif pecahan.',
                'pertanyaan' => 'Diketahui −1 < x < 0. Nilai P = x² dan nilai Q = x³. Manakah pernyataan yang selalu benar?',
                'pembahasan' => 'Ambil contoh uji x = −1/2. Maka P = (−1/2)² = +1/4 (selalu positif). Q = (−1/2)³ = −1/8 (selalu negatif). Bilangan positif selalu lebih besar dari bilangan negatif, sehingga P > Q.',
                'opsi' => [
                    ['A', 'P > Q', 5, 'Tepat: untuk seluruh x negatif, x² selalu positif sedangkan x³ selalu negatif, jadi P > Q.'],
                    ['B', 'P < Q', 0, 'Jebakan jika mengira pangkat 3 selalu lebih besar daripada pangkat 2.'],
                    ['C', 'P = Q', 0, 'Hanya berlaku bila x = 0 atau x = 1, di luar rentang −1 < x < 0.'],
                    ['D', 'P + Q = 0', 0, 'Contoh x = −1/2 menghasilkan 1/4 − 1/8 = 1/8 ≠ 0.'],
                    ['E', 'Hubungan tidak dapat ditentukan', 0, 'Tanda positif dan negatifnya selalu konsisten di seluruh interval −1 < x < 0.'],
                ],
            ],
            [
                'kode' => 'SKD24-SSH-TKP-01',
                'subtes' => 'TKP',
                'topik' => 'Pelayanan Publik',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Seluruh opsi terdengar positif — uji ketajaman prioritas skor 5.',
                'pertanyaan' => 'Terjadi gangguan jaringan nasional selama dua jam sehingga loket pelayanan tidak dapat menerbitkan surat rekomendasi. Beberapa warga yang membutuhkan surat untuk jadwal keberangkatan besok pagi mulai gelisah. Seluruh tindakan berikut berniat baik; mana yang paling optimal?',
                'pembahasan' => 'Poin 5 memadukan komunikasi jujur + solusi sementara terverifikasi + sistem pencatatan prioritas agar warga tetap terlayani begitu sistem pulih.',
                'opsi' => [
                    ['A', 'Menyampaikan permohonan maaf dengan sopan dan meminta warga kembali memantau informasi besok pagi.', 1, 'Poin 1: sopan tetapi belum menawarkan solusi praktis untuk kebutuhan mendesak.'],
                    ['B', 'Meminta warga meninggalkan nomor telepon tanpa penjelasan perkiraan waktu penyelesaian.', 2, 'Poin 2: ada niat menghubungi kembali, namun kurang transparansi dan kepastian.'],
                    ['C', 'Menenangkan warga dengan membagikan air minum dan menjelaskan bahwa gangguan berasal dari pusat.', 3, 'Poin 3: empatik tetapi belum menyiapkan jalur penyelesaian berkas.'],
                    ['D', 'Mencatat berkas seluruh warga yang hadir agar mereka langsung diprioritaskan begitu jaringan kembali normal.', 4, 'Poin 4: sangat baik untuk efisiensi antrean setelah sistem pulih.'],
                    ['E', 'Menjelaskan kondisi secara transparan, mendata warga mendesak untuk diproses prioritas, serta menawarkan layanan pengambilan atau pengiriman surat elektronik resmi begitu sistem pulih.', 5, 'Poin 5: komunikasi empatik, solusi konkret, dan memudahkan warga secara tuntas.'],
                ],
            ],
            [
                'kode' => 'SKD24-SSH-TKP-02',
                'subtes' => 'TKP',
                'topik' => 'Profesionalisme',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Permintaan atasan mempercepat laporan dengan mengabaikan verifikasi.',
                'pertanyaan' => 'Atasan meminta Anda segera menandatangani draf laporan capaian proyek siang ini untuk bahan rapat mendadak, tetapi Anda menemukan selisih angka realisasi sebesar 8% yang belum sempat dicocokkan dengan kuitansi lapangan. Langkah paling profesional adalah ...',
                'pembahasan' => 'Profesionalisme & integritas data berarti tetap loyal membantu rapat pimpinan, namun tidak mengorbankan akurasi fakta yang dapat merugikan instansi.',
                'opsi' => [
                    ['A', 'Menandatangani laporan dulu agar atasan tidak terlambat rapat, lalu memperbaikinya diam-diam besok.', 1, 'Poin 1: berisiko menyajikan data keliru kepada forum pengambil keputusan.'],
                    ['B', 'Menolak menandatangani secara singkat dan menyarankan rapat ditunda sampai besok.', 2, 'Poin 2: menjaga akurasi namun kurang solutif membantu kebutuhan rapat.'],
                    ['C', 'Menghapus bagian tabel yang memiliki selisih sementara agar angka terlihat rapi.', 3, 'Poin 3: menghilangkan informasi penting tetap mengaburkan kondisi riil.'],
                    ['D', 'Melaporkan temuan selisih tersebut secara terbuka kepada atasan dan meminta waktu tambahan untuk verifikasi cepat.', 4, 'Poin 4: jujur dan bertanggung jawab terhadap kebenaran data.'],
                    ['E', 'Menyampaikan temuan selisih secara jelas kepada atasan, melampirkan catatan angka terverifikasi dan angka sementara yang diberi tanda penyesuaian, serta langsung menuntaskan pencocokan kuitansi hari ini.', 5, 'Poin 5: menjaga integritas data sekaligus solutif mendukung kelancaran rapat pimpinan.'],
                ],
            ],
            [
                'kode' => 'SKD24-SSH-TKP-03',
                'subtes' => 'TKP',
                'topik' => 'Anti-Radikalisme',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Keterlibatan rekan berprestasi dalam penyebaran narasi ekstremis terselubung.',
                'pertanyaan' => 'Seorang rekan kerja yang dikenal sangat rajin dan membantu tim belakangan rutin membagikan kutipan terselubung yang mempertanyakan dasar konstitusi negara kepada pegawai magang baru saat waktu istirahat. Sikap Anda yang paling tepat adalah ...',
                'pembahasan' => 'Soal Anti-Radikalisme HOTS menguji keberanian bertindak objektif meski pelakunya rekan dekat/berprestasi, dengan pendekatan persuasif terukur lalu eskalasi resmi.',
                'opsi' => [
                    ['A', 'Membela rekan tersebut karena kinerjanya sangat membantu target unit.', 1, 'Poin 1: mengabaikan ancaman ideologis hanya karena kinerja teknis.'],
                    ['B', 'Menghindari berinteraksi dengannya agar tidak ikut terbawa suasana.', 2, 'Poin 2: menyelamatkan diri sendiri tanpa melindungi pegawai baru dan nilai negara.'],
                    ['C', 'Mengajak pegawai baru untuk tidak terlalu memikirkan ucapan tersebut tanpa menegur rekan.', 3, 'Poin 3: mencegah dampak jangka pendek namun akar persoalan tetap berjalan.'],
                    ['D', 'Mengajak rekan berdiskusi empat mata secara tenang untuk meluruskan pemahaman sesuai nilai Pancasila dan kode etik ASN.', 4, 'Poin 4: langkah persuasif awal yang berani dan manusiawi.'],
                    ['E', 'Melakukan klarifikasi empat mata secara objektif, memastikan pegawai magang memahami netralitas konstitusi, dan melaporkan secara faktual ke atasan/unit pembinaan kepegawaian jika penyebaran tetap berlanjut.', 5, 'Poin 5: seimbang antara pencegahan dini, perlindungan pegawai baru, dan kepatuhan prosedur resmi.'],
                ],
            ],
            [
                'kode' => 'SKD24-SSH-TKP-04',
                'subtes' => 'TKP',
                'topik' => 'Teknologi Informasi & Komunikasi',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2025,
                'sumber' => 'Adaptasi Pola FR TKP Kedinasan 2025',
                'jenis' => 'kedinasan',
                'kedinasan_pool' => false,
                'catatan' => 'Pemanfaatan AI publik vs kerahasiaan data pribadi warga (UU PDP).',
                'pertanyaan' => 'Untuk mempercepat ringkasan ratusan pengaduan warga yang memuat nama lengkap, alamat, dan nomor kontak, seorang rekan mengusulkan menyalin seluruh isi spreadsheet tersebut ke layanan kecerdasan buatan publik gratis di internet. Sikap terbaik Anda adalah ...',
                'pembahasan' => 'Pemanfaatan teknologi modern wajib selaras dengan prinsip perlindungan data pribadi dan keamanan informasi instansi.',
                'opsi' => [
                    ['A', 'Langsung menyetujui dan mengunggah file utuh agar pekerjaan cepat selesai.', 1, 'Poin 1: melanggar kerahasiaan dan perlindungan data pribadi warga.'],
                    ['B', 'Melarang seluruh penggunaan teknologi modern dan kembali merangkum manual semuanya.', 2, 'Poin 2: aman secara data tetapi menolak mencari alternatif efisiensi yang aman.'],
                    ['C', 'Menghapus sebagian kolom nama saja namun tetap membiarkan alamat dan nomor telepon diunggah.', 3, 'Poin 3: data masih dapat diidentifikasi ulang (re-identifikasi).'],
                    ['D', 'Menyarankan rekan berkonsultasi ke tim TI sebelum mengunggah data apa pun ke layanan luar.', 4, 'Poin 4: berhati-hati dan menghargai tata kelola TI.'],
                    ['E', 'Menolak mengunggah data pribadi mentah, mengusulkan anonimisasi menyeluruh atau penggunaan perangkat analitik resmi/lokal yang disetujui tim TI agar efisiensi tetap tercapai tanpa melanggar privasi warga.', 5, 'Poin 5: memadukan inovasi efisiensi kerja dengan kepatuhan mutlak perlindungan data.'],
                ],
            ],
            [
                'kode' => 'SKD24-SSH-TKP-05',
                'subtes' => 'TKP',
                'topik' => 'Sosial Budaya',
                'level' => LevelKesulitanSoal::Susah,
                'tahun' => 2024,
                'sumber' => 'Adaptasi Pola FR TKP SKD 2024',
                'jenis' => 'cpns',
                'kedinasan_pool' => false,
                'catatan' => 'Menjembatani ketegangan tradisi lokal vs jadwal kegiatan lintas suku.',
                'pertanyaan' => 'Dalam rapat kepanitiaan acara pelayanan masyarakat tingkat kabupaten, muncul perdebatan halus antara dua kelompok pegawai mengenai pemilihan jadwal yang kebetulan beririsan dengan kegiatan keagamaan minoritas di wilayah tersebut. Sebagai koordinator acara, langkah paling inklusif adalah ...',
                'pembahasan' => 'Koordinator inklusif melindungi hak seluruh kelompok tanpa memandang jumlah mayoritas atau minoritas dan mencari titik temu operasional.',
                'opsi' => [
                    ['A', 'Memilih jadwal mayoritas melalui voting cepat agar perdebatan segera berakhir.', 1, 'Poin 1: mengesampingkan kebutuhan kelompok minoritas tanpa mencari solusi kompromi.'],
                    ['B', 'Menyerahkan keputusan seluruhnya kepada ketua instansi agar Anda bebas risiko.', 2, 'Poin 2: melempar tanggung jawab kepemimpinan inklusif.'],
                    ['C', 'Tetap memakai jadwal awal tetapi memberi izin tidak hadir bagi pegawai yang merayakan.', 3, 'Poin 3: menghargai pegawai namun mengabaikan partisipasi warga minoritas.'],
                    ['D', 'Menjadwalkan ulang acara ke hari lain yang disetujui seluruh anggota panitia.', 4, 'Poin 4: adil dan menghormati keberagaman.'],
                    ['E', 'Memfasilitasi dialog terbuka secara setara, mencari jadwal alternatif yang memungkinkan partisipasi maksimal seluruh warga dan panitia, serta mendokumentasikan kalender inklusif untuk acara mendatang.', 5, 'Poin 5: sangat inklusif, partisipatif, dan membangun standar sosial budaya jangka panjang.'],
                ],
            ],
        ];
    }
}
