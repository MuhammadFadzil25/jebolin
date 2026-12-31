<?php

namespace App\Services\Peringkat;

use App\Enums\StatusSesiUjian;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Models\SesiUjian;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

class PapanPeringkatService
{
    /**
     * @return list<array{nama: string, label: string, skor: string, maks: string}>
     */
    public function ambilSkorTeratas(JalurUjian $jalur, int $limit = 5): array
    {
        $versi = $this->versiSaatIni("jebolin:peringkat:{$jalur->id}:versi");
        $cacheKey = "jebolin:peringkat:{$jalur->id}:v{$versi}";

        return Cache::remember($cacheKey, now()->addMinutes(5), function () use ($jalur, $limit): array {
            $sesi = SesiUjian::query()
                ->with(['user:id,name', 'paketTryout:id,judul,jalur_ujian_id'])
                ->where('status', StatusSesiUjian::Selesai)
                ->where('integritas_bersih', true)
                ->whereHas('paketTryout', fn ($q) => $q->where('jalur_ujian_id', $jalur->id))
                ->orderByDesc('total_skor')
                ->orderBy('selesai_pada')
                ->limit($limit)
                ->get();

            return $sesi->map(fn (SesiUjian $item): array => [
                'nama' => $this->sensorNama((string) ($item->user?->name ?? 'Peserta')),
                'label' => (string) ($item->paketTryout?->judul ?? 'Tryout'),
                'skor' => rtrim(rtrim(number_format($item->total_skor, 1, '.', ''), '0'), '.'),
                'maks' => rtrim(rtrim(number_format($item->skor_maksimal, 1, '.', ''), '0'), '.'),
            ])->all();
        });
    }

    /**
     * Leaderboard eksklusif sesama peserta yang memilih formasi yang sama.
     * Menggunakan skor terbaik per user dari sesi dengan integritas bersih (0 pelanggaran).
     *
     * @return array{
     *   baris: list<array<string, mixed>>,
     *   total_pesaing: int,
     *   posisi_user: int|null,
     *   status_zona: string,
     *   batas_skb: int
     * }
     */
    public function ambilPeringkatFormasi(FormasiSeleksi $formasi, ?User $userAktif = null, int $limit = 20): array
    {
        $versi = $this->versiSaatIni("jebolin:peringkat_formasi:{$formasi->id}:versi");
        $cacheKey = "jebolin:peringkat_formasi:{$formasi->id}:v{$versi}";

        /** @var list<array{user_id: int, nama_asli: string, nama_sensor: string, label: string, skor: float, maks: float}> $semuaBaris */
        $semuaBaris = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($formasi): array {
            $sesi = SesiUjian::query()
                ->with(['user:id,name,formasi_pilihan_id', 'paketTryout:id,judul'])
                ->where('status', StatusSesiUjian::Selesai)
                ->where('integritas_bersih', true)
                ->where('formasi_seleksi_id', $formasi->id)
                ->whereHas('user', fn ($q) => $q->where('formasi_pilihan_id', $formasi->id))
                ->orderByDesc('total_skor')
                ->orderBy('selesai_pada')
                ->get();

            $terbaikPerUser = [];
            foreach ($sesi as $item) {
                if (isset($terbaikPerUser[$item->user_id])) {
                    continue;
                }
                $terbaikPerUser[$item->user_id] = [
                    'user_id' => $item->user_id,
                    'nama_asli' => (string) ($item->user?->name ?? 'Peserta'),
                    'nama_sensor' => $this->sensorNama((string) ($item->user?->name ?? 'Peserta')),
                    'label' => (string) ($item->paketTryout?->judul ?? 'Tryout'),
                    'skor' => (float) $item->total_skor,
                    'maks' => (float) $item->skor_maksimal,
                ];
            }

            return array_values($terbaikPerUser);
        });

        $batasKuota = max(1, $formasi->kuota);
        $batasSkb = $batasKuota * 3;
        $posisiUser = null;

        $baris = [];
        foreach ($semuaBaris as $idx => $item) {
            $rank = $idx + 1;
            $adalahSaya = $userAktif !== null && $item['user_id'] === $userAktif->id;
            if ($adalahSaya) {
                $posisiUser = $rank;
            }

            $zona = match (true) {
                $rank <= $batasKuota => 'Zona Aman Kuota',
                $rank <= $batasSkb => 'Zona Lolos SKB',
                default => 'Perlu Tingkatkan',
            };

            if ($rank <= $limit || $adalahSaya) {
                $baris[] = [
                    'peringkat' => $rank,
                    'user_id' => $item['user_id'],
                    'adalah_saya' => $adalahSaya,
                    'nama' => $adalahSaya ? $item['nama_asli'].' (Anda)' : $item['nama_sensor'],
                    'label' => $item['label'],
                    'skor' => rtrim(rtrim(number_format($item['skor'], 1, '.', ''), '0'), '.'),
                    'maks' => rtrim(rtrim(number_format($item['maks'], 1, '.', ''), '0'), '.'),
                    'zona' => $zona,
                ];
            }
        }

