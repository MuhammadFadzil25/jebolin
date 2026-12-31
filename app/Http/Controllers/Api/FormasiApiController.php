<?php

namespace App\Http\Controllers\Api;

use App\Contracts\FormasiProviderInterface;
use App\DTO\FormasiItemData;
use App\Enums\StatusSesiUjian;
use App\Http\Controllers\Controller;
use App\Models\FormasiSeleksi;
use App\Models\SesiUjian;
use App\Models\User;
use App\Services\Formasi\AmbangAmanFormasiService;
use App\Services\Formasi\DetailPersainganFormasiService;
use App\Services\Formasi\LocalFormasiProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class FormasiApiController extends Controller
{
    public function __construct(
        private readonly FormasiProviderInterface $formasiProvider,
        private readonly LocalFormasiProvider $localProvider,
        private readonly DetailPersainganFormasiService $detailPersainganService,
        private readonly AmbangAmanFormasiService $ambangAmanService,
    ) {}

    public function meta(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jalur' => ['nullable', 'string', 'in:cpns,bumn,pppk,kedinasan,utbk'],
        ]);

        $jalur = $validated['jalur'] ?? null;
        $metaData = $this->ambilMetaTercache($jalur);

        return response()->json([
            'success' => true,
            'message' => 'Metadata formasi berhasil dimuat.',
            'data' => $metaData,
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jalur' => ['nullable', 'string', 'in:cpns,bumn,pppk,kedinasan,utbk'],
            'q' => ['nullable', 'string', 'max:100'],
            'instansi' => ['nullable', 'string', 'max:220'],
            'jenjang' => ['nullable', 'string', 'max:40'],
            'jurusan' => ['nullable', 'string', 'max:120'],
            'jenis_formasi' => ['nullable', 'string', 'max:60'],
            'region' => ['nullable', 'string', 'max:40'],
            'provinsi' => ['nullable', 'string', 'max:80'],
            'eksklusif_jurusan' => ['nullable', 'in:0,1,true,false'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'include_meta' => ['nullable', 'in:0,1,true,false'],
        ]);

        $jalur = $validated['jalur'] ?? null;
        $includeMeta = ! in_array((string) ($validated['include_meta'] ?? '1'), ['0', 'false'], true);
        $eksklusifJurusan = in_array((string) ($validated['eksklusif_jurusan'] ?? '0'), ['1', 'true'], true);

        $items = $this->localProvider->cariFormasi(
            jalurSlug: $jalur,
            kataKunci: $validated['q'] ?? null,
            limit: (int) ($validated['limit'] ?? 30),
            instansi: $validated['instansi'] ?? null,
            jenjang: $validated['jenjang'] ?? null,
            jurusan: $validated['jurusan'] ?? null,
            jenisFormasi: $validated['jenis_formasi'] ?? null,
            region: $validated['region'] ?? null,
            provinsi: $validated['provinsi'] ?? null,
            eksklusifJurusan: $eksklusifJurusan,
        );

        $dataList = array_map(function (FormasiItemData $item): array {
            $arr = $item->toArray();
            $jumlahJurusan = $this->ambangAmanService->hitungJumlahJurusan($item->pendidikanNm);
            $arr['jumlah_jurusan'] = $jumlahJurusan;
            $arr['is_eksklusif_jurusan'] = $jumlahJurusan <= 2;

            return $arr;
        }, $items);

        $meta = [
            'total' => count($items),
            'provider' => config('jebolin.formasi_provider', 'local'),
        ];

        if ($includeMeta) {
            $metaData = $this->ambilMetaTercache($jalur);
            $meta['instansi'] = $metaData['instansi'];
            $meta['jenis_formasi'] = $metaData['jenis_formasi'];
            $meta['regions'] = $metaData['regions'];
            $meta['provinsi'] = $metaData['provinsi'];
            $meta['total_formasi'] = $metaData['total_formasi'];
            $meta['total_kuota'] = $metaData['total_kuota'];
        }

        return response()->json([
            'success' => true,
            'message' => 'Data formasi berhasil dimuat.',
            'data' => $dataList,
            'meta' => $meta,
        ]);
    }

    public function show(Request $request, FormasiSeleksi $formasi): JsonResponse
    {
        $detailDasar = Cache::remember("jebolin:formasi_detail:v1:{$formasi->id}", now()->addHour(), function () use ($formasi): array {
            $formasi->loadMissing('jalurUjian:id,slug');

            return [
                'id' => $formasi->id,
                'formasi_id' => $formasi->kode_eksternal,
                'jalur_slug' => (string) ($formasi->jalurUjian?->slug ?? 'cpns'),
                'nama_event' => $formasi->nama_event,
                'jenis_pengadaan' => $formasi->jenis_pengadaan,
                'jenis_formasi' => $formasi->jenis_formasi,
                'jabatan_kode' => $formasi->jabatan_kode,
                'ins_nm' => $formasi->nama_instansi,
                'jp_nama' => $formasi->nama_jabatan,
                'group_pendidikan' => $formasi->group_pendidikan,
                'jenjang_kode' => $formasi->jenjang_kode,
                'pendidikan_nm' => $formasi->kualifikasi_pendidikan,
                'lokasi_nm' => $formasi->lokasi_penempatan,
                'provinsi' => $formasi->provinsi,
                'kabupaten_kota' => $formasi->kabupaten_kota,
                'region' => $formasi->region,
                'is_disabilitas' => (bool) $formasi->is_disabilitas,
                'jml_formasi' => (int) $formasi->kuota,
                'usia_min' => $formasi->usia_min,
                'usia_max' => $formasi->usia_max,
                'rentang_usia' => $formasi->rentangUsiaLabel(),
                'gaji_min' => $formasi->gaji_min,
                'gaji_max' => $formasi->gaji_max,
                'rentang_gaji' => $formasi->rentangGajiLabel(),
                'jobdesc' => $formasi->jobdesc,
                'is_butuh_str' => (bool) $formasi->is_butuh_str,
                'persyaratan' => $formasi->daftarPersyaratan(),
                'skor_aman_estimasi' => (float) $formasi->skor_aman_estimasi,
                'sumber_data' => $formasi->sumber_data,
                'logo_url' => FormasiItemData::logoUntukInstansi($formasi->nama_instansi),
                'portal_url' => FormasiItemData::portalUntukInstansi($formasi->nama_instansi),
            ];
        });

        $persaingan = $this->detailPersainganService->ambilUntukFormasi($formasi, $request->user());

        return response()->json([
            'success' => true,
            'message' => 'Detail formasi berhasil dimuat.',
            'data' => [
                ...$detailDasar,
                'statistik_persaingan' => $persaingan['statistik_persaingan'],
                'ambang_aman_2024' => $persaingan['ambang_aman_2024'],
                'riwayat_2024' => $persaingan['riwayat_2024'],
                'statistik_bkn_2026' => $persaingan['statistik_bkn_2026'],
                'proyeksi_2027' => $persaingan['proyeksi_2027'],
                'simulasi_thp_bps' => $persaingan['simulasi_thp_bps'],
                'kisi_skb' => $persaingan['kisi_skb'],
            ],
        ]);
    }

    public function bandingkan(Request $request): JsonResponse
    {
        $idsRaw = (string) $request->query('ids', '');
        $ids = collect(explode(',', $idsRaw))
            ->map(fn (string $v): int => (int) trim($v))
            ->filter(fn (int $v): bool => $v > 0)
            ->unique()
            ->take(3)
            ->values()
            ->all();

        if ($ids === []) {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal 1 formasi untuk dibandingkan.',
                'data' => [],
            ], 422);
        }

        $formasiList = FormasiSeleksi::query()
            ->with('jalurUjian:id,slug,label')
            ->whereIn('id', $ids)
            ->where('is_aktif', true)
            ->get();

        $user = $request->user();
        $hasil = $formasiList->map(function (FormasiSeleksi $formasi) use ($user): array {
            $persaingan = $this->detailPersainganService->ambilUntukFormasi($formasi, $user);

            return [
                'id' => $formasi->id,
                'ins_nm' => $formasi->nama_instansi,
                'jp_nama' => $formasi->nama_jabatan,
                'jenis_formasi' => $formasi->jenis_formasi ?? 'UMUM',
                'pendidikan_nm' => $formasi->kualifikasi_pendidikan,
                'lokasi_nm' => $formasi->lokasi_penempatan,
                'provinsi' => $formasi->provinsi ?? 'Pusat / Nasional',
                'region' => $formasi->region ?? 'Pusat / Nasional',
                'jml_formasi' => (int) $formasi->kuota,
                'batas_skb' => (int) $formasi->kuota * 3,
                'rentang_gaji' => $formasi->rentangGajiLabel(),
                'rentang_usia' => $formasi->rentangUsiaLabel(),
                'is_butuh_str' => (bool) $formasi->is_butuh_str,
                'logo_url' => FormasiItemData::logoUntukInstansi($formasi->nama_instansi),
                'total_pemilih' => $persaingan['statistik_persaingan']['total_pemilih'],
                'total_pemilih_instansi' => $persaingan['statistik_persaingan']['total_pemilih_instansi'],
                'ambang_aman_2024' => $persaingan['ambang_aman_2024'],
                'riwayat_2024' => $persaingan['riwayat_2024'],
                'statistik_bkn_2026' => $persaingan['statistik_bkn_2026'],
                'proyeksi_2027' => $persaingan['proyeksi_2027'],
                'simulasi_thp_bps' => $persaingan['simulasi_thp_bps'],
                'format_skb_label' => $persaingan['kisi_skb']['format_skb_label'] ?? 'Cek Pengumuman',
                'skb_menggugurkan' => (bool) ($persaingan['kisi_skb']['skb_menggugurkan'] ?? false),
                'bobot_skb' => $persaingan['kisi_skb']['bobot_label'],
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'message' => 'Perbandingan formasi berhasil dimuat.',
            'data' => $hasil,
        ]);
    }

    public function simulasi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jalur' => ['nullable', 'string', 'in:cpns,bumn,pppk,kedinasan,utbk'],
            'skor' => ['required', 'numeric', 'min:0', 'max:1000'],
            'provinsi' => ['nullable', 'string', 'max:80'],
            'region' => ['nullable', 'string', 'max:40'],
            'instansi' => ['nullable', 'string', 'max:220'],
            'jenjang' => ['nullable', 'string', 'max:40'],
            'q' => ['nullable', 'string', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:30'],
        ]);

        $jalur = $validated['jalur'] ?? 'cpns';
        $skor = (float) $validated['skor'];
        $limit = (int) ($validated['limit'] ?? 15);
        $userId = $request->user()?->id;

        $kandidat = $this->localProvider->cariFormasi(
            jalurSlug: $jalur,
            kataKunci: $validated['q'] ?? null,
            limit: $limit,
            instansi: $validated['instansi'] ?? null,
            jenjang: $validated['jenjang'] ?? null,
            region: $validated['region'] ?? null,
            provinsi: $validated['provinsi'] ?? null,
        );

        if ($kandidat === []) {
            return response()->json([
                'success' => true,
                'message' => 'Tidak ada formasi yang cocok dengan filter simulasi.',
                'data' => [],
            ]);
        }

        $formasiIds = array_map(fn (FormasiItemData $f): int => $f->id, $kandidat);

        $sesiPesaing = SesiUjian::query()
            ->whereIn('formasi_seleksi_id', $formasiIds)
            ->where('status', StatusSesiUjian::Selesai)
            ->where('integritas_bersih', true)
            ->when($userId !== null, fn ($q) => $q->where('user_id', '!=', $userId))
            ->orderByDesc('total_skor')
            ->get(['formasi_seleksi_id', 'user_id', 'total_skor']);

        $perFormasi = [];
        foreach ($sesiPesaing as $s) {
            $fid = (int) $s->formasi_seleksi_id;
            if (! isset($perFormasi[$fid][$s->user_id])) {
                $perFormasi[$fid][$s->user_id] = (float) $s->total_skor;
            }
        }

        $hasil = array_map(function (FormasiItemData $f) use ($perFormasi, $skor): array {
            $daftarSkor = array_values($perFormasi[$f->id] ?? []);
            $lebihTinggi = 0;
            foreach ($daftarSkor as $sk) {
                if ($sk > $skor) {
                    $lebihTinggi++;
                }
            }

            $peringkatSimulasi = $lebihTinggi + 1;
            $totalPesaing = count($daftarSkor) + 1;
            $kuota = max(1, $f->jmlFormasi);
            $batasSkb = $kuota * 3;

            $zona = match (true) {
                $peringkatSimulasi <= $kuota => 'Zona Aman Kuota',
                $peringkatSimulasi <= $batasSkb => 'Zona Lolos SKB',
                default => 'Perlu Tingkatkan',
            };

            return [
                'id' => $f->id,
                'instansi' => $f->insNm,
                'jabatan' => $f->jpNama,
                'logo_url' => $f->logoUrl,
                'provinsi' => $f->provinsi ?: 'Pusat / Nasional',
                'region' => $f->region ?: 'Pusat / Nasional',
                'lokasi' => $f->lokasiNm,
                'pendidikan' => $f->pendidikanNm,
                'kuota' => $kuota,
                'batas_skb' => $batasSkb,
                'peringkat_simulasi' => $peringkatSimulasi,
                'total_pesaing' => $totalPesaing,
                'pesaing_real' => count($daftarSkor),
                'zona' => $zona,
                'skor_aman_estimasi' => $f->skorAmanEstimasi,
                'selisih_estimasi' => round($skor - $f->skorAmanEstimasi, 1),
            ];
        }, $kandidat);

        return response()->json([
            'success' => true,
            'message' => 'Simulasi peluang formasi berhasil dihitung.',
            'data' => $hasil,
            'meta' => [
                'skor_diuji' => $skor,
                'total' => count($hasil),
            ],
        ]);
    }

    public function sebaran(Request $request): JsonResponse
    {
        $jalur = (string) $request->query('jalur', 'cpns');
        if (! in_array($jalur, ['cpns', 'bumn', 'pppk', 'kedinasan', 'utbk'], true)) {
            $jalur = 'cpns';
        }

        $formasiIdParam = $request->query('formasi_id');
        $formasiId = $formasiIdParam !== null && is_numeric($formasiIdParam)
            ? (int) $formasiIdParam
            : ($request->user()?->formasi_pilihan_id ? (int) $request->user()->formasi_pilihan_id : null);

        $data = $this->ambilSebaranRingkas($jalur, $formasiId);

        return response()->json([
            'success' => true,
            'message' => 'Sebaran kuota formasi berhasil dimuat.',
            'data' => $data,
        ]);
    }

    /**
     * Ambil data sebaran 38 provinsi (tercache) + hitungan live peserta & pesaing formasi target.
     *
     * @return array<string, mixed>
     */
    public function ambilSebaranRingkas(string $jalur, ?int $formasiId = null): array
    {
        if (! in_array($jalur, ['cpns', 'bumn', 'pppk', 'kedinasan', 'utbk'], true)) {
            $jalur = 'cpns';
        }

        $jalurId = $this->localProvider->resolveJalurId($jalur);

        $data = Cache::remember("jebolin:formasi_sebaran:v5:{$jalur}", now()->addHours(12), function () use ($jalurId): array {
            if ($jalurId === null) {
                return ['top_instansi' => [], 'jenjang' => [], 'wilayah' => [], 'provinsi' => []];
            }

            $topInstansi = FormasiSeleksi::query()
                ->selectRaw('nama_instansi, COUNT(*) as jumlah_formasi, SUM(kuota) as total_kuota')
                ->where('jalur_ujian_id', $jalurId)
                ->where('is_aktif', true)
                ->groupBy('nama_instansi')
                ->orderByDesc('total_kuota')
                ->limit(10)
                ->get()
                ->map(fn ($r): array => [
                    'nama' => (string) $r->nama_instansi,
                    'jumlah_formasi' => (int) $r->jumlah_formasi,
                    'total_kuota' => (int) $r->total_kuota,
                    'logo_url' => FormasiItemData::logoUntukInstansi((string) $r->nama_instansi),
                ])
                ->all();

            $jenjangDist = FormasiSeleksi::query()
                ->selectRaw('COALESCE(jenjang_kode, \'UMUM\') as jenjang, COUNT(*) as jumlah_formasi, SUM(kuota) as total_kuota')
                ->where('jalur_ujian_id', $jalurId)
                ->where('is_aktif', true)
                ->groupBy('jenjang_kode')
                ->orderByDesc('total_kuota')
                ->limit(8)
                ->get()
                ->map(fn ($r): array => [
                    'jenjang' => (string) $r->jenjang,
                    'jumlah_formasi' => (int) $r->jumlah_formasi,
                    'total_kuota' => (int) $r->total_kuota,
                ])
                ->all();

            $wilayahDist = FormasiSeleksi::query()
                ->selectRaw('COALESCE(region, \'Pusat / Nasional\') as region, COUNT(*) as jumlah_formasi, SUM(kuota) as total_kuota')
                ->where('jalur_ujian_id', $jalurId)
                ->where('is_aktif', true)
                ->groupBy('region')
                ->orderByDesc('total_kuota')
                ->get()
                ->map(fn ($r): array => [
                    'region' => (string) $r->region,
                    'jumlah_formasi' => (int) $r->jumlah_formasi,
                    'total_kuota' => (int) $r->total_kuota,
                ])
                ->all();

            $provinsiDist = FormasiSeleksi::query()
                ->selectRaw('COALESCE(provinsi, \'Pusat / Nasional\') as provinsi, COALESCE(region, \'Pusat / Nasional\') as region, COUNT(*) as jumlah_formasi, SUM(kuota) as total_kuota, COUNT(DISTINCT nama_instansi) as jumlah_instansi')
                ->where('jalur_ujian_id', $jalurId)
                ->where('is_aktif', true)
                ->groupBy('provinsi', 'region')
                ->orderByDesc('total_kuota')
                ->get()
                ->map(fn ($r): array => [
                    'provinsi' => (string) $r->provinsi,
                    'region' => (string) $r->region,
                    'jumlah_formasi' => (int) $r->jumlah_formasi,
                    'total_kuota' => (int) $r->total_kuota,
                    'jumlah_instansi' => (int) $r->jumlah_instansi,
                ])
                ->all();

            return [
                'top_instansi' => $topInstansi,
                'jenjang' => $jenjangDist,
                'wilayah' => $wilayahDist,
                'provinsi' => $provinsiDist,
            ];
        });

        // Lampirkan jumlah peserta aktif per provinsi & pesaing formasi target (live, ringan)
        $pesertaPerProvinsi = [];
        $pesaingFormasiPerProvinsi = [];
        $pesaingInstansiPerProvinsi = [];
        if ($jalurId !== null) {
            $pesertaPerProvinsi = User::query()
                ->selectRaw("COALESCE(NULLIF(provinsi_domisili, ''), 'Pusat / Nasional') as provinsi, COUNT(*) as jumlah")
                ->where('is_active', true)
                ->where('jalur_fokus_id', $jalurId)
                ->groupByRaw("COALESCE(NULLIF(provinsi_domisili, ''), 'Pusat / Nasional')")
                ->pluck('jumlah', 'provinsi')
                ->map(fn ($v): int => (int) $v)
                ->all();

            if ($formasiId !== null && $formasiId > 0) {
                $pesaingFormasiPerProvinsi = User::query()
                    ->selectRaw("COALESCE(NULLIF(provinsi_domisili, ''), 'Pusat / Nasional') as provinsi, COUNT(*) as jumlah")
                    ->where('is_active', true)
                    ->where('formasi_pilihan_id', $formasiId)
                    ->groupByRaw("COALESCE(NULLIF(provinsi_domisili, ''), 'Pusat / Nasional')")
                    ->pluck('jumlah', 'provinsi')
                    ->map(fn ($v): int => (int) $v)
                    ->all();

                $namaInstansiTarget = FormasiSeleksi::query()
                    ->whereKey($formasiId)
                    ->value('nama_instansi');

                if (is_string($namaInstansiTarget) && $namaInstansiTarget !== '') {
                    $pesaingInstansiPerProvinsi = User::query()
                        ->join('formasi_seleksi', 'users.formasi_pilihan_id', '=', 'formasi_seleksi.id')
                        ->selectRaw("COALESCE(NULLIF(users.provinsi_domisili, ''), 'Pusat / Nasional') as provinsi, COUNT(*) as jumlah")
                        ->where('users.is_active', true)
                        ->where('formasi_seleksi.nama_instansi', $namaInstansiTarget)
                        ->groupByRaw("COALESCE(NULLIF(users.provinsi_domisili, ''), 'Pusat / Nasional')")
                        ->pluck('jumlah', 'provinsi')
                        ->map(fn ($v): int => (int) $v)
                        ->all();
                }
            }
        }

        $petaProv = [];
        foreach ($data['provinsi'] as $row) {
            $nama = (string) $row['provinsi'];
            $petaProv[strtolower($nama)] = [
                'provinsi' => $nama,
                'region' => (string) $row['region'],
                'jumlah_formasi' => (int) $row['jumlah_formasi'],
                'total_kuota' => (int) $row['total_kuota'],
                'jumlah_instansi' => (int) ($row['jumlah_instansi'] ?? 0),
                'jumlah_peserta' => $pesertaPerProvinsi[$nama] ?? 0,
                'jumlah_pesaing_formasi' => $pesaingFormasiPerProvinsi[$nama] ?? 0,
                'jumlah_pesaing_instansi' => $pesaingInstansiPerProvinsi[$nama] ?? 0,
            ];
        }

        foreach (config('jebolin.provinsi_indonesia', []) as $namaResmi) {
            $k = strtolower((string) $namaResmi);
            if (! isset($petaProv[$k])) {
                $petaProv[$k] = [
                    'provinsi' => (string) $namaResmi,
                    'region' => 'Indonesia',
                    'jumlah_formasi' => 0,
                    'total_kuota' => 0,
                    'jumlah_instansi' => 0,
                    'jumlah_peserta' => $pesertaPerProvinsi[$namaResmi] ?? 0,
                    'jumlah_pesaing_formasi' => $pesaingFormasiPerProvinsi[$namaResmi] ?? 0,
                    'jumlah_pesaing_instansi' => $pesaingInstansiPerProvinsi[$namaResmi] ?? 0,
                ];
            }
        }

        $data['provinsi'] = array_values($petaProv);
        usort($data['provinsi'], fn (array $a, array $b): int => $b['total_kuota'] <=> $a['total_kuota']);
        $data['total_peserta_jalur'] = array_sum($pesertaPerProvinsi);
        $data['total_pesaing_formasi'] = array_sum($pesaingFormasiPerProvinsi);
        $data['total_pesaing_instansi'] = array_sum($pesaingInstansiPerProvinsi);

        return $data;
    }

    public function detailProvinsi(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'jalur' => ['nullable', 'string', 'in:cpns,bumn,pppk,kedinasan,utbk'],
            'provinsi' => ['required', 'string', 'max:80'],
            'instansi' => ['nullable', 'string', 'max:220'],
            'kabupaten' => ['nullable', 'string', 'max:120'],
            'q' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:6', 'max:60'],
        ]);

        $jalur = (string) ($validated['jalur'] ?? 'cpns');
        $provinsi = trim((string) $validated['provinsi']);
        $instansi = trim((string) ($validated['instansi'] ?? ''));
        $kabupaten = trim((string) ($validated['kabupaten'] ?? ''));
        $q = trim((string) ($validated['q'] ?? ''));
        $perPage = (int) ($validated['per_page'] ?? 24);
        $page = (int) ($validated['page'] ?? 1);

        $jalurId = $this->localProvider->resolveJalurId($jalur);
        if ($jalurId === null) {
            return response()->json([
                'success' => true,
                'message' => 'Jalur tidak ditemukan.',
                'data' => [
                    'ringkasan' => [
                        'provinsi' => $provinsi,
                        'region' => 'Indonesia',
                        'jumlah_formasi' => 0,
                        'total_kuota' => 0,
                        'jumlah_instansi' => 0,
                        'jumlah_kabupaten' => 0,
                        'jumlah_peserta' => 0,
                    ],
                    'instansi' => [],
                    'kabupaten' => [],
                    'items' => [],
                    'pagination' => ['current_page' => 1, 'last_page' => 1, 'total' => 0, 'per_page' => $perPage],
                ],
            ]);
        }

        $metaKey = 'jebolin:formasi_prov_meta:v1:'.$jalur.':'.md5(strtolower($provinsi));
        /** @var array{ringkasan: array<string, mixed>, instansi: list<array<string, mixed>>, kabupaten: list<array<string, mixed>>} $metaProv */
        $metaProv = Cache::remember($metaKey, now()->addHours(6), function () use ($jalurId, $provinsi): array {
            $base = FormasiSeleksi::query()
                ->where('jalur_ujian_id', $jalurId)
                ->where('is_aktif', true)
                ->where('provinsi', $provinsi);

            $stat = (clone $base)
                ->selectRaw('MIN(region) as region, COUNT(*) as jumlah_formasi, COALESCE(SUM(kuota), 0) as total_kuota, COUNT(DISTINCT nama_instansi) as jumlah_instansi')
                ->first();

            $instansiList = (clone $base)
                ->selectRaw('nama_instansi, COUNT(*) as jumlah_formasi, COALESCE(SUM(kuota), 0) as total_kuota')
                ->groupBy('nama_instansi')
                ->orderByDesc('total_kuota')
                ->orderBy('nama_instansi')
                ->get()
                ->map(fn ($r): array => [
                    'nama' => (string) $r->nama_instansi,
                    'logo_url' => FormasiItemData::logoUntukInstansi((string) $r->nama_instansi),
                    'jumlah_formasi' => (int) $r->jumlah_formasi,
                    'total_kuota' => (int) $r->total_kuota,
                ])
                ->all();

            $kabList = (clone $base)
                ->whereNotNull('kabupaten_kota')
                ->where('kabupaten_kota', '!=', '')
                ->selectRaw('kabupaten_kota, COUNT(*) as jumlah_formasi, COALESCE(SUM(kuota), 0) as total_kuota')
                ->groupBy('kabupaten_kota')
                ->orderByDesc('total_kuota')
                ->orderBy('kabupaten_kota')
                ->get()
                ->map(fn ($r): array => [
                    'nama' => (string) $r->kabupaten_kota,
                    'jumlah_formasi' => (int) $r->jumlah_formasi,
                    'total_kuota' => (int) $r->total_kuota,
                ])
                ->all();

            return [
                'ringkasan' => [
                    'provinsi' => $provinsi,
                    'region' => (string) ($stat?->region ?: 'Indonesia'),
                    'jumlah_formasi' => (int) ($stat?->jumlah_formasi ?? 0),
                    'total_kuota' => (int) ($stat?->total_kuota ?? 0),
                    'jumlah_instansi' => (int) ($stat?->jumlah_instansi ?? 0),
                    'jumlah_kabupaten' => count($kabList),
                ],
                'instansi' => $instansiList,
                'kabupaten' => $kabList,
            ];
        });

        $jumlahPeserta = (int) User::query()
            ->where('is_active', true)
            ->where('jalur_fokus_id', $jalurId)
            ->where('provinsi_domisili', $provinsi)
            ->count();

        $ringkasan = [...$metaProv['ringkasan'], 'jumlah_peserta' => $jumlahPeserta];

        $query = FormasiSeleksi::query()
            ->where('jalur_ujian_id', $jalurId)
            ->where('is_aktif', true)
            ->where('provinsi', $provinsi);

        if ($instansi !== '') {
            $query->where('nama_instansi', $instansi);
        }

        if ($kabupaten !== '') {
            $query->where('kabupaten_kota', $kabupaten);
        }

        if ($q !== '') {
            $like = '%'.$q.'%';
            $query->where(function ($sub) use ($like): void {
                $sub->where('nama_instansi', 'like', $like)
                    ->orWhere('nama_jabatan', 'like', $like)
                    ->orWhere('lokasi_penempatan', 'like', $like)
                    ->orWhere('kabupaten_kota', 'like', $like)
                    ->orWhere('kualifikasi_pendidikan', 'like', $like);
            });
        }

        $paginator = $query
            ->orderByDesc('kuota')
            ->orderBy('nama_instansi')
            ->orderBy('nama_jabatan')
            ->paginate($perPage, [
                'id',
                'nama_instansi',
                'nama_jabatan',
                'jenis_formasi',
                'lokasi_penempatan',
                'provinsi',
                'kabupaten_kota',
                'kualifikasi_pendidikan',
                'kuota',
                'gaji_min',
                'gaji_max',
                'usia_min',
                'usia_max',
                'is_butuh_str',
            ], 'page', $page);

        $items = collect($paginator->items())->map(function (FormasiSeleksi $f): array {
            $jumlahJurusan = $this->ambangAmanService->hitungJumlahJurusan((string) $f->kualifikasi_pendidikan);

            return [
                'id' => $f->id,
                'ins_nm' => $f->nama_instansi,
                'logo_url' => FormasiItemData::logoUntukInstansi($f->nama_instansi),
                'jp_nama' => $f->nama_jabatan,
                'jenis_formasi' => $f->jenis_formasi ?? 'UMUM',
                'lokasi_nm' => $f->lokasi_penempatan,
                'provinsi' => $f->provinsi,
                'kabupaten_kota' => $f->kabupaten_kota,
                'pendidikan_nm' => $f->kualifikasi_pendidikan,
                'jml_formasi' => (int) $f->kuota,
                'gaji_label' => $f->rentangGajiLabel(),
                'usia_label' => $f->rentangUsiaLabel(),
                'is_butuh_str' => (bool) $f->is_butuh_str,
                'jumlah_jurusan' => $jumlahJurusan,
                'is_eksklusif_jurusan' => $jumlahJurusan > 0 && $jumlahJurusan <= 2,
            ];
        })->values()->all();

        return response()->json([
            'success' => true,
            'message' => 'Detail pemetaan formasi provinsi berhasil dimuat.',
            'data' => [
                'ringkasan' => $ringkasan,
                'instansi' => $metaProv['instansi'],
                'kabupaten' => $metaProv['kabupaten'],
                'items' => $items,
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'total' => $paginator->total(),
                    'per_page' => $paginator->perPage(),
                ],
            ],
        ]);
    }

    /**
     * @return array{
     *   instansi: list<array<string, mixed>>,
     *   jenis_formasi: list<string>,
     *   regions: list<array<string, mixed>>,
     *   provinsi: list<string>,
     *   total_formasi: int,
     *   total_kuota: int
     * }
     */
    public function ambilMetaTercache(?string $jalur): array
    {
        $keySuffix = $jalur ? strtolower(trim($jalur)) : 'semua';
        $metaKey = 'jebolin:formasi_meta:v3:'.$keySuffix;
        $jalurId = $this->localProvider->resolveJalurId($jalur);

        /** @var array{instansi: list<array<string, mixed>>, jenis_formasi: list<string>, regions: list<array<string, mixed>>, provinsi: list<string>, total_formasi: int, total_kuota: int} $metaData */
        $metaData = Cache::remember($metaKey, now()->addHours(24), function () use ($jalur, $jalurId): array {
            if ($jalur !== null && $jalur !== '' && $jalurId === null) {
                return ['instansi' => [], 'jenis_formasi' => [], 'regions' => [], 'provinsi' => [], 'total_formasi' => 0, 'total_kuota' => 0];
            }

            $filter = function ($query) use ($jalurId): void {
                $query->where('is_aktif', true);
                if ($jalurId !== null) {
                    $query->where('jalur_ujian_id', $jalurId);
                }
            };

            $daftarInstansi = FormasiSeleksi::query()
                ->selectRaw('nama_instansi, COUNT(*) as jumlah_formasi, SUM(kuota) as total_kuota')
                ->tap($filter)
                ->groupBy('nama_instansi')
                ->orderBy('nama_instansi')
                ->get()
                ->map(fn ($row): array => [
                    'nama' => (string) $row->nama_instansi,
                    'jumlah_formasi' => (int) $row->jumlah_formasi,
                    'total_kuota' => (int) $row->total_kuota,
                    'logo_url' => FormasiItemData::logoUntukInstansi((string) $row->nama_instansi),
                    'portal_url' => FormasiItemData::portalUntukInstansi((string) $row->nama_instansi),
                ])
                ->values()
                ->all();

            $daftarJenis = FormasiSeleksi::query()
                ->select('jenis_formasi')
                ->tap($filter)
                ->whereNotNull('jenis_formasi')
                ->distinct()
                ->orderBy('jenis_formasi')
                ->pluck('jenis_formasi')
                ->filter()
                ->values()
                ->all();

            $daftarRegions = FormasiSeleksi::query()
                ->selectRaw('COALESCE(region, \'Pusat / Nasional\') as region, COUNT(*) as jumlah_formasi, SUM(kuota) as total_kuota')
                ->tap($filter)
                ->groupBy('region')
                ->orderByDesc('total_kuota')
                ->get()
                ->map(fn ($row): array => [
                    'nama' => (string) $row->region,
                    'jumlah_formasi' => (int) $row->jumlah_formasi,
                    'total_kuota' => (int) $row->total_kuota,
                ])
                ->values()
                ->all();

            $daftarProvinsi = FormasiSeleksi::query()
                ->select('provinsi')
                ->tap($filter)
                ->whereNotNull('provinsi')
                ->distinct()
                ->orderBy('provinsi')
                ->pluck('provinsi')
                ->filter()
                ->values()
                ->all();

            return [
                'instansi' => $daftarInstansi,
                'jenis_formasi' => $daftarJenis,
                'regions' => $daftarRegions,
                'provinsi' => $daftarProvinsi,
                'total_formasi' => array_sum(array_column($daftarInstansi, 'jumlah_formasi')),
                'total_kuota' => array_sum(array_column($daftarInstansi, 'total_kuota')),
            ];
        });

        return $metaData;
    }
}
