<?php

namespace App\Services\Formasi;

use App\Contracts\FormasiProviderInterface;
use App\DTO\FormasiItemData;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class SscasnFormasiProvider implements FormasiProviderInterface
{
    public function __construct(
        private readonly LocalFormasiProvider $localProvider,
    ) {}

    /**
     * @return list<FormasiItemData>
     */
    public function cariFormasi(
        ?string $jalurSlug,
        ?string $kataKunci,
        int $limit = 30,
        ?string $instansi = null,
        ?string $jenjang = null,
        ?string $jurusan = null,
        ?string $jenisFormasi = null,
        ?string $region = null,
        ?string $provinsi = null,
    ): array {
        $slug = $jalurSlug ? strtolower(trim($jalurSlug)) : 'cpns';
        $mode = (string) config('jebolin.formasi_provider', 'local');

        if (
            $slug === 'cpns'
            && ! $instansi
            && ! $jenjang
            && ! $jurusan
            && ! $jenisFormasi
            && ! $region
            && ! $provinsi
            && in_array($mode, ['sscasn', 'hybrid'], true)
            && ! app()->runningUnitTests()
        ) {
            $hasilLive = $this->cariDariApiSscasn($kataKunci, $limit);
            if ($hasilLive !== []) {
                return $hasilLive;
            }
        }

        return $this->localProvider->cariFormasi($jalurSlug, $kataKunci, $limit, $instansi, $jenjang, $jurusan, $jenisFormasi, $region, $provinsi);
    }

    /**
     * Mengambil data langsung dari endpoint publik portal SSCASN 2026 (api-rekrutmen.bkn.go.id)
     * untuk sinkronisasi latar belakang.
     *
     * @return list<FormasiItemData>
     */
    public function cariDariApiSscasn(?string $kataKunci, int $limit = 30): array
    {
        $baseUrl = rtrim((string) config('jebolin.sscasn_api_base_url', 'https://api-rekrutmen.bkn.go.id'), '/');
        $q = $kataKunci ? trim($kataKunci) : '';
        $limit = max(1, min(100, $limit));

        $cacheKey = 'jebolin:sscasn:2026:'.md5(strtolower($q)).':'.$limit;
        /** @var list<array<string, mixed>>|null $cached */
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && $cached !== []) {
            return $this->hidrasiDto($cached);
        }

        try {
            $evResp = Http::timeout(8)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Origin' => 'https://sscasn.bkn.go.id',
                    'Referer' => 'https://sscasn.bkn.go.id/daftar-formasi/',
                ])
                ->get("{$baseUrl}/portal/api/event");

            if (! $evResp->successful()) {
                return [];
            }

            $events = $evResp->json('data') ?? [];
            $eventId = null;
            foreach ($events as $ev) {
                if (is_array($ev) && str_contains(strtolower((string) ($ev['nama_event'] ?? '')), 'nasional')) {
                    $eventId = (string) $ev['event_id'];
                    break;
                }
            }
            if (! $eventId && isset($events[0]['event_id'])) {
                $eventId = (string) $events[0]['event_id'];
            }
            if (! $eventId) {
                return [];
            }

            $response = Http::timeout(25)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Origin' => 'https://sscasn.bkn.go.id',
                    'Referer' => 'https://sscasn.bkn.go.id/daftar-formasi/',
                ])
                ->get("{$baseUrl}/portal/api/spf/{$eventId}");

            if (! $response->successful()) {
                return [];
            }

            $rows = $response->json('data') ?? [];
            $jalurCpnsId = JalurUjian::where('slug', 'cpns')->value('id');
            if (! is_array($rows) || ! $jalurCpnsId) {
                return [];
            }

            $hasilArray = [];
            foreach ($rows as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $insNm = trim((string) ($row['instansi'] ?? ''));
                $jpNama = trim((string) ($row['nama_jabatan'] ?? ''));
                if ($insNm === '' || $jpNama === '') {
                    continue;
                }

                $pendidikanNm = (string) ($row['nama_pendidikan'] ?? $row['group_pendidikan'] ?? 'Sesuai ketentuan instansi');
                $lokasiNm = (string) ($row['lokasi_formasi'] ?? 'Indonesia');

                if ($q !== '' && ! str_contains(strtolower("{$insNm} {$jpNama} {$pendidikanNm} {$lokasiNm}"), strtolower($q))) {
                    continue;
                }

                $kode = (string) ($row['id'] ?? ('sscasn-'.md5("{$insNm}|{$jpNama}|{$lokasiNm}")));
                $model = FormasiSeleksi::updateOrCreate(
                    ['kode_eksternal' => mb_substr($kode, 0, 64)],
                    [
                        'jalur_ujian_id' => $jalurCpnsId,
                        'event_id' => (string) ($row['event_id'] ?? $eventId),
                        'nama_event' => (string) ($row['nama_event'] ?? ''),
                        'jenis_pengadaan' => (string) ($row['jenis_pengadaan'] ?? 'CPNS'),
                        'jenis_formasi' => (string) ($row['jenis_formasi'] ?? 'UMUM'),
                        'jabatan_kode' => (string) ($row['jabatan_kode'] ?? ''),
                        'nama_instansi' => mb_substr($insNm, 0, 220),
                        'nama_jabatan' => mb_substr($jpNama, 0, 255),
                        'group_pendidikan' => (string) ($row['group_pendidikan'] ?? ''),
                        'kualifikasi_pendidikan' => $pendidikanNm,
                        'lokasi_penempatan' => $lokasiNm,
                        'is_disabilitas' => (string) ($row['is_disabilitas'] ?? '0') === '1',
                        'kuota' => max(1, (int) ($row['jumlah'] ?? 1)),
                        'usia_min' => isset($row['usia_min']) ? (int) $row['usia_min'] : null,
                        'usia_max' => isset($row['usia_max']) ? (int) $row['usia_max'] : null,
                        'gaji_min' => isset($row['penghasilan_min']) ? (int) $row['penghasilan_min'] : null,
                        'gaji_max' => isset($row['penghasilan_max']) ? (int) $row['penghasilan_max'] : null,
                        'jobdesc' => $row['jobdesc'] ?? null,
                        'is_butuh_str' => (bool) ($row['is_butuh_str'] ?? false),
                        'skor_aman_estimasi' => 385,
                        'sumber_data' => 'sscasn_2026',
                        'is_aktif' => true,
                    ]
                );

                $hasilArray[] = [
                    'id' => $model->id,
                    'formasi_id' => $model->kode_eksternal,
                    'jalur_slug' => 'cpns',
                    'ins_nm' => $model->nama_instansi,
                    'jp_nama' => $model->nama_jabatan,
                    'pendidikan_nm' => $model->kualifikasi_pendidikan,
                    'lokasi_nm' => $model->lokasi_penempatan,
                    'jml_formasi' => $model->kuota,
                    'gaji_min' => $model->gaji_min,
                    'gaji_max' => $model->gaji_max,
                    'skor_aman_estimasi' => (float) $model->skor_aman_estimasi,
                    'sumber_data' => 'sscasn_2026',
                ];

                if (count($hasilArray) >= $limit) {
                    break;
                }
            }

            if ($hasilArray !== []) {
                Cache::put($cacheKey, $hasilArray, now()->addMinutes(30));
            }

            return $this->hidrasiDto($hasilArray);
        } catch (Throwable $e) {
            Log::info('SSCASN API sedang tidak dapat dijangkau, memakai data tersinkron.', [
                'error' => $e->getMessage(),
            ]);

            return [];
        }
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @return list<FormasiItemData>
     */
    private function hidrasiDto(array $rows): array
    {
        return array_map(
            fn (array $row): FormasiItemData => new FormasiItemData(
                id: (int) $row['id'],
                formasiId: (string) $row['formasi_id'],
                jalurSlug: (string) $row['jalur_slug'],
                insNm: (string) $row['ins_nm'],
                jpNama: (string) $row['jp_nama'],
                pendidikanNm: (string) $row['pendidikan_nm'],
                lokasiNm: (string) $row['lokasi_nm'],
                jmlFormasi: (int) $row['jml_formasi'],
                gajiMin: $row['gaji_min'] !== null ? (int) $row['gaji_min'] : null,
                gajiMax: $row['gaji_max'] !== null ? (int) $row['gaji_max'] : null,
                skorAmanEstimasi: (float) $row['skor_aman_estimasi'],
                sumberData: (string) $row['sumber_data'],
                logoUrl: FormasiItemData::logoUntukInstansi((string) $row['ins_nm']),
            ),
            $rows
        );
    }
}
