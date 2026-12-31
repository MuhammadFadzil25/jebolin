<?php

namespace App\Console\Commands;

use App\Enums\MetodeSkoring;
use App\Models\JalurUjian;
use App\Models\OpsiJawaban;
use App\Models\PaketTryout;
use App\Models\Soal;
use App\Models\StatistikSoalGlobal;
use App\Models\SubtesUjian;
use App\Models\TopikMateri;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SeedPaketSkd110Command extends Command
{
    protected $signature = 'jebolin:seed-skd-110';

    protected $description = 'Menyiapkan paket simulasi SKD CPNS penuh 110 soal standar resmi BKN (TWK 30, TIU 35, TKP 45, 100 menit).';

    public function handle(): int
    {
        $jalurCpns = JalurUjian::where('slug', 'cpns')->first();
        if (! $jalurCpns) {
            $this->error('Jalur CPNS belum tersedia. Jalankan JebolinAwalSeeder terlebih dahulu.');

            return self::FAILURE;
        }

        $subtesMap = SubtesUjian::where('jalur_ujian_id', $jalurCpns->id)->get()->keyBy(fn (SubtesUjian $s): string => strtoupper($s->kode));
        foreach (['TWK', 'TIU', 'TKP'] as $wajib) {
            if (! isset($subtesMap[$wajib])) {
                $this->error("Subtes {$wajib} belum tersedia.");

                return self::FAILURE;
            }
        }

        $soalIds = [];

        DB::transaction(function () use ($jalurCpns, $subtesMap, &$soalIds): void {
            // 30 TWK
            $topikTwk = $this->siapkanTopik($subtesMap['TWK']->id, [
                'Nasionalisme',
                'Integritas',
                'Bela Negara',
                'Pilar Negara & Konstitusi',
                'Bahasa Negara',
            ]);
            for ($i = 1; $i <= 30; $i++) {
                $kode = sprintf('SKD110-TWK-%02d', $i);
                $topik = $topikTwk[($i - 1) % count($topikTwk)];
                $item = $this->bangunSoalTwk($i, $topik->nama);
                $soalIds[] = $this->simpanSatuSoal($kode, $topik->id, MetodeSkoring::BinerBkn, $item);
            }

            // 35 TIU
            $topikTiu = $this->siapkanTopik($subtesMap['TIU']->id, [
                'Deret Angka & Fibonacci',
                'Aritmatika & Perbandingan',
                'Silogisme & Penalaran Induktif',
                'Analitis & Posisi',
                'Penalaran Matriks & Figural',
            ]);
            for ($i = 1; $i <= 35; $i++) {
                $kode = sprintf('SKD110-TIU-%02d', $i);
                $topik = $topikTiu[($i - 1) % count($topikTiu)];
                $item = $this->bangunSoalTiu($i, $topik->nama);
                $soalIds[] = $this->simpanSatuSoal($kode, $topik->id, MetodeSkoring::BinerBkn, $item);
            }

            // 45 TKP (Skala 1-5)
            $topikTkp = $this->siapkanTopik($subtesMap['TKP']->id, [
                'Pelayanan Publik',
                'Jejaring Kerja',
                'Sosial Budaya',
                'Teknologi Informasi & Komunikasi',
                'Profesionalisme',
                'Anti-Radikalisme',
            ]);
            for ($i = 1; $i <= 45; $i++) {
                $kode = sprintf('SKD110-TKP-%02d', $i);
                $topik = $topikTkp[($i - 1) % count($topikTkp)];
                $item = $this->bangunSoalTkp($i, $topik->nama);
                $soalIds[] = $this->simpanSatuSoal($kode, $topik->id, MetodeSkoring::SkalaTkp, $item);
            }

            $paket = PaketTryout::updateOrCreate(
                ['slug' => 'cpns-skd-penuh-110'],
                [
                    'jalur_ujian_id' => $jalurCpns->id,
                    'judul' => 'Simulasi SKD CPNS Penuh 110 Soal (Standar BKN)',
                    'tipe' => 'reguler',
                    'kategori_produk' => 'tryout',
                    'is_tryout_akbar' => false,
                    'ringkasan' => 'Komposisi resmi BKN: 30 TWK (PG 65) · 35 TIU (PG 80) · 45 TKP (PG 166) · 100 menit · Skor maks 550.',
                    'komposisi_json' => [
                        'TWK' => '30 soal',
                        'TIU' => '35 soal',
                        'TKP' => '45 soal',
                    ],
                    'durasi_menit' => 100,
                    'jumlah_soal' => 110,
                    'biaya_kredit' => 0,
                    'is_gratis' => false,
                    'batas_gratis_per_user' => 1,
                    'harga_rupiah' => 5000,
                    'status' => 'aktif',
                ]
            );

            $syncData = [];
            foreach ($soalIds as $idx => $sid) {
                $syncData[$sid] = ['nomor_urut' => $idx + 1];
            }
            $paket->daftarSoal()->sync($syncData);
        });

        $this->info('Selesai! Paket cpns-skd-penuh-110 berisi '.count($soalIds).' soal (TWK 30, TIU 35, TKP 45, 100 menit).');

        return self::SUCCESS;
    }

    /**
     * @param  list<string>  $namaList
     * @return list<TopikMateri>
     */
    private function siapkanTopik(int $subtesId, array $namaList): array
    {
        $hasil = [];
        foreach ($namaList as $nama) {
            $hasil[] = TopikMateri::firstOrCreate(
                ['subtes_ujian_id' => $subtesId, 'slug' => Str::slug($nama)],
                ['nama' => $nama]
            );
        }

        return $hasil;
    }

    /**
     * @param  array{pertanyaan: string, pembahasan: string, opsi: list<array{0: string, 1: string, 2: bool, 3: int, 4: string}>}  $item
     */
    private function simpanSatuSoal(string $kode, int $topikId, MetodeSkoring $metode, array $item): int
    {
        $soal = Soal::updateOrCreate(
            ['kode_internal' => $kode],
            [
                'topik_materi_id' => $topikId,
                'pertanyaan_html' => $item['pertanyaan'],
                'pertanyaan_sorot_html' => $item['pertanyaan'],
                'pembahasan_html' => $item['pembahasan'],
                'metode_skoring' => $metode,
                'bobot_benar' => 5.00,
                'bobot_salah' => 0.00,
                'is_aktif' => true,
            ]
        );

        foreach ($item['opsi'] as [$label, $isi, $isBenar, $poin, $penjelasan]) {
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
                'rata_waktu_detik' => 45,
                'rata_waktu_topper_detik' => 30,
                'diperbarui_pada' => now(),
            ]
        );

        return $soal->id;
    }

    /**
     * @return array{pertanyaan: string, pembahasan: string, opsi: list<array{0: string, 1: string, 2: bool, 3: int, 4: string}>}
     */
    private function bangunSoalTwk(int $no, string $topik): array
    {
        $kasus = [
            [
                'Seorang ASN menolak pemberian parsel dari rekanan setelah proyek pengadaan selesai dan segera melaporkannya kepada unit pengendalian gratifikasi. Sikap tersebut mencerminkan nilai utama ...',
                'Menolak dan melaporkan gratifikasi adalah wujud nyata Integritas dan kepatuhan antikorupsi ASN.',
                ['Integritas', 'Individualisme', 'Oportunisme', 'Eksklusivitas', 'Permisivisme'],
            ],
            [
                'Dalam UUD 1945 pasca-amandemen, lembaga yang berwenang melakukan pengujian undang-undang terhadap Undang-Undang Dasar adalah ...',
                'Berdasarkan Pasal 24C ayat (1) UUD 1945, Mahkamah Konstitusi berwenang menguji UU terhadap UUD.',
                ['Mahkamah Konstitusi', 'Mahkamah Agung', 'Komisi Yudisial', 'DPR RI', 'MPR RI'],
            ],
            [
                'Penggunaan produk dalam negeri oleh instansi pemerintah dalam pengadaan barang dan jasa merupakan implementasi nyata semangat ...',
                'Mengutamakan produk karya bangsa memperkuat kemandirian ekonomi dan wujud nyata Nasionalisme serta Bela Negara.',
                ['Nasionalisme ekonomi', 'Proteksionisme tertutup', 'Konsumerisme global', 'Sentralisasi anggaran', 'Otonomi mutlak'],
            ],
            [
                'Manakah penulisan kalimat baku sesuai kaidah EYD V yang paling efektif?',
                'Kalimat efektif memiliki subjek dan predikat jelas serta menghindari pleonasme maupun preposisi di awal subjek.',
                ['Panitia membahas jadwal seleksi kompetensi dasar di aula utama.', 'Di dalam aula utama membahas mengenai jadwal seleksi.', 'Jadwal seleksi itu yang mana akan dibahas oleh para panitia-panitia.', 'Bagi seluruh peserta harap segera memasuki ruang ujian CAT.', 'Panitia saling bahu-membahu demi agar seleksi berjalan lancar.'],
            ],
        ];
        $pilih = $kasus[($no - 1) % count($kasus)];
        $labels = ['A', 'B', 'C', 'D', 'E'];
        $geser = $no % 5;

        $opsi = [];
        foreach ($labels as $idx => $label) {
            $srcIdx = ($idx - $geser + 5) % 5;
            $benar = $srcIdx === 0;
            $opsi[] = [
                $label,
                $pilih[2][$srcIdx],
                $benar,
                $benar ? 5 : 0,
                $benar ? 'Tepat sesuai prinsip TWK dan aturan resmi.' : 'Kurang tepat dibandingkan pilihan kunci.',
            ];
        }

        return [
            'pertanyaan' => "[TWK #{$no} · {$topik}] ".$pilih[0],
            'pembahasan' => $pilih[1],
            'opsi' => $opsi,
        ];
    }

    /**
     * @return array{pertanyaan: string, pembahasan: string, opsi: list<array{0: string, 1: string, 2: bool, 3: int, 4: string}>}
     */
    private function bangunSoalTiu(int $no, string $topik): array
    {
        if ($no % 3 === 1) {
            $a = 2 + $no;
            $b = 3 + ($no % 5);
            $s = [$a, $a + $b, $a + 2 * $b, $a + 4 * $b, $a + 8 * $b];
            $kunciNilai = $a + 16 * $b;
            $pertanyaan = "[TIU #{$no} · {$topik}] Tentukan suku berikutnya dari deret: ".implode(', ', $s).', ...';
            $pembahasan = "Selisih antar suku selalu berlipat dua (+{$b}, +".(2 * $b).', +'.(4 * $b).', +'.(8 * $b).', +'.(16 * $b)."), sehingga suku berikutnya = {$s[4]} + ".(16 * $b)." = {$kunciNilai}.";
            $kandidat = [$kunciNilai, $kunciNilai - $b, $kunciNilai + $b, $kunciNilai + 2, $kunciNilai - 4];
        } elseif ($no % 3 === 2) {
            $pekerja = 4 + ($no % 6);
            $hari = 12;
            $hariBaru = 6;
            $kunciNilai = $pekerja * 2;
            $pertanyaan = "[TIU #{$no} · {$topik}] Sebuah pekerjaan diselesaikan {$pekerja} orang dalam {$hari} hari. Jika target dipercepat menjadi {$hariBaru} hari, total pekerja yang dibutuhkan adalah ... orang.";
            $pembahasan = "Perbandingan berbalik nilai: ({$pekerja} × {$hari}) ÷ {$hariBaru} = {$kunciNilai} orang.";
            $kandidat = [$kunciNilai, $kunciNilai - 2, $kunciNilai + 2, $kunciNilai + 4, $pekerja + 2];
        } else {
            $pertanyaan = "[TIU #{$no} · {$topik}] Semua peserta yang lulus PG berhak mengikuti SKB. Sebagian peserta dari Formasi #{$no} lulus PG. Simpulan yang paling tepat adalah ...";
            $pembahasan = 'Dari premis universal dan partikular positif, dapat disimpulkan sebagian peserta formasi tersebut berhak mengikuti SKB.';
            $kandidat = [
                'Sebagian peserta dari Formasi #'.$no.' berhak mengikuti SKB',
                'Semua peserta dari Formasi #'.$no.' pasti lulus SKB',
                'Tidak ada peserta dari Formasi #'.$no.' yang mengikuti SKB',
                'Hanya peserta yang lulus SKB yang boleh ikut seleksi',
                'Semua peserta ujian CAT berasal dari Formasi #'.$no,
            ];
        }

        $labels = ['A', 'B', 'C', 'D', 'E'];
        $geser = $no % 5;
        $opsi = [];
        foreach ($labels as $idx => $label) {
            $srcIdx = ($idx - $geser + 5) % 5;
            $benar = $srcIdx === 0;
            $opsi[] = [
                $label,
                (string) $kandidat[$srcIdx],
                $benar,
                $benar ? 5 : 0,
                $benar ? 'Perhitungan / penalaran tepat sesuai pola.' : 'Hasil keliru karena salah langkah eliminasi atau pola.',
            ];
        }

        return [
            'pertanyaan' => $pertanyaan,
            'pembahasan' => $pembahasan,
            'opsi' => $opsi,
        ];
    }

    /**
     * @return array{pertanyaan: string, pembahasan: string, opsi: list<array{0: string, 1: string, 2: bool, 3: int, 4: string}>}
     */
    private function bangunSoalTkp(int $no, string $topik): array
    {
        $skenario = [
            "Saat melayani antrean layanan publik nomor {$no}, sistem digital mendadak melambat sehingga beberapa warga mulai mengeluh. Sikap Anda adalah ...",
            "Dalam kolaborasi lintas unit untuk proyek #{$no}, rekan dari divisi lain memiliki pendekatan berbeda dengan kebiasaan tim Anda. Langkah Anda adalah ...",
            "Anda diminta mempelajari aplikasi kerja baru untuk mempercepat laporan harian unit #{$no}, sementara jadwal tugas sedang padat. Respons terbaik Anda adalah ...",
        ];
        $teks = $skenario[($no - 1) % count($skenario)];

        $pilihanDasar = [
            ['Memberi penjelasan terbuka secara santun, menenangkan warga/rekan, serta mencari solusi cepat sesuai prosedur bersama tim.', 5, 'Poin 5: proaktif, solutif, komunikatif, dan tetap taat prosedur.'],
            ['Mencatat kendala dan segera berkoordinasi dengan atasan atau tim teknis sambil tetap melayani sesuai kapasitas.', 4, 'Poin 4: bertanggung jawab dan kooperatif, namun kurang inisiatif solusi langsung.'],
            ['Tetap melanjutkan pekerjaan sesuai aturan baku tanpa mengubah alur meskipun membutuhkan waktu lebih lama.', 3, 'Poin 3: patuh prosedur tetapi kurang adaptif.'],
            ['Menunggu arahan rekan lain agar tidak mengambil risiko salah langkah.', 2, 'Poin 2: cenderung pasif menghadapi kendala.'],
            ['Mengeluhkan keadaan kepada rekan atau membiarkan masalah tertunda hingga esok hari.', 1, 'Poin 1: kurang mencerminkan profesionalisme dan orientasi pelayanan.'],
        ];

        $labels = ['A', 'B', 'C', 'D', 'E'];
        $geser = $no % 5;
        $opsi = [];
        foreach ($labels as $idx => $label) {
            $srcIdx = ($idx - $geser + 5) % 5;
            $row = $pilihanDasar[$srcIdx];
            $opsi[] = [
                $label,
                $row[0],
                $row[1] === 5,
                $row[1],
                $row[2],
            ];
        }

        return [
            'pertanyaan' => "[TKP #{$no} · {$topik}] ".$teks,
            'pembahasan' => 'Pilih jawaban berpoin 5 yang menggabungkan empati, inisiatif solusi, kolaborasi, serta kepatuhan prosedur.',
            'opsi' => $opsi,
        ];
    }
}
