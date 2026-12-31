<?php

namespace App\Services\Formasi;

use Illuminate\Support\Str;

class ParserWilayahFormasiService
{
    /**
     * Peta provinsi Indonesia ke region kepulauan.
     *
     * @var array<string, string>
     */
    private const PROVINSI_KE_REGION = [
        'Aceh' => 'Sumatera',
        'Sumatera Utara' => 'Sumatera',
        'Sumatera Barat' => 'Sumatera',
        'Riau' => 'Sumatera',
        'Kepulauan Riau' => 'Sumatera',
        'Jambi' => 'Sumatera',
        'Sumatera Selatan' => 'Sumatera',
        'Kepulauan Bangka Belitung' => 'Sumatera',
        'Bengkulu' => 'Sumatera',
        'Lampung' => 'Sumatera',
        'DKI Jakarta' => 'Jawa',
        'Jawa Barat' => 'Jawa',
        'Banten' => 'Jawa',
        'Jawa Tengah' => 'Jawa',
        'DI Yogyakarta' => 'Jawa',
        'Jawa Timur' => 'Jawa',
        'Bali' => 'Bali-Nusra',
        'Nusa Tenggara Barat' => 'Bali-Nusra',
        'Nusa Tenggara Timur' => 'Bali-Nusra',
        'Kalimantan Barat' => 'Kalimantan',
        'Kalimantan Tengah' => 'Kalimantan',
        'Kalimantan Selatan' => 'Kalimantan',
        'Kalimantan Timur' => 'Kalimantan',
        'Kalimantan Utara' => 'Kalimantan',
        'Sulawesi Utara' => 'Sulawesi',
        'Gorontalo' => 'Sulawesi',
        'Sulawesi Tengah' => 'Sulawesi',
        'Sulawesi Barat' => 'Sulawesi',
        'Sulawesi Selatan' => 'Sulawesi',
        'Sulawesi Tenggara' => 'Sulawesi',
        'Maluku' => 'Maluku-Papua',
        'Maluku Utara' => 'Maluku-Papua',
        'Papua Barat Daya' => 'Maluku-Papua',
        'Papua Pegunungan' => 'Maluku-Papua',
        'Papua Selatan' => 'Maluku-Papua',
        'Papua Tengah' => 'Maluku-Papua',
        'Papua Barat' => 'Maluku-Papua',
        'Papua' => 'Maluku-Papua',
    ];

    /**
     * Singkatan provinsi populer di SSCASN.
     *
     * @var array<string, string>
     */
    private const SINGKATAN_PROVINSI = [
        'sumut' => 'Sumatera Utara',
        'sumbar' => 'Sumatera Barat',
        'kepri' => 'Kepulauan Riau',
        'kep. riau' => 'Kepulauan Riau',
        'sumsel' => 'Sumatera Selatan',
        'babel' => 'Kepulauan Bangka Belitung',
        'jabar' => 'Jawa Barat',
        'jateng' => 'Jawa Tengah',
        'jatim' => 'Jawa Timur',
        'ntb' => 'Nusa Tenggara Barat',
        'ntt' => 'Nusa Tenggara Timur',
        'kalbar' => 'Kalimantan Barat',
        'kalteng' => 'Kalimantan Tengah',
        'kalsel' => 'Kalimantan Selatan',
        'kaltim' => 'Kalimantan Timur',
        'kaltara' => 'Kalimantan Utara',
        'sulut' => 'Sulawesi Utara',
        'sulteng' => 'Sulawesi Tengah',
        'sulbar' => 'Sulawesi Barat',
        'sulsel' => 'Sulawesi Selatan',
        'sultra' => 'Sulawesi Tenggara',
        'malut' => 'Maluku Utara',
    ];

    /** @var array<string, string>|null */
    private static ?array $cacheProvinsiUrutPanjang = null;

    /** @var array<string, string>|null */
    private static ?array $cacheKabKotaUrutPanjang = null;