        $statusZona = match (true) {
            $posisiUser === null => 'Belum Ada Skor Bersih',
            $posisiUser <= $batasKuota => 'Zona Aman Kuota',
            $posisiUser <= $batasSkb => 'Zona Lolos SKB',
            default => 'Perlu Tingkatkan Skor',
        };

        return [
            'baris' => $baris,
            'total_pesaing' => count($semuaBaris),
            'posisi_user' => $posisiUser,
            'status_zona' => $statusZona,
            'batas_skb' => $batasSkb,
        ];
    }

    /**
     * Hitung peringkat 3 lapis: Indonesia (seluruh peserta paket), Provinsi/Regional,
     * dan Formasi (peserta paket & formasi yang sama) untuk 1 sesi selesai.
     *
     * @return array{
     *   peringkat_indonesia: int|null,
     *   total_indonesia: int,
     *   peringkat_provinsi: int|null,
     *   total_provinsi: int,
     *   nama_provinsi: string,
     *   peringkat_regional: int|null,
     *   total_regional: int,
     *   nama_regional: string,
     *   peringkat_formasi: int|null,
     *   total_formasi: int
     * }
     */
    public function ambilPeringkatSesi(SesiUjian $sesi): array
    {
        $sesi->loadMissing(['formasiSeleksi:id,provinsi,region', 'user:id,provinsi_domisili']);

        $namaProvinsi = (string) ($sesi->formasiSeleksi?->provinsi ?: $sesi->user?->provinsi_domisili ?: 'Nasional');
        $namaRegional = (string) ($sesi->formasiSeleksi?->region ?: 'Pusat / Nasional');

        $sesiIndonesia = SesiUjian::query()
            ->with(['formasiSeleksi:id,provinsi,region', 'user:id,provinsi_domisili'])
            ->where('paket_tryout_id', $sesi->paket_tryout_id)
            ->where('status', StatusSesiUjian::Selesai)
            ->where('integritas_bersih', true)
            ->orderByDesc('total_skor')
            ->orderBy('selesai_pada')
            ->get(['user_id', 'formasi_seleksi_id', 'total_skor']);

        $terbaikIndonesia = [];
        $terbaikFormasi = [];
        $terbaikProvinsi = [];
        $terbaikRegional = [];

        foreach ($sesiIndonesia as $item) {
            if (! isset($terbaikIndonesia[$item->user_id])) {
                $terbaikIndonesia[$item->user_id] = true;
            }
            if ($sesi->formasi_seleksi_id !== null && $item->formasi_seleksi_id === $sesi->formasi_seleksi_id) {
                if (! isset($terbaikFormasi[$item->user_id])) {
                    $terbaikFormasi[$item->user_id] = true;
                }
            }
            $itemProv = (string) ($item->formasiSeleksi?->provinsi ?: $item->user?->provinsi_domisili ?: 'Nasional');
            if ($namaProvinsi !== '' && strcasecmp($itemProv, $namaProvinsi) === 0) {
                if (! isset($terbaikProvinsi[$item->user_id])) {
                    $terbaikProvinsi[$item->user_id] = true;
                }
            }
            $itemReg = (string) ($item->formasiSeleksi?->region ?: 'Pusat / Nasional');
            if ($namaRegional !== '' && strcasecmp($itemReg, $namaRegional) === 0) {
                if (! isset($terbaikRegional[$item->user_id])) {
                    $terbaikRegional[$item->user_id] = true;
                }
            }
        }

        $urutanIndonesia = array_keys($terbaikIndonesia);
        $posisiIndonesia = array_search($sesi->user_id, $urutanIndonesia, true);

        $urutanProvinsi = array_keys($terbaikProvinsi);
        $posisiProvinsi = array_search($sesi->user_id, $urutanProvinsi, true);

        $urutanRegional = array_keys($terbaikRegional);
        $posisiRegional = array_search($sesi->user_id, $urutanRegional, true);

        $urutanFormasi = array_keys($terbaikFormasi);
        $posisiFormasi = array_search($sesi->user_id, $urutanFormasi, true);

        return [
            'peringkat_indonesia' => $posisiIndonesia === false ? null : ($posisiIndonesia + 1),
            'total_indonesia' => count($urutanIndonesia),
            'peringkat_provinsi' => $posisiProvinsi === false ? null : ($posisiProvinsi + 1),
            'total_provinsi' => count($urutanProvinsi),
            'nama_provinsi' => $namaProvinsi,
            'peringkat_regional' => $posisiRegional === false ? null : ($posisiRegional + 1),
            'total_regional' => count($urutanRegional),
            'nama_regional' => $namaRegional,
            'peringkat_formasi' => $posisiFormasi === false ? null : ($posisiFormasi + 1),
            'total_formasi' => count($urutanFormasi),
        ];
    }

    /**
     * Simulasi "Kalau Aku Pindah Formasi": bandingkan posisi skor terbaik user
     * pada beberapa formasi aktif lintas provinsi/instansi.
     *
     * @return list<array<string, mixed>>
     */
    public function simulasiPindahFormasi(User $user, float $skorTerbaik, int $limit = 6): array
    {
        $jalurId = $user->jalur_fokus_id ?? JalurUjian::where('slug', 'cpns')->value('id');
        if (! $jalurId) {
            return [];
        }

        $provKey = $user->provinsi_domisili ? md5(strtolower(trim($user->provinsi_domisili))) : 'all';
        $cacheKandidatKey = "jebolin:simulasi_kandidat:v2:{$jalurId}:{$provKey}:{$limit}";

        /** @var list<array<string, mixed>> $kandidatArr */
        $kandidatArr = Cache::remember($cacheKandidatKey, now()->addMinutes(15), function () use ($jalurId, $user, $limit): array {
            $kolom = ['id', 'nama_instansi', 'nama_jabatan', 'lokasi_penempatan', 'provinsi', 'region', 'kuota', 'skor_aman_estimasi'];
            $hasil = collect();

            if ($user->provinsi_domisili) {
                $hasil = FormasiSeleksi::query()
                    ->where('jalur_ujian_id', $jalurId)
                    ->where('is_aktif', true)
                    ->where('provinsi', $user->provinsi_domisili)
                    ->orderByDesc('kuota')
                    ->limit($limit + 1)
                    ->get($kolom);
            }

            if ($hasil->count() < $limit + 1) {
                $sisa = ($limit + 1) - $hasil->count();
                $sudahAdaIds = $hasil->pluck('id')->all();
                $tambahan = FormasiSeleksi::query()
                    ->where('jalur_ujian_id', $jalurId)
                    ->where('is_aktif', true)
                    ->when($sudahAdaIds !== [], fn ($q) => $q->whereNotIn('id', $sudahAdaIds))
                    ->orderByDesc('kuota')
                    ->limit($sisa)
                    ->get($kolom);
                $hasil = $hasil->concat($tambahan);
            }

            return $hasil->map(fn (FormasiSeleksi $f): array => [
                'id' => (int) $f->id,
                'nama_instansi' => (string) $f->nama_instansi,
                'nama_jabatan' => (string) $f->nama_jabatan,
                'provinsi' => (string) ($f->provinsi ?: 'Pusat / Nasional'),
                'region' => (string) ($f->region ?: 'Pusat / Nasional'),
                'kuota' => max(1, (int) $f->kuota),
                'skor_aman_estimasi' => (float) $f->skor_aman_estimasi,
            ])->all();
        });

        $kandidat = collect($kandidatArr)
            ->reject(fn (array $f): bool => $user->formasi_pilihan_id !== null && $f['id'] === (int) $user->formasi_pilihan_id)
            ->take($limit)
            ->values();

        if ($kandidat->isEmpty()) {
            return [];
        }

        $formasiIds = $kandidat->pluck('id')->all();
        $sesiPesaing = SesiUjian::query()
            ->whereIn('formasi_seleksi_id', $formasiIds)
            ->where('status', StatusSesiUjian::Selesai)
            ->where('integritas_bersih', true)
            ->where('user_id', '!=', $user->id)
            ->orderByDesc('total_skor')
            ->get(['formasi_seleksi_id', 'user_id', 'total_skor']);

        $perFormasi = [];
        foreach ($sesiPesaing as $s) {
            $fid = $s->formasi_seleksi_id;
            if (! isset($perFormasi[$fid][$s->user_id])) {
                $perFormasi[$fid][$s->user_id] = (float) $s->total_skor;
            }
        }

        return $kandidat->map(function (array $f) use ($perFormasi, $skorTerbaik): array {
            $daftarSkor = array_values($perFormasi[$f['id']] ?? []);
            $lebihTinggi = 0;
            foreach ($daftarSkor as $sk) {
                if ($sk > $skorTerbaik) {
                    $lebihTinggi++;
                }
            }

            $peringkatSimulasi = $lebihTinggi + 1;
            $totalPesaing = count($daftarSkor) + 1;
            $kuota = $f['kuota'];
            $batasSkb = $kuota * 3;

            $zona = match (true) {
                $peringkatSimulasi <= $kuota => 'Zona Aman Kuota',
                $peringkatSimulasi <= $batasSkb => 'Zona Lolos SKB',
                default => 'Perlu Tingkatkan',
            };

            return [
                'id' => $f['id'],
                'instansi' => $f['nama_instansi'],
                'jabatan' => $f['nama_jabatan'],
                'provinsi' => $f['provinsi'],
                'region' => $f['region'],
                'kuota' => $kuota,
                'peringkat_simulasi' => $peringkatSimulasi,
                'total_pesaing' => $totalPesaing,
                'zona' => $zona,
                'selisih_estimasi' => round($skorTerbaik - $f['skor_aman_estimasi'], 1),
            ];
        })->values()->all();
    }

    public function invalidateCache(int $jalurId): void
    {
        $versiKey = "jebolin:peringkat:{$jalurId}:versi";
        Cache::forever($versiKey, ((int) Cache::get($versiKey, 1)) + 1);
    }

    /**
     * Hitung rata-rata skor SELURUH peserta sesi bersih di formasi ini (tanpa bias limit Top 10).
     *
     * @return array{rata: ?float, total: int}
     */
    public function ambilRataSkorFormasi(FormasiSeleksi $formasi): array
    {
        $versi = $this->versiSaatIni("jebolin:peringkat_formasi:{$formasi->id}:versi");
        $cacheKey = "jebolin:peringkat_formasi:{$formasi->id}:v{$versi}";

        /** @var list<array{user_id: int, skor: float}> $semuaBaris */
        $semuaBaris = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($formasi): array {
            $sesi = SesiUjian::query()
                ->with(['user:id,name,formasi_pilihan_id', 'paketTryout:id,judul'])
                ->where('status', StatusSesiUjian::Selesai)
                ->where('integritas_bersih', true)
                ->where('formasi_seleksi_id', $formasi->id)
                ->whereHas('user', fn ($q) => $q->where('formasi_pilihan_id', $formasi->id))
                ->orderByDesc('total_skor')
                ->orderBy('selesai_pada')
                ->get();

            $terbaikPerUser = [];
            foreach ($sesi as $item) {
                if (isset($terbaikPerUser[$item->user_id])) {
                    continue;
                }
                $terbaikPerUser[$item->user_id] = [
                    'user_id' => $item->user_id,
                    'nama_asli' => (string) ($item->user?->name ?? 'Peserta'),
                    'nama_sensor' => $this->sensorNama((string) ($item->user?->name ?? 'Peserta')),
                    'label' => (string) ($item->paketTryout?->judul ?? 'Tryout'),
                    'skor' => (float) $item->total_skor,
                    'maks' => (float) $item->skor_maksimal,
                ];
            }

            return array_values($terbaikPerUser);
        });

        $total = count($semuaBaris);
        if ($total === 0) {
            return ['rata' => null, 'total' => 0];
        }

        $jumlah = 0.0;
        foreach ($semuaBaris as $row) {
            $jumlah += (float) ($row['skor'] ?? 0);
        }

        return [
            'rata' => round($jumlah / $total, 2),
            'total' => $total,
        ];
    }

    public function invalidateCacheFormasi(?int $formasiId): void
    {
        if (! $formasiId) {
            return;
        }
        $versiKey = "jebolin:peringkat_formasi:{$formasiId}:versi";
        Cache::forever($versiKey, ((int) Cache::get($versiKey, 1)) + 1);

        $detailVersiKey = "jebolin:detail_persaingan_formasi:{$formasiId}:versi";
        Cache::forever($detailVersiKey, ((int) Cache::get($detailVersiKey, 1)) + 1);
    }

    private function versiSaatIni(string $versiKey): int
    {
        return (int) Cache::get($versiKey, 1);
    }

    public function sensorNama(string $nama): string
    {
        $bagian = preg_split('/\s+/', trim($nama)) ?: [];

        return collect($bagian)
            ->map(function (string $kata): string {
                $panjang = mb_strlen($kata);
                if ($panjang <= 2) {
                    return mb_substr($kata, 0, 1).'*';
                }
                if ($panjang <= 4) {
                    return mb_substr($kata, 0, 1).str_repeat('*', $panjang - 2).mb_substr($kata, -1);
                }

                return mb_substr($kata, 0, 2).str_repeat('*', min(3, $panjang - 3)).mb_substr($kata, -1);
            })
            ->implode(' ');
    }
}
