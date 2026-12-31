<?php

namespace App\Console\Commands;

use App\Models\FormasiSeleksi;
use App\Services\Formasi\ParserJenjangFormasiService;
use App\Services\Formasi\ParserWilayahFormasiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class BackfillWilayahFormasiCommand extends Command
{
    protected $signature = 'jebolin:backfill-wilayah-formasi';

    protected $description = 'Mengisi kolom provinsi, kabupaten_kota, region, dan jenjang_kode pada seluruh data formasi_seleksi.';

    public function handle(ParserWilayahFormasiService $parser, ParserJenjangFormasiService $parserJenjang): int
    {
        $total = 0;
        $terpetakanDaerah = 0;

        FormasiSeleksi::query()
            ->select(['id', 'lokasi_penempatan', 'nama_instansi', 'group_pendidikan', 'kualifikasi_pendidikan'])
            ->orderBy('id')
            ->chunkById(1000, function ($rows) use ($parser, $parserJenjang, &$total, &$terpetakanDaerah): void {
                $grouped = [];

                foreach ($rows as $row) {
                    $geo = $parser->parse($row->lokasi_penempatan, $row->nama_instansi);
                    $jenjangKode = $parserJenjang->parse($row->group_pendidikan, $row->kualifikasi_pendidikan);
                    $key = $geo['provinsi'].'|||'.($geo['kabupaten_kota'] ?? '').'|||'.$geo['region'].'|||'.$jenjangKode;
                    $grouped[$key][] = $row->id;

                    $total++;
                    if ($geo['region'] !== 'Pusat / Nasional') {
                        $terpetakanDaerah++;
                    }
                }

                foreach ($grouped as $key => $ids) {
                    [$provinsi, $kabKota, $region, $jenjangKode] = explode('|||', $key);
                    DB::table('formasi_seleksi')
                        ->whereIn('id', $ids)
                        ->update([
                            'provinsi' => $provinsi,
                            'kabupaten_kota' => $kabKota !== '' ? $kabKota : null,
                            'region' => $region,
                            'jenjang_kode' => $jenjangKode,
                        ]);
                }
            });

        Cache::flush();
        $this->info("Selesai backfill {$total} formasi ({$terpetakanDaerah} terpetakan ke provinsi/region daerah & seluruh jenjang_kode terisi).");

        return self::SUCCESS;
    }
}