    /**
     * @return array{provinsi: string, kabupaten_kota: string|null, region: string}
     */
    public function parse(?string $lokasiPenempatan, ?string $namaInstansi = null): array
    {
        $teksAsli = trim((string) $lokasiPenempatan);
        $lower = strtolower($teksAsli);

        $kabKota = $this->ekstrakKabupatenKota($teksAsli, $lower);

        // 1. Cocokkan nama provinsi resmi (diurutkan terpanjang -> terpendek)
        $provinsiUrut = $this->ambilProvinsiUrutPanjang();
        foreach ($provinsiUrut as $provinsi => $region) {
            if (preg_match('/\b'.preg_quote(strtolower($provinsi), '/').'\b/i', $lower) === 1) {
                return [
                    'provinsi' => $provinsi,
                    'kabupaten_kota' => $kabKota,
                    'region' => $region,
                ];
            }
        }

        // 2. Cocokkan seluruh 514+ kabupaten/kota Indonesia (diurutkan terpanjang -> terpendek)
        $kabPeta = $this->ambilKabKotaUrutPanjang();
        foreach ($kabPeta as $alias => $provinsi) {
            if (preg_match('/\b'.preg_quote($alias, '/').'\b/i', $lower) === 1) {
                return [
                    'provinsi' => $provinsi,
                    'kabupaten_kota' => $kabKota ?? $this->rapikanNamaKabKota($alias),
                    'region' => self::PROVINSI_KE_REGION[$provinsi] ?? 'Pusat / Nasional',
                ];
            }
        }

        // 3. Cocokkan singkatan provinsi populer (Sumut, Jabar, Kaltim, dsb.)
        foreach (self::SINGKATAN_PROVINSI as $singkat => $provinsi) {
            if (preg_match('/\b'.preg_quote($singkat, '/').'\b/i', $lower) === 1) {
                return [
                    'provinsi' => $provinsi,
                    'kabupaten_kota' => $kabKota,
                    'region' => self::PROVINSI_KE_REGION[$provinsi] ?? 'Pusat / Nasional',
                ];
            }
        }

        // 4. Fallback bila nama instansi menyebutkan provinsi eksplisit
        $instansiLower = strtolower((string) $namaInstansi);
        foreach ($provinsiUrut as $provinsi => $region) {
            if (preg_match('/\b'.preg_quote(strtolower($provinsi), '/').'\b/i', $instansiLower) === 1) {
                return [
                    'provinsi' => $provinsi,
                    'kabupaten_kota' => $kabKota,
                    'region' => $region,
                ];
            }
        }

        return [
            'provinsi' => 'Pusat / Nasional',
            'kabupaten_kota' => $kabKota,
            'region' => 'Pusat / Nasional',
        ];
    }

    private function ekstrakKabupatenKota(string $teksAsli, string $lower): ?string
    {
        // Pola KPPG BGN: "KPPG Kelas II Pidie", "KPPG Kelas II Cianjur 1", "KPPG Kelas I Aceh"
        if (preg_match('/\bKPPG\s+Kelas\s+(?:I|II|III)\s+([^|,\-\)]+?)(?:\s+\d+)?(?:\s*[|,\-\)]|$)/i', $teksAsli, $m)) {
            $nama = trim($m[1]);
            // Jangan jadikan nama provinsi tunggal sebagai kabupaten/kota (mis. "KPPG Kelas I Aceh")
            if ($nama !== '' && ! isset(self::PROVINSI_KE_REGION[Str::title(strtolower($nama))])) {
                return $this->rapikanNamaKabKota($nama);
            }
        }

        // Pola standar "Kab. X", "Kabupaten X", "Kota X"
        if (preg_match('/\b(Kab(?:\.|upaten)?|Kota)\s+([A-Za-z][A-Za-z\s\-]{1,42}?)(?:\s*[|,\/\-\)]|$)/i', $teksAsli, $m)) {
            $prefix = str_starts_with(strtolower($m[1]), 'kota') ? 'Kota ' : 'Kab. ';
            $nama = trim(preg_replace('/\s+/', ' ', $m[2]) ?? '');
            if ($nama !== '') {
                return $prefix.$this->rapikanNamaKabKota($nama);
            }
        }

        // Pola kab/kota terpanjang bila belum tertangkap regex di atas (contoh: "BPS Provinsi Aceh" -> null, "RSUD ... Aceh Besar" -> "Aceh Besar")
        if (! preg_match('/^provinsi\s+/i', $teksAsli)) {
            $kabPeta = $this->ambilKabKotaUrutPanjang();
            foreach ($kabPeta as $alias => $provinsi) {
                if (in_array($alias, ['aceh', 'jambi', 'bengkulu', 'bali', 'gorontalo', 'papua', 'maluku', 'jakarta', 'dki jakarta', 'lampung', 'banten'], true)) {
                    continue;
                }
                if (strtolower($alias) === strtolower($provinsi)) {
                    continue;
                }
                if (preg_match('/\b'.preg_quote($alias, '/').'\b/i', $lower) === 1) {
                    return $this->rapikanNamaKabKota($alias);
                }
            }
        }

        return null;
    }

    private function rapikanNamaKabKota(string $teks): string
    {
        $bersih = trim(preg_replace('/\s+/', ' ', str_replace(['kppg kelas ii ', 'kab. ', 'kabupaten '], '', strtolower($teks))) ?? '');
        if ($bersih === '') {
            return trim($teks);
        }

        $judul = Str::title($bersih);

        return str_replace([' Dan ', ' Di ', 'Dki '], [' dan ', ' di ', 'DKI '], $judul);
    }

    /**
     * @return array<string, string>
     */
    private function ambilProvinsiUrutPanjang(): array
    {
        if (self::$cacheProvinsiUrutPanjang !== null) {
            return self::$cacheProvinsiUrutPanjang;
        }

        $peta = self::PROVINSI_KE_REGION;
        uksort($peta, fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return self::$cacheProvinsiUrutPanjang = $peta;
    }

    /**
     * @return array<string, string>
     */
    private function ambilKabKotaUrutPanjang(): array
    {
        if (self::$cacheKabKotaUrutPanjang !== null) {
            return self::$cacheKabKotaUrutPanjang;
        }

        /** @var array<string, string> $raw */
        $raw = config('wilayah_indonesia.kabupaten_kota_ke_provinsi', []);
        uksort($raw, fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        return self::$cacheKabKotaUrutPanjang = $raw;
    }
}
