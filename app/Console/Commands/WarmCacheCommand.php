<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\FormasiApiController;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Services\Formasi\LocalFormasiProvider;
use Illuminate\Console\Command;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class WarmCacheCommand extends Command
{
    protected $signature = 'jebolin:warm-cache';

    protected $description = 'Memanaskan Redis cache metadata, sebaran kuota, dan statistik formasi agar respons instan di production.';

    public function handle(LocalFormasiProvider $localProvider, FormasiApiController $apiController): int
    {
        $t0 = microtime(true);

        Cache::forget('jebolin:jalur_id_map:v1');
        $jalurMap = $localProvider->ambilPetaJalurId();
        $this->line('  -> jalur_id_map: '.count($jalurMap).' jalur');

        $daftarSlug = array_merge(array_keys($jalurMap), ['semua']);
        foreach ($daftarSlug as $slug) {
            $ts = microtime(true);
            Cache::forget("jebolin:formasi_meta:v3:{$slug}");
            $meta = $apiController->ambilMetaTercache($slug === 'semua' ? null : $slug);
            $ms = round((microtime(true) - $ts) * 1000, 1);
            $this->line("  -> formasi_meta:{$slug} ({$meta['total_formasi']} formasi) [{$ms} ms]");

            if ($slug !== 'semua') {
                $ts2 = microtime(true);
                Cache::forget("jebolin:formasi_sebaran:v3:{$slug}");
                Cache::forget("jebolin:formasi_sebaran:v4:{$slug}");
                $apiController->sebaran(Request::create('/api/v1/formasi/sebaran', 'GET', ['jalur' => $slug]));
                $ms2 = round((microtime(true) - $ts2) * 1000, 1);
                $this->line("  -> formasi_sebaran:{$slug} [{$ms2} ms]");
            }
        }

        Cache::forget('jebolin:beranda_formasi_stat:v1');
        Cache::remember('jebolin:beranda_formasi_stat:v1', now()->addHours(12), function (): array {
            $contoh = FormasiSeleksi::query()
                ->where('is_aktif', true)
                ->where('sumber_data', 'sscasn_2026')
                ->orderByDesc('kuota')
                ->first(['id'])
                ?? FormasiSeleksi::query()->where('is_aktif', true)->orderByDesc('kuota')->first(['id']);

            return [
                'total_instansi' => FormasiSeleksi::query()->where('is_aktif', true)->distinct('nama_instansi')->count('nama_instansi'),
                'total_formasi' => FormasiSeleksi::query()->where('is_aktif', true)->count(),
                'total_kuota' => (int) FormasiSeleksi::query()->where('is_aktif', true)->sum('kuota'),
                'contoh_formasi_id' => $contoh?->id,
            ];
        });

        Cache::forget('jebolin:top_instansi_kuota:v1');
        Cache::forget('jebolin:top_instansi_kuota:v2');
        Cache::remember('jebolin:top_instansi_kuota:v2', now()->addHours(12), fn (): array => FormasiSeleksi::query()
            ->selectRaw('nama_instansi, COUNT(*) as jumlah_formasi, SUM(kuota) as total_kuota')
            ->where('is_aktif', true)
            ->where('sumber_data', 'sscasn_2026')
            ->groupBy('nama_instansi')
            ->orderByDesc('total_kuota')
            ->limit(6)
            ->get()
            ->map(fn (FormasiSeleksi $r): array => [
                'nama_instansi' => (string) $r->nama_instansi,
                'jumlah_formasi' => (int) $r->jumlah_formasi,
                'total_kuota' => (int) $r->total_kuota,
            ])
            ->all());

        foreach (JalurUjian::pluck('id') as $jalurId) {
            Cache::forget("jebolin:jalur_total_formasi:v1:{$jalurId}");
            Cache::remember(
                "jebolin:jalur_total_formasi:v1:{$jalurId}",
                now()->addHours(12),
                fn (): int => FormasiSeleksi::query()->where('is_aktif', true)->where('jalur_ujian_id', $jalurId)->count()
            );
        }

        $totalMs = round((microtime(true) - $t0) * 1000, 1);
        $this->info("Selesai memanaskan seluruh cache formasi dalam {$totalMs} ms.");

        return self::SUCCESS;
    }
}
