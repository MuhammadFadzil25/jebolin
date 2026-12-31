<?php

namespace App\Console\Commands;

use App\Models\PaketTryout;
use App\Models\Soal;
use Database\Seeders\SoalReferensiSkdSeeder;
use Illuminate\Console\Command;

class SeedSoalReferensiSkdCommand extends Command
{
    protected $signature = 'jebolin:seed-soal-referensi-skd';

    protected $description = 'Isi 45 soal orisinal terkalibrasi (Mudah, Menengah, Susah HOTS) berpola FR SKD 2024 & Kedinasan 2025 untuk paket gratis';

    public function handle(SoalReferensiSkdSeeder $seeder): int
    {
        $seeder->run();

        $stat = Soal::query()
            ->where('kode_internal', 'like', 'SKD2%')
            ->selectRaw('level_kesulitan, COUNT(*) as total')
            ->groupBy('level_kesulitan')
            ->pluck('total', 'level_kesulitan');

        $this->info('Seeder soal referensi SKD selesai dijalankan:');
        $this->line('  - Mudah (cpns-gratis-1): '.(int) ($stat['mudah'] ?? 0).' soal');
        $this->line('  - Menengah (cpns-gratis-2): '.(int) ($stat['menengah'] ?? 0).' soal');
        $this->line('  - Susah HOTS (cpns-gratis-3): '.(int) ($stat['susah'] ?? 0).' soal');

        $kedinasan = PaketTryout::where('slug', 'kedinasan-gratis-1')->withCount('daftarSoal')->first();
        if ($kedinasan) {
            $this->line('  - kedinasan-gratis-1: '.$kedinasan->daftar_soal_count.' soal');
        }

        return self::SUCCESS;
    }
}
