<?php

namespace App\Console\Commands;

use App\Services\Formasi\SscasnFormasiProvider;
use Illuminate\Console\Command;

class SinkronFormasiSscasnCommand extends Command
{
    protected $signature = 'jebolin:sync-sscasn
        {--tahun= : Tahun pengadaan SSCASN}
        {--pendidikan= : Kode referensi pendidikan SSCASN}
        {--limit=50 : Maksimal data formasi yang diambil}';

    protected $description = 'Sinkronisasi data formasi CPNS langsung dari endpoint publik API SSCASN BKN.';

    public function handle(SscasnFormasiProvider $sscasnProvider): int
    {
        $tahun = $this->option('tahun') ?: (string) config('jebolin.sscasn_tahun', '2024');
        config(['jebolin.sscasn_tahun' => $tahun]);

        $pendidikan = $this->option('pendidikan') ? (string) $this->option('pendidikan') : null;
        $limit = max(1, min(200, (int) $this->option('limit')));

        $this->info("Mengambil formasi SSCASN tahun {$tahun} (limit {$limit})...");

        $hasil = $sscasnProvider->cariDariApiSscasn(null, $limit, $pendidikan);

        if ($hasil === []) {
            $this->warn('API SSCASN tidak mengembalikan data saat ini (di luar jadwal pembukaan atau akses dibatasi). Data tersinkron lokal tetap aktif.');

            return self::SUCCESS;
        }

        $this->info('Berhasil menyinkronkan '.count($hasil).' formasi dari API SSCASN.');

        return self::SUCCESS;
    }
}
