<?php

namespace App\Console\Commands;

use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Services\Formasi\ParserJenjangFormasiService;
use App\Services\Formasi\ParserWilayahFormasiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class ImporFormasiSscasnJsonCommand extends Command
{
    protected $signature = 'jebolin:import-sscasn-json
        {--dir=database/data/sscasn_2026 : Direktori berisi file seleksi_*.json}
        {--nonaktifkan-lama : Nonaktifkan formasi contoh CPNS/PPPK lama yang bukan dari sscasn_2026}';

    protected $description = 'Impor massal seluruh dataset formasi resmi SSCASN 2026 dari file JSON lokal ke database.';

    public function handle(ParserWilayahFormasiService $parserWilayah, ParserJenjangFormasiService $parserJenjang): int
    {
        ini_set('memory_limit', '768M');

        $dirArg = (string) $this->option('dir');
        $dir = str_starts_with($dirArg, '/') ? $dirArg : base_path($dirArg);

        if (! File::isDirectory($dir)) {
            $this->error("Direktori dataset tidak ditemukan: {$dir}");

            return self::FAILURE;
        }

        $files = collect(File::files($dir))
            ->filter(fn ($f): bool => str_starts_with($f->getFilename(), 'seleksi_') && $f->getExtension() === 'json')
            ->sortBy(fn ($f): string => $f->getFilename())
            ->values();

        if ($files->isEmpty()) {
            $this->error("Tidak ada file seleksi_*.json di {$dir}");

            return self::FAILURE;
        }

        $jalurCpnsId = JalurUjian::where('slug', 'cpns')->value('id');
        $jalurPppkId = JalurUjian::where('slug', 'pppk')->value('id') ?? $jalurCpnsId;

        if (! $jalurCpnsId) {
            $this->error('Jalur CPNS belum tersedia di database. Jalankan seeder awal terlebih dahulu.');

            return self::FAILURE;
        }

        $totalDiimpor = 0;
        $now = now();

        $updateCols = [
            'jalur_ujian_id',
            'event_id',
            'nama_event',
            'jenis_pengadaan',
            'jenis_formasi',
            'jabatan_kode',
            'nama_instansi',
            'nama_jabatan',
            'group_pendidikan',
            'jenjang_kode',
            'kualifikasi_pendidikan',
            'lokasi_penempatan',
            'provinsi',
            'kabupaten_kota',
            'region',
            'is_disabilitas',
            'kuota',
            'usia_min',
            'usia_max',
            'gaji_min',
            'gaji_max',
            'jobdesc',
            'is_butuh_str',
            'persyaratan_json',
            'sumber_data',
            'is_aktif',
            'updated_at',
        ];

        foreach ($files as $file) {
            $this->info("Memproses {$file->getFilename()}...");
            $raw = File::get($file->getPathname());
            $rows = json_decode($raw, true);
            unset($raw);

            if (! is_array($rows)) {
                $this->warn("Melewati {$file->getFilename()}: format JSON tidak valid.");

                continue;
            }

            // Sebagian file mungkin berformat { data: [...] }
            if (isset($rows['data']) && is_array($rows['data'])) {
                $rows = $rows['data'];
            }

            $batch = [];
            $countFile = 0;

            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $kode = trim((string) ($row['id'] ?? ''));
                $instansi = trim((string) ($row['instansi'] ?? ''));
                $jabatan = trim((string) ($row['nama_jabatan'] ?? ''));

                if ($kode === '' || $instansi === '' || $jabatan === '') {
                    continue;
                }

                $jenisPengadaan = trim((string) ($row['jenis_pengadaan'] ?? 'CPNS'));
                $jalurId = str_contains(strtoupper($jenisPengadaan), 'PPPK') ? $jalurPppkId : $jalurCpnsId;

                $namaPend = isset($row['nama_pendidikan']) && trim((string) $row['nama_pendidikan']) !== ''
                    ? trim((string) $row['nama_pendidikan'])
                    : null;
                $groupPend = isset($row['group_pendidikan']) && trim((string) $row['group_pendidikan']) !== ''
                    ? mb_substr(trim((string) $row['group_pendidikan']), 0, 255)
                    : null;

                $kualifikasi = $namaPend ?? $groupPend ?? 'Sesuai ketentuan instansi';
                $lokasi = isset($row['lokasi_formasi']) && trim((string) $row['lokasi_formasi']) !== ''
                    ? trim((string) $row['lokasi_formasi'])
                    : 'Indonesia';
                $geo = $parserWilayah->parse($lokasi, $instansi);
                $jenjangKode = $parserJenjang->parse($groupPend, $kualifikasi);

                $persyaratanBersih = [];
                if (isset($row['persyaratan']) && is_array($row['persyaratan'])) {
                    foreach ($row['persyaratan'] as $p) {
                        if (! is_array($p)) {
                            continue;
                        }
                        $namaSyarat = trim((string) ($p['nama'] ?? ''));
                        if ($namaSyarat === '') {
                            continue;
                        }
                        $persyaratanBersih[] = [
                            'nama' => $namaSyarat,
                            'wajib' => (int) ($p['mandatory'] ?? 1) === 1,
                        ];
                    }
                }

                $gajiMin = is_numeric($row['penghasilan_min'] ?? null) && (int) $row['penghasilan_min'] > 0
                    ? (int) $row['penghasilan_min']
                    : null;
                $gajiMax = is_numeric($row['penghasilan_max'] ?? null) && (int) $row['penghasilan_max'] > 0
                    ? (int) $row['penghasilan_max']
                    : null;

                $usiaMin = is_numeric($row['usia_min'] ?? null) && (int) $row['usia_min'] > 0
                    ? (int) $row['usia_min']
                    : null;
                $usiaMax = is_numeric($row['usia_max'] ?? null) && (int) $row['usia_max'] > 0
                    ? (int) $row['usia_max']
                    : null;

                $jobdesc = isset($row['jobdesc']) && trim((string) $row['jobdesc']) !== ''
                    ? trim((string) $row['jobdesc'])
                    : null;

                $batch[] = [
                    'jalur_ujian_id' => $jalurId,
                    'kode_eksternal' => mb_substr($kode, 0, 64),
                    'event_id' => isset($row['event_id']) ? mb_substr((string) $row['event_id'], 0, 64) : null,
                    'nama_event' => isset($row['nama_event']) ? mb_substr((string) $row['nama_event'], 0, 180) : null,
                    'jenis_pengadaan' => mb_substr($jenisPengadaan, 0, 60),
                    'jenis_formasi' => mb_substr(trim((string) ($row['jenis_formasi'] ?? 'UMUM')), 0, 100),
                    'jabatan_kode' => isset($row['jabatan_kode']) ? mb_substr((string) $row['jabatan_kode'], 0, 50) : null,
                    'nama_instansi' => mb_substr($instansi, 0, 220),
                    'nama_jabatan' => mb_substr($jabatan, 0, 255),
                    'group_pendidikan' => $groupPend,
                    'jenjang_kode' => $jenjangKode,
                    'kualifikasi_pendidikan' => $kualifikasi,
                    'lokasi_penempatan' => $lokasi,
                    'provinsi' => $geo['provinsi'],
                    'kabupaten_kota' => $geo['kabupaten_kota'],
                    'region' => $geo['region'],
                    'is_disabilitas' => (string) ($row['is_disabilitas'] ?? '0') === '1',
                    'kuota' => max(1, (int) ($row['jumlah'] ?? 1)),
                    'usia_min' => $usiaMin,
                    'usia_max' => $usiaMax,
                    'gaji_min' => $gajiMin,
                    'gaji_max' => $gajiMax,
                    'jobdesc' => $jobdesc,
                    'is_butuh_str' => (bool) ($row['is_butuh_str'] ?? false),
                    'persyaratan_json' => json_encode($persyaratanBersih, JSON_UNESCAPED_UNICODE),
                    'skor_aman_estimasi' => $jalurId === $jalurCpnsId ? 385.00 : 420.00,
                    'sumber_data' => 'sscasn_2026',
                    'is_aktif' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                if (count($batch) >= 500) {
                    DB::table('formasi_seleksi')->upsert($batch, ['kode_eksternal'], $updateCols);
                    $countFile += count($batch);
                    $batch = [];
                }
            }

            if ($batch !== []) {
                DB::table('formasi_seleksi')->upsert($batch, ['kode_eksternal'], $updateCols);
                $countFile += count($batch);
            }

            unset($rows);
            $totalDiimpor += $countFile;
            $this->line("  -> {$countFile} formasi di-upsert.");
        }

        if ($this->option('nonaktifkan-lama')) {
            $nonaktif = FormasiSeleksi::query()
                ->whereIn('jalur_ujian_id', [$jalurCpnsId, $jalurPppkId])
                ->where('sumber_data', '!=', 'sscasn_2026')
                ->update(['is_aktif' => false]);

            $this->info("Formasi sampel lama dinonaktifkan: {$nonaktif} baris.");
        }

        Cache::flush();
        if (array_key_exists('jebolin:warm-cache', Artisan::all())) {
            $this->call('jebolin:warm-cache');
        }
        $this->info("Selesai! Total {$totalDiimpor} formasi SSCASN 2026 berhasil diimpor.");

        return self::SUCCESS;
    }
}
