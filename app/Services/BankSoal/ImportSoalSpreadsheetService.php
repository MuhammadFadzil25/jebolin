<?php

namespace App\Services\BankSoal;

use App\Enums\LevelKesulitanSoal;
use App\Enums\MetodeSkoring;
use App\Enums\StatusArsipSoal;
use App\Helpers\SanitizerHtmlSoal;
use App\Models\OpsiJawaban;
use App\Models\PaketTryout;
use App\Models\Soal;
use App\Models\StatistikSoalGlobal;
use App\Models\SubtesUjian;
use App\Models\TopikMateri;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class ImportSoalSpreadsheetService
{
    /**
     * @return list<string>
     */
    public static function kolomWajib(): array
    {
        return [
            'subtes_kode',
            'topik',
            'kode_internal',
            'metode_skoring',
            'pertanyaan',
            'opsi_a', 'opsi_b', 'opsi_c', 'opsi_d', 'opsi_e',
            'kunci',
            'poin_a', 'poin_b', 'poin_c', 'poin_d', 'poin_e',
            'penjelasan_a', 'penjelasan_b', 'penjelasan_c', 'penjelasan_d', 'penjelasan_e',
            'pembahasan',
            'level_kesulitan',
            'tahun_referensi',
            'sumber_referensi',
            'jenis_ujian_referensi',
            'status_arsip',
            'catatan_kurasi',
        ];
    }

    public function buatTemplateCsv(): string
    {
        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return '';
        }

        fwrite($handle, "\xEF\xBB\xBF");
        fputcsv($handle, self::kolomWajib());
        fputcsv($handle, [
            'TWK',
            'Pilar Negara',
            'TWK-IMP-001',
            'biner_bkn',
            'Sikap mengutamakan musyawarah untuk mufakat merupakan pengamalan Pancasila sila ke-...',
            'Pertama', 'Kedua', 'Ketiga', 'Keempat', 'Kelima',
            'D',
            '0', '0', '0', '5', '0',
            'Berkaitan dengan ketuhanan.', 'Berkaitan dengan kemanusiaan.', 'Berkaitan dengan persatuan.', 'Tepat: sila ke-4 mengatur musyawarah.', 'Berkaitan dengan keadilan sosial.',
            'Sila ke-4 menegaskan kerakyatan yang dipimpin oleh hikmat kebijaksanaan dalam permusyawaratan/perwakilan.',
            'mudah',
            '2024',
            'Adaptasi Pola FR SKD ASN 2024',
            'cpns',
            'aktif',
            'Contoh soal dasar pilar negara.',
        ]);
        fputcsv($handle, [
            'TKP',
            'Pelayanan Publik',
            'TKP-IMP-001',
            'skala_tkp',
            'Saat antrean layanan membeludak menjelang jam tutup loket, sikap Anda adalah...',
            'Menutup loket tepat waktu tanpa penjelasan',
            'Menyarankan warga datang besok saja',
            'Melayani yang sudah mengambil nomor antrean hingga selesai dengan tertib',
            'Melayani secepatnya tanpa memeriksa kelengkapan berkas',
            'Meminta rekan menggantikan seluruh antrean',
            'C',
            '1', '2', '5', '3', '2',
            'Mengabaikan pelayanan.', 'Kurang berorientasi solusi.', 'Skor tertinggi: tetap ramah & tuntas.', 'Berisiko salah administrasi.', 'Melempar tanggung jawab.',
            'Orientasi pelayanan publik menempatkan penyelesaian antrean warga yang sudah hadir secara tertib dan ramah sebagai prioritas.',
            'menengah',
            '2025',
            'Adaptasi Pola FR TKP Kedinasan 2025',
            'kedinasan',
            'aktif',
            'Contoh soal dilema pelayanan publik.',
        ]);

        rewind($handle);
        $isi = (string) stream_get_contents($handle);
        fclose($handle);

        return $isi;
    }

    /**
     * @return array{berhasil: int, dilewati: int, galat: list<string>}
     */
    public function import(UploadedFile $file, ?PaketTryout $paket = null): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        $baris = match ($ext) {
            'csv', 'txt' => $this->bacaCsv($file->getRealPath() ?: ''),
            'xlsx' => $this->bacaXlsx($file->getRealPath() ?: ''),
            default => throw new RuntimeException('Format file harus .csv atau .xlsx.'),
        };

        if (count($baris) < 2) {
            throw new RuntimeException('File tidak memiliki baris data soal (minimal 1 baris header + 1 baris soal).');
        }

        $header = array_map(
            fn (mixed $h): string => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))),
            $baris[0]
        );

        $subtesMap = SubtesUjian::query()
            ->get()
            ->keyBy(fn (SubtesUjian $s): string => strtoupper(trim($s->kode)));

        $berhasil = 0;
        $dilewati = 0;
        $galat = [];

        $maxUrutan = $paket ? (int) ($paket->daftarSoal()->max('paket_soal.nomor_urut') ?? 0) : 0;

        for ($i = 1; $i < count($baris); $i++) {
            $rowRaw = $baris[$i];
            if ($rowRaw === [] || implode('', array_map('strval', $rowRaw)) === '') {
                continue;
            }

            $assoc = [];
            foreach ($header as $idx => $namaKolom) {
                $assoc[$namaKolom] = trim((string) ($rowRaw[$idx] ?? ''));
            }

            $barisNo = $i + 1;
            $pertanyaan = $assoc['pertanyaan'] ?? '';
            $subtesKode = strtoupper($assoc['subtes_kode'] ?? '');

            if ($pertanyaan === '' || $subtesKode === '') {
                $dilewati++;
                $galat[] = "Baris {$barisNo}: subtes_kode atau pertanyaan kosong.";

                continue;
            }

            $subtes = $subtesMap->get($subtesKode);
            if (! $subtes) {
                $dilewati++;
                $galat[] = "Baris {$barisNo}: subtes '{$subtesKode}' tidak ditemukan.";

                continue;
            }

            $kunci = strtoupper($assoc['kunci'] ?? 'A');
            if (! in_array($kunci, ['A', 'B', 'C', 'D', 'E'], true)) {
                $kunci = 'A';
            }

            $metodeRaw = strtolower($assoc['metode_skoring'] ?? '');
            $isTkp = $metodeRaw === 'skala_tkp' || $metodeRaw === 'tkp' || $subtesKode === 'TKP';
            $metode = $isTkp ? MetodeSkoring::SkalaTkp : MetodeSkoring::BinerBkn;

            try {
                DB::transaction(function () use ($assoc, $subtes, $pertanyaan, $kunci, $metode, $isTkp, $paket, &$maxUrutan): void {
                    $namaTopik = $assoc['topik'] !== '' ? $assoc['topik'] : 'Umum';
                    $topik = TopikMateri::firstOrCreate(
                        [
                            'subtes_ujian_id' => $subtes->id,
                            'slug' => Str::slug($subtes->kode.'-'.$namaTopik),
                        ],
                        [
                            'nama' => $namaTopik,
                        ]
                    );

                    $kode = $assoc['kode_internal'] !== '' ? $assoc['kode_internal'] : 'IMP-'.strtoupper(Str::random(7));
                    $kodeUnik = Soal::where('kode_internal', $kode)->exists()
                        ? $kode.'-'.strtoupper(Str::random(3))
                        : $kode;

                    $pembahasan = ($assoc['pembahasan'] ?? '') !== '' ? SanitizerHtmlSoal::bersihkan($assoc['pembahasan']) : 'Pembahasan belum dilengkapi.';
                    $pertanyaanBersih = SanitizerHtmlSoal::bersihkan($pertanyaan);

                    $levelRaw = strtolower(trim($assoc['level_kesulitan'] ?? ''));
                    $level = LevelKesulitanSoal::tryFrom($levelRaw) ?? LevelKesulitanSoal::Menengah;

                    $statusRaw = strtolower(trim($assoc['status_arsip'] ?? ''));
                    $statusArsip = StatusArsipSoal::tryFrom($statusRaw) ?? StatusArsipSoal::Aktif;

                    $tahunRaw = trim($assoc['tahun_referensi'] ?? '');
                    $tahunReferensi = (is_numeric($tahunRaw) && (int) $tahunRaw >= 2018 && (int) $tahunRaw <= 2030)
                        ? (int) $tahunRaw
                        : null;

                    $sumberReferensi = trim($assoc['sumber_referensi'] ?? '');
                    $sumberReferensi = $sumberReferensi !== '' ? mb_substr($sumberReferensi, 0, 120) : null;

                    $jenisRaw = strtolower(trim($assoc['jenis_ujian_referensi'] ?? ''));
                    $jenisValid = ['cpns', 'kedinasan', 'bumn', 'pppk', 'utbk', 'umum'];
                    $jenisReferensi = in_array($jenisRaw, $jenisValid, true) ? $jenisRaw : null;

                    $catatanKurasi = trim($assoc['catatan_kurasi'] ?? '');
                    $catatanKurasi = $catatanKurasi !== '' ? mb_substr($catatanKurasi, 0, 500) : null;

                    $isArsip = $statusArsip === StatusArsipSoal::Arsip;

                    $soal = Soal::create([
                        'topik_materi_id' => $topik->id,
                        'kode_internal' => $kodeUnik,
                        'pertanyaan_html' => $pertanyaanBersih,
                        'pertanyaan_sorot_html' => $pertanyaanBersih,
                        'pembahasan_html' => $pembahasan,
                        'metode_skoring' => $metode,
                        'bobot_benar' => 5.00,
                        'bobot_salah' => 0.00,
                        'level_kesulitan' => $level,
                        'tahun_referensi' => $tahunReferensi,
                        'sumber_referensi' => $sumberReferensi,
                        'jenis_ujian_referensi' => $jenisReferensi,
                        'status_arsip' => $statusArsip,
                        'diarsipkan_pada' => $isArsip ? now() : null,
                        'catatan_kurasi' => $catatanKurasi,
                        'is_aktif' => ! $isArsip,
                    ]);

                    foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
                        $lower = strtolower($label);
                        $isiOpsi = SanitizerHtmlSoal::bersihkan(trim((string) ($assoc['opsi_'.$lower] ?? '')));
                        if ($isiOpsi === '') {
                            $isiOpsi = "Opsi {$label}";
                        }

                        $poinInput = $assoc['poin_'.$lower] ?? '';
                        if ($isTkp) {
                            $poin = is_numeric($poinInput) ? max(1, min(5, (int) $poinInput)) : ($label === $kunci ? 5 : 1);
                            $isBenar = $poin === 5 || $label === $kunci;
                        } else {
                            $isBenar = $label === $kunci;
                            $poin = $isBenar ? 5 : 0;
                        }

                        $penjelasan = trim((string) ($assoc['penjelasan_'.$lower] ?? ''));

                        OpsiJawaban::create([
                            'soal_id' => $soal->id,
                            'label' => $label,
                            'isi_html' => $isiOpsi,
                            'is_benar' => $isBenar,
                            'poin_opsi' => $poin,
                            'penjelasan_opsi' => $penjelasan !== '' ? $penjelasan : null,
                        ]);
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

                    if ($paket !== null) {
                        $maxUrutan++;
                        $paket->daftarSoal()->syncWithoutDetaching([$soal->id => ['nomor_urut' => $maxUrutan]]);
                    }
                });

                $berhasil++;
            } catch (\Throwable $e) {
                $dilewati++;
                $galat[] = "Baris {$barisNo}: gagal menyimpan ({$e->getMessage()}).";
            }
        }

        return [
            'berhasil' => $berhasil,
            'dilewati' => $dilewati,
            'galat' => array_slice($galat, 0, 15),
        ];
    }

    /**
     * @return list<list<string>>
     */
    private function bacaCsv(string $path): array
    {
        $konten = (string) file_get_contents($path);
        $konten = (string) preg_replace('/^\xEF\xBB\xBF/', '', $konten);
        $barisPertama = strtok($konten, "\r\n") ?: '';
        $delimiter = substr_count($barisPertama, ';') > substr_count($barisPertama, ',') ? ';' : ',';

        $handle = fopen('php://temp', 'r+');
        if ($handle === false) {
            return [];
        }
        fwrite($handle, $konten);
        rewind($handle);

        $rows = [];
        while (($data = fgetcsv($handle, 0, $delimiter)) !== false) {
            $rows[] = array_map(fn ($v): string => trim((string) $v), $data);
        }
        fclose($handle);

        return $rows;
    }

    /**
     * Baca file .xlsx native dengan ZipArchive + SimpleXML (tanpa dependensi eksternal).
     *
     * @return list<list<string>>
     */
    private function bacaXlsx(string $path): array
    {
        if (! class_exists(ZipArchive::class)) {
            throw new RuntimeException('Ekstensi PHP ZipArchive tidak tersedia untuk membaca .xlsx. Gunakan format .csv.');
        }

        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('File .xlsx tidak dapat dibuka atau rusak.');
        }

        $sharedStrings = [];
        $sharedXmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXmlStr !== false) {
            $sharedXml = simplexml_load_string($sharedXmlStr, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
            if ($sharedXml instanceof SimpleXMLElement) {
                foreach ($sharedXml->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $gabung = '';
                        foreach ($si->r as $run) {
                            $gabung .= (string) ($run->t ?? '');
                        }
                        $sharedStrings[] = $gabung;
                    }
                }
            }
        }

        $sheetStr = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetStr === false) {
            throw new RuntimeException('Worksheet pertama (sheet1.xml) tidak ditemukan di dalam file .xlsx.');
        }

        $sheetXml = simplexml_load_string($sheetStr, SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        if (! ($sheetXml instanceof SimpleXMLElement) || ! isset($sheetXml->sheetData)) {
            return [];
        }

        $rows = [];
        foreach ($sheetXml->sheetData->row as $row) {
            $rowValues = [];
            foreach ($row->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colLetters = (string) preg_replace('/[0-9]+/', '', $ref);
                $colIdx = $this->hurufKolomKeIndeks($colLetters);
                $tipe = (string) ($cell['t'] ?? '');

                $nilai = '';
                if ($tipe === 's') {
                    $strIdx = (int) ($cell->v ?? 0);
                    $nilai = $sharedStrings[$strIdx] ?? '';
                } elseif ($tipe === 'inlineStr') {
                    $nilai = (string) ($cell->is->t ?? '');
                } else {
                    $nilai = (string) ($cell->v ?? '');
                }

                while (count($rowValues) < $colIdx) {
                    $rowValues[] = '';
                }
                $rowValues[$colIdx] = trim($nilai);
            }
            $rows[] = $rowValues;
        }

        return $rows;
    }

    private function hurufKolomKeIndeks(string $letters): int
    {
        $letters = strtoupper($letters);
        $indeks = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $indeks = ($indeks * 26) + (ord($letters[$i]) - 64);
        }

        return max(0, $indeks - 1);
    }
}
