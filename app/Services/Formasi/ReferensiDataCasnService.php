<?php

namespace App\Services\Formasi;

use App\Models\BiayaHidupBps;
use App\Models\FormasiSeleksi;
use App\Models\KisiKisiSkbPanrb;
use App\Models\RiwayatSkorFormasi2024;
use App\Models\StatistikInstansiCasn;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class ReferensiDataCasnService
{
    public const CACHE_KEY_INSTANSI = 'jebolin:ref:statistik_instansi:v2';

    public const CACHE_KEY_RIWAYAT_2024 = 'jebolin:ref:riwayat_2024:v2';

    public const CACHE_KEY_KISI_PANRB = 'jebolin:ref:kisi_skb_panrb:v2';

    public const CACHE_KEY_BPS = 'jebolin:ref:biaya_hidup_bps:v2';

    public function invalidateCache(): void
    {
        Cache::forget(self::CACHE_KEY_INSTANSI);
        Cache::forget(self::CACHE_KEY_RIWAYAT_2024);
        Cache::forget(self::CACHE_KEY_KISI_PANRB);
        Cache::forget(self::CACHE_KEY_BPS);
    }

    /**
     * @return Collection<int, StatistikInstansiCasn>
     */
    public function semuaStatistikInstansi(): Collection
    {
        if (! Schema::hasTable('statistik_instansi_casn')) {
            return collect();
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = Cache::remember(
            self::CACHE_KEY_INSTANSI,
            now()->addHours(12),
            fn (): array => StatistikInstansiCasn::query()->get()->map(fn (StatistikInstansiCasn $m): array => $m->getAttributes())->all()
        );

        return StatistikInstansiCasn::hydrate($rows);
    }

    public function cariStatistikInstansi(string $namaInstansi): ?StatistikInstansiCasn
    {
        $lower = strtolower(trim($namaInstansi));
        if ($lower === '') {
            return null;
        }

        $semua = $this->semuaStatistikInstansi();
        if ($semua->isEmpty()) {
            return null;
        }

        foreach ($semua as $row) {
            if (strtolower(trim($row->nama_instansi)) === $lower) {
                return $row;
            }
        }

        $kandidat = null;
        $panjangTerbaik = 0;
        foreach ($semua as $row) {
            foreach ($row->kata_kunci_cocok ?? [] as $kw) {
                $kwLower = strtolower(trim((string) $kw));
                if ($kwLower !== '' && str_contains($lower, $kwLower) && mb_strlen($kwLower) > $panjangTerbaik) {
                    $kandidat = $row;
                    $panjangTerbaik = mb_strlen($kwLower);
                }
            }
        }

        return $kandidat;
    }

    public function cariRiwayatSkor2024(FormasiSeleksi $formasi): ?RiwayatSkorFormasi2024
    {
        if (! Schema::hasTable('riwayat_skor_formasi_2024')) {
            return null;
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = Cache::remember(
            self::CACHE_KEY_RIWAYAT_2024,
            now()->addHours(12),
            fn (): array => RiwayatSkorFormasi2024::query()->get()->map(fn (RiwayatSkorFormasi2024 $m): array => $m->getAttributes())->all()
        );

        $semua = RiwayatSkorFormasi2024::hydrate($rows);
        if ($semua->isEmpty()) {
            return null;
        }

        $statInstansi = $this->cariStatistikInstansi($formasi->nama_instansi);
        $namaInstansiLower = strtolower(trim($formasi->nama_instansi));
        $targetInstansiLower = $statInstansi ? strtolower(trim($statInstansi->nama_instansi)) : $namaInstansiLower;
        $jabatanLower = strtolower(trim($formasi->nama_jabatan));

        $kandidat = null;
        $panjangTerbaik = 0;

        foreach ($semua as $row) {
            $rowInsLower = strtolower(trim($row->nama_instansi));
            $instansiCocok = $rowInsLower === $namaInstansiLower
                || $rowInsLower === $targetInstansiLower
                || str_contains($namaInstansiLower, $rowInsLower)
                || str_contains($rowInsLower, $namaInstansiLower);

            if (! $instansiCocok) {
                continue;
            }

            $kw = strtolower(trim($row->kata_kunci_jabatan));
            if ($kw !== '' && str_contains($jabatanLower, $kw) && mb_strlen($kw) > $panjangTerbaik) {
                $kandidat = $row;
                $panjangTerbaik = mb_strlen($kw);
            }
        }

        return $kandidat;
    }

    public function cariKisiSkbPanrb(string $namaJabatan): ?KisiKisiSkbPanrb
    {
        if (! Schema::hasTable('kisi_kisi_skb_panrb')) {
            return null;
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = Cache::remember(
            self::CACHE_KEY_KISI_PANRB,
            now()->addHours(12),
            fn (): array => KisiKisiSkbPanrb::query()->get()->map(fn (KisiKisiSkbPanrb $m): array => $m->getAttributes())->all()
        );

        $semua = KisiKisiSkbPanrb::hydrate($rows);
        if ($semua->isEmpty()) {
            return null;
        }

        $jabatanLower = strtolower(trim($namaJabatan));
        $kandidat = null;
        $panjangTerbaik = 0;

        foreach ($semua as $row) {
            foreach ($row->kata_kunci_json ?? [] as $kw) {
                $kwLower = strtolower(trim((string) $kw));
                if ($kwLower !== '' && str_contains($jabatanLower, $kwLower) && mb_strlen($kwLower) > $panjangTerbaik) {
                    $kandidat = $row;
                    $panjangTerbaik = mb_strlen($kwLower);
                }
            }
        }

        return $kandidat;
    }

    public function cariBiayaHidupBps(?string $provinsi): ?BiayaHidupBps
    {
        if (! Schema::hasTable('biaya_hidup_bps')) {
            return null;
        }

        /** @var list<array<string, mixed>> $rows */
        $rows = Cache::remember(
            self::CACHE_KEY_BPS,
            now()->addHours(12),
            fn (): array => BiayaHidupBps::query()->get()->map(fn (BiayaHidupBps $m): array => $m->getAttributes())->all()
        );

        $semua = BiayaHidupBps::hydrate($rows);
        if ($semua->isEmpty()) {
            return null;
        }

        $provLower = strtolower(trim((string) $provinsi));
        if ($provLower === '' || $provLower === 'pusat / nasional') {
            return $semua->firstWhere('provinsi', 'DKI Jakarta') ?? $semua->first();
        }

        foreach ($semua as $row) {
            if (strtolower(trim($row->provinsi)) === $provLower) {
                return $row;
            }
        }

        foreach ($semua as $row) {
            $rowLower = strtolower(trim($row->provinsi));
            if (str_contains($provLower, $rowLower) || str_contains($rowLower, $provLower)) {
                return $row;
            }
        }

        return $semua->firstWhere('provinsi', 'DKI Jakarta') ?? $semua->first();
    }

    /**
     * Hitung estimasi THP Real Masa CPNS (80% Gapok + 80% Tukin + Uang Makan 22 hari) vs Biaya Hidup BPS.
     *
     * @return array<string, mixed>
     */
    public function hitungSimulasiThpBps(FormasiSeleksi $formasi, ?StatistikInstansiCasn $statInstansi = null): array
    {
        $statInstansi ??= $this->cariStatistikInstansi($formasi->nama_instansi);
        $bps = $this->cariBiayaHidupBps($formasi->provinsi);

        $gapokMap = config('jebolin.gaji_pokok_pp5_2024', []);
        $uangMakanCfg = config('jebolin.uang_makan_pmk_2026', []);
        $hariKerja = (int) ($uangMakanCfg['hari_kerja'] ?? 22);

        $jenjangUpper = strtoupper(trim((string) ($formasi->jenjang_kode ?: $formasi->kualifikasi_pendidikan)));
        $golongan = match (true) {
            str_contains($jenjangUpper, 'S-2') || str_contains($jenjangUpper, 'PROFESI') || str_contains($jenjangUpper, 'DOKTER') || str_contains($jenjangUpper, 'APOTEKER') => 'III/b',
            str_contains($jenjangUpper, 'S-1') || str_contains($jenjangUpper, 'D-IV') || str_contains($jenjangUpper, 'DIV') => 'III/a',
            str_contains($jenjangUpper, 'D-III') || str_contains($jenjangUpper, 'DIII') => 'II/c',
            default => 'II/a',
        };

        $gapok = (int) ($gapokMap[$golongan] ?? 2785700);
        $tarifUangMakan = str_starts_with($golongan, 'III')
            ? (int) ($uangMakanCfg['gol_3'] ?? 37000)
            : (int) ($uangMakanCfg['gol_1_2'] ?? 35000);
        $uangMakanBulanan = $tarifUangMakan * $hariKerja;

        $tukinBruto = match ($golongan) {
            'III/b' => (int) ($statInstansi?->tukin_kelas_9 ?? 0),
            'III/a' => (int) ($statInstansi?->tukin_kelas_8 ?? 0),
            'II/c' => (int) ($statInstansi?->tukin_kelas_7 ?? 0),
            default => (int) round(($statInstansi?->tukin_kelas_7 ?? 0) * 0.85),
        };

        $sumberTukin = $statInstansi?->perpres_tukin ?? 'Estimasi Standar RB Umum';
        if ($tukinBruto <= 0 && (int) $formasi->gaji_min > 0) {
            $tukinBruto = max(0, (int) round(((int) $formasi->gaji_min + (int) ($formasi->gaji_max ?: $formasi->gaji_min)) / 2) - $gapok);
            $sumberTukin = 'Diturunkan dari rentang penghasilan SSCASN';
        }
        if ($tukinBruto <= 0) {
            $tukinBruto = str_starts_with($golongan, 'III') ? 4595150 : 3500000;
        }

        $persenCpns = (int) ($statInstansi?->tukin_cpns_persen ?? 80);
        $gapokCpns = (int) round($gapok * 0.80);
        $tukinCpns = (int) round($tukinBruto * ($persenCpns / 100));

        $thpCpns = $gapokCpns + $tukinCpns + $uangMakanBulanan;
        $thpPnsPenuh = $gapok + $tukinBruto + $uangMakanBulanan;

        $bpsProvinsi = $bps?->provinsi ?? ($formasi->provinsi ?: 'DKI Jakarta');
        $bps2024 = (int) ($bps?->pengeluaran_2024 ?? 1500000);
        $bps2025 = (int) ($bps?->pengeluaran_2025 ?? 1580000);
        $bps2026 = (int) ($bps?->estimasi_2026 ?? 1630000);
        $biayaLajangKota = (int) ($bps?->biaya_hidup_lajang_kota ?? 3000000);

        $surplusCpns = $thpCpns - $biayaLajangKota;
        $statusKenyamanan = match (true) {
            $surplusCpns >= 2500000 => 'Sangat Nyaman',
            $surplusCpns >= 1000000 => 'Nyaman / Menabung',
            $surplusCpns >= 0 => 'Cukup / Hemat',
            default => 'Ketat di Masa CPNS',
        };

        return [
            'golongan' => $golongan,
            'gapok_penuh' => $gapok,
            'gapok_cpns' => $gapokCpns,
            'tukin_bruto' => $tukinBruto,
            'tukin_cpns' => $tukinCpns,
            'uang_makan_bulanan' => $uangMakanBulanan,
            'uang_makan_harian' => $tarifUangMakan,
            'thp_cpns' => $thpCpns,
            'thp_pns_penuh' => $thpPnsPenuh,
            'perpres_tukin' => $sumberTukin,
            'regulasi_gapok' => (string) ($gapokMap['regulasi'] ?? 'PP No. 5 Tahun 2024'),
            'regulasi_uang_makan' => (string) ($uangMakanCfg['regulasi'] ?? 'PMK No. 32 Tahun 2025'),
            'bps_provinsi' => $bpsProvinsi,
            'bps_2024' => $bps2024,
            'bps_2025' => $bps2025,
            'bps_estimasi_2026' => $bps2026,
            'bps_makanan_2025' => (int) ($bps?->makanan_2025 ?? 0),
            'bps_non_makanan_2025' => (int) ($bps?->non_makanan_2025 ?? 0),
            'biaya_lajang_kota' => $biayaLajangKota,
            'surplus_cpns' => $surplusCpns,
            'status_kenyamanan' => $statusKenyamanan,
            'sumber_bps' => (string) ($bps?->sumber_bps ?? 'BPS Susenas 2024–2025'),
        ];
    }

    /**
     * @return array{instansi: int, riwayat_2024: int, kisi_panrb: int, provinsi_bps: int}
     */
    public function ringkasanJumlahData(): array
    {
        return [
            'instansi' => Schema::hasTable('statistik_instansi_casn') ? $this->semuaStatistikInstansi()->count() : 0,
            'riwayat_2024' => Schema::hasTable('riwayat_skor_formasi_2024') ? RiwayatSkorFormasi2024::query()->count() : 0,
            'kisi_panrb' => Schema::hasTable('kisi_kisi_skb_panrb') ? KisiKisiSkbPanrb::query()->count() : 0,
            'provinsi_bps' => Schema::hasTable('biaya_hidup_bps') ? BiayaHidupBps::query()->count() : 0,
        ];
    }
}
