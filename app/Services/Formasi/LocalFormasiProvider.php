<?php

namespace App\Services\Formasi;

use App\Contracts\FormasiProviderInterface;
use App\DTO\FormasiItemData;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class LocalFormasiProvider implements FormasiProviderInterface
{
    public function __construct(
        private readonly ParserJenjangFormasiService $parserJenjang,
        private readonly AmbangAmanFormasiService $ambangAmanService,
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
        bool $eksklusifJurusan = false,
    ): array {
        $slug = $jalurSlug ? strtolower(trim($jalurSlug)) : 'semua';
        $q = $kataKunci ? trim($kataKunci) : '';
        $instansi = $instansi ? trim($instansi) : '';
        $jenjang = $jenjang ? trim($jenjang) : '';
        $jurusan = $jurusan ? trim($jurusan) : '';
        $jenisFormasi = $jenisFormasi ? trim($jenisFormasi) : '';
        $region = $region ? trim($region) : '';
        $provinsi = $provinsi ? trim($provinsi) : '';
        $limit = max(1, min(100, $limit));

        $jalurIdMap = $this->ambilPetaJalurId();
        $jalurId = $slug !== 'semua' ? ($jalurIdMap[$slug] ?? null) : null;

        if ($slug !== 'semua' && $jalurId === null) {
            return [];
        }

        $eksklusifFlag = $eksklusifJurusan ? '1' : '0';
        $cacheKey = 'jebolin:formasi:v7:'.$slug.':'.md5(strtolower("{$q}|{$instansi}|{$jenjang}|{$jurusan}|{$jenisFormasi}|{$region}|{$provinsi}|{$eksklusifFlag}")).':'.$limit;

        /** @var list<array<string, mixed>> $rows */
        $rows = Cache::remember($cacheKey, now()->addMinutes(30), function () use ($jalurId, $jalurIdMap, $q, $instansi, $jenjang, $jurusan, $jenisFormasi, $region, $provinsi, $eksklusifJurusan, $limit): array {
            $slugById = array_flip($jalurIdMap);
            $kolomRingkas = [
                'id',
                'jalur_ujian_id',
                'kode_eksternal',
                'nama_event',
                'jenis_pengadaan',
                'jenis_formasi',
                'jabatan_kode',
                'nama_instansi',
                'nama_jabatan',
                'group_pendidikan',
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
                'is_butuh_str',
                'skor_aman_estimasi',
                'sumber_data',
            ];

            $fetchLimit = $eksklusifJurusan ? min(300, max($limit * 4, 120)) : $limit;
            $baseQuery = fn (): Builder => $this->buatQueryDasar($jalurId, $q, $instansi, $jenisFormasi, $region, $provinsi);

            $query = $baseQuery();
            $this->terapkanFilterJenjang($query, $jenjang);
            $this->terapkanFilterJurusan($query, $jurusan);

            $hasil = $query
                ->select($kolomRingkas)
                ->orderBy('nama_instansi')
                ->orderBy('nama_jabatan')
                ->limit($fetchLimit)
                ->get();

            if ($eksklusifJurusan) {
                $hasil = $hasil
                    ->filter(fn (FormasiSeleksi $row): bool => $this->ambangAmanService->hitungJumlahJurusan((string) $row->kualifikasi_pendidikan) <= 2)
                    ->take($limit)
                    ->values();
            }

            // Fallback: bila kombinasi jenjang + jurusan terlalu sempit, tampilkan yang sejenjang dulu
            if ($hasil->isEmpty() && $jurusan !== '' && $jenjang !== '' && ! $eksklusifJurusan) {
                $fallbackQuery = $baseQuery();
                $this->terapkanFilterJenjang($fallbackQuery, $jenjang);
                $hasil = $fallbackQuery
                    ->select($kolomRingkas)
                    ->orderBy('nama_instansi')
                    ->orderBy('nama_jabatan')
                    ->limit($limit)
                    ->get();
            }

            return $hasil
                ->map(fn (FormasiSeleksi $row): array => [
                    'id' => $row->id,
                    'formasi_id' => $row->kode_eksternal,
                    'jalur_slug' => (string) ($slugById[$row->jalur_ujian_id] ?? 'cpns'),
                    'nama_event' => $row->nama_event,
                    'jenis_pengadaan' => $row->jenis_pengadaan,
                    'jenis_formasi' => $row->jenis_formasi,
                    'jabatan_kode' => $row->jabatan_kode,
                    'ins_nm' => $row->nama_instansi,
                    'jp_nama' => $row->nama_jabatan,
                    'group_pendidikan' => $row->group_pendidikan,
                    'pendidikan_nm' => $row->kualifikasi_pendidikan,
                    'lokasi_nm' => $row->lokasi_penempatan,
                    'provinsi' => $row->provinsi,
                    'kabupaten_kota' => $row->kabupaten_kota,
                    'region' => $row->region,
                    'is_disabilitas' => (bool) $row->is_disabilitas,
                    'jml_formasi' => $row->kuota,
                    'usia_min' => $row->usia_min,
                    'usia_max' => $row->usia_max,
                    'gaji_min' => $row->gaji_min,
                    'gaji_max' => $row->gaji_max,
                    'is_butuh_str' => (bool) $row->is_butuh_str,
                    'skor_aman_estimasi' => $row->skor_aman_estimasi,
                    'sumber_data' => $row->sumber_data,
                ])
                ->all();
        });

        return array_map(
            fn (array $row): FormasiItemData => new FormasiItemData(
                id: (int) $row['id'],
                formasiId: (string) $row['formasi_id'],
                jalurSlug: (string) $row['jalur_slug'],
                insNm: (string) $row['ins_nm'],
                jpNama: (string) $row['jp_nama'],
                pendidikanNm: (string) ($row['pendidikan_nm'] ?? 'Sesuai ketentuan instansi'),
                lokasiNm: (string) ($row['lokasi_nm'] ?? 'Indonesia'),
                jmlFormasi: (int) $row['jml_formasi'],
                gajiMin: $row['gaji_min'] !== null ? (int) $row['gaji_min'] : null,
                gajiMax: $row['gaji_max'] !== null ? (int) $row['gaji_max'] : null,
                skorAmanEstimasi: (float) $row['skor_aman_estimasi'],
                sumberData: (string) $row['sumber_data'],
                logoUrl: FormasiItemData::logoUntukInstansi((string) $row['ins_nm']),
                namaEvent: $row['nama_event'] ?? null,
                jenisPengadaan: $row['jenis_pengadaan'] ?? null,
                jenisFormasi: $row['jenis_formasi'] ?? null,
                jabatanKode: $row['jabatan_kode'] ?? null,
                groupPendidikan: $row['group_pendidikan'] ?? null,
                isDisabilitas: (bool) ($row['is_disabilitas'] ?? false),
                usiaMin: $row['usia_min'] !== null ? (int) $row['usia_min'] : null,
                usiaMax: $row['usia_max'] !== null ? (int) $row['usia_max'] : null,
                jobdesc: null,
                isButuhStr: (bool) ($row['is_butuh_str'] ?? false),
                persyaratan: [],
                provinsi: $row['provinsi'] ?? null,
                kabupatenKota: $row['kabupaten_kota'] ?? null,
                region: $row['region'] ?? null,
            ),
            $rows
        );
    }

    /**
     * @return array<string, int>
     */
    public function ambilPetaJalurId(): array
    {
        /** @var array<string, int> $map */
        $map = Cache::remember('jebolin:jalur_id_map:v1', now()->addHours(24), fn (): array => JalurUjian::query()
            ->pluck('id', 'slug')
            ->map(fn ($id): int => (int) $id)
            ->all());

        return $map;
    }

    public function resolveJalurId(?string $slug): ?int
    {
        if ($slug === null || $slug === '' || $slug === 'semua') {
            return null;
        }

        $map = $this->ambilPetaJalurId();

        return $map[strtolower(trim($slug))] ?? null;
    }

    /**
     * @return Builder<FormasiSeleksi>
     */
    private function buatQueryDasar(?int $jalurId, string $q, string $instansi, string $jenisFormasi, string $region = '', string $provinsi = ''): Builder
    {
        $query = FormasiSeleksi::query()->where('is_aktif', true);

        if ($jalurId !== null) {
            $query->where('jalur_ujian_id', $jalurId);
        }

        if ($instansi !== '') {
            $query->where('nama_instansi', $instansi);
        }

        if ($region !== '') {
            $query->where('region', $region);
        }

        if ($provinsi !== '') {
            $query->where('provinsi', $provinsi);
        }

        if ($jenisFormasi !== '') {
            $jf = strtoupper($jenisFormasi);
            if ($jf === 'DISABILITAS') {
                $query->where(function ($sub): void {
                    $sub->where('jenis_formasi', 'like', '%DISABILITAS%')
                        ->orWhere('is_disabilitas', true);
                });
            } else {
                $query->where('jenis_formasi', 'like', '%'.$jenisFormasi.'%');
            }
        }

        if ($q !== '') {
            $booleanQuery = $this->bangunBooleanFulltext($q);
            if ($booleanQuery !== null && DB::getDriverName() === 'mysql') {
                $query->whereRaw(
                    'MATCH(nama_instansi, nama_jabatan, kualifikasi_pendidikan, lokasi_penempatan) AGAINST (? IN BOOLEAN MODE)',
                    [$booleanQuery]
                );
            } else {
                $like = '%'.$q.'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('nama_instansi', 'like', $like)
                        ->orWhere('nama_jabatan', 'like', $like)
                        ->orWhere('kualifikasi_pendidikan', 'like', $like)
                        ->orWhere('lokasi_penempatan', 'like', $like)
                        ->orWhere('group_pendidikan', 'like', $like);
                });
            }
        }

        return $query;
    }

    /**
     * @param  Builder<FormasiSeleksi>  $query
     */
    private function terapkanFilterJenjang(Builder $query, string $jenjang): void
    {
        if ($jenjang === '') {
            return;
        }

        $kode = $this->parserJenjang->kodeDariInput($jenjang);
        if ($kode !== null) {
            $query->where('jenjang_kode', $kode);

            return;
        }

        $query->where(function ($sub) use ($jenjang): void {
            $sub->orWhere('kualifikasi_pendidikan', 'like', '%'.$jenjang.'%')
                ->orWhere('group_pendidikan', 'like', '%'.$jenjang.'%');
        });
    }

    /**
     * @param  Builder<FormasiSeleksi>  $query
     */
    private function terapkanFilterJurusan(Builder $query, string $jurusan): void
    {
        $bersih = strtolower(trim($jurusan));
        if ($bersih === '' || str_contains($bersih, 'umum') || str_contains($bersih, 'semua')) {
            return;
        }

        $kata = array_values(array_filter(
            preg_split('/[\s\/,\-\(\)]+/', $bersih) ?: [],
            fn (string $k): bool => strlen($k) >= 3 && ! in_array($k, ['dan', 'ilmu', 'teknik', 'pendidikan', 'ipa', 'ips'], true)
        ));

        if ($kata === []) {
            $kata = array_values(array_filter(
                preg_split('/[\s\/,\-\(\)]+/', $bersih) ?: [],
                fn (string $k): bool => strlen($k) >= 3
            ));
        }

        if ($kata === []) {
            return;
        }

        if (DB::getDriverName() === 'mysql') {
            $tokens = array_map(fn (string $k): string => preg_replace('/[^a-z0-9]/', '', $k).'*', $kata);
            $tokens = array_values(array_filter($tokens, fn (string $t): bool => strlen($t) >= 4));
            if ($tokens !== []) {
                $boolean = implode(' ', $tokens);
                $query->whereRaw(
                    'MATCH(nama_instansi, nama_jabatan, kualifikasi_pendidikan, lokasi_penempatan) AGAINST (? IN BOOLEAN MODE)',
                    [$boolean]
                );

                return;
            }
        }

        $query->where(function ($sub) use ($kata): void {
            $sub->where('kualifikasi_pendidikan', 'like', '%Semua Jurusan%')
                ->orWhere('kualifikasi_pendidikan', 'like', '%Sederajat%');

            foreach ($kata as $k) {
                $sub->orWhere('kualifikasi_pendidikan', 'like', '%'.$k.'%')
                    ->orWhere('nama_jabatan', 'like', '%'.$k.'%');
            }
        });
    }

    private function bangunBooleanFulltext(string $teks): ?string
    {
        $kata = preg_split('/[\s\/,\-\(\)\.\+]+/', strtolower($teks)) ?: [];
        $tokens = [];

        foreach ($kata as $k) {
            $bersih = preg_replace('/[^a-z0-9]/', '', $k) ?? '';
            if (strlen($bersih) >= 3) {
                $tokens[] = '+'.$bersih.'*';
            }
        }

        return $tokens !== [] ? implode(' ', array_slice($tokens, 0, 6)) : null;
    }
}
