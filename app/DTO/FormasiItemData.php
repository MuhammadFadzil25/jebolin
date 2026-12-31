<?php

namespace App\DTO;

readonly class FormasiItemData
{
    /**
     * @param  list<array{nama: string, wajib: bool}>  $persyaratan
     */
    public function __construct(
        public int $id,
        public string $formasiId,
        public string $jalurSlug,
        public string $insNm,
        public string $jpNama,
        public string $pendidikanNm,
        public string $lokasiNm,
        public int $jmlFormasi,
        public ?int $gajiMin,
        public ?int $gajiMax,
        public float $skorAmanEstimasi,
        public string $sumberData,
        public ?string $logoUrl = null,
        public ?string $namaEvent = null,
        public ?string $jenisPengadaan = null,
        public ?string $jenisFormasi = null,
        public ?string $jabatanKode = null,
        public ?string $groupPendidikan = null,
        public bool $isDisabilitas = false,
        public ?int $usiaMin = null,
        public ?int $usiaMax = null,
        public ?string $jobdesc = null,
        public bool $isButuhStr = false,
        public array $persyaratan = [],
        public ?string $provinsi = null,
        public ?string $kabupatenKota = null,
        public ?string $region = null,
    ) {}

    public static function logoUntukInstansi(string $namaInstansi): string
    {
        /** @var array<string, string> $peta */
        $peta = config('jebolin.instansi_logos', []);
        $lower = strtolower($namaInstansi);

        foreach ($peta as $kataKunci => $path) {
            if (str_contains($lower, strtolower($kataKunci))) {
                $abs = public_path(ltrim($path, '/'));
                if (file_exists($abs)) {
                    return $path;
                }
            }
        }

        if (file_exists(public_path('images/instansi/pancasila.webp'))) {
            return '/images/instansi/pancasila.webp';
        }

        return '/images/instansi/pemkab.png';
    }

    public static function portalUntukInstansi(string $namaInstansi): ?string
    {
        /** @var array<string, string> $peta */
        $peta = config('jebolin.instansi_portals', []);
        $lower = strtolower($namaInstansi);

        foreach ($peta as $kataKunci => $url) {
            if (str_contains($lower, strtolower($kataKunci))) {
                return $url;
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $gajiLabel = 'Sesuai ketentuan instansi';
        if ($this->gajiMin) {
            $min = number_format($this->gajiMin, 0, ',', '.');
            $max = number_format($this->gajiMax ?? $this->gajiMin, 0, ',', '.');
            $gajiLabel = "Rp{$min} – Rp{$max}";
        }

        $usiaLabel = 'Sesuai ketentuan instansi';
        if ($this->usiaMin && $this->usiaMax) {
            $usiaLabel = "{$this->usiaMin} – {$this->usiaMax} tahun";
        } elseif ($this->usiaMax) {
            $usiaLabel = "Maks {$this->usiaMax} tahun";
        } elseif ($this->usiaMin) {
            $usiaLabel = "Min {$this->usiaMin} tahun";
        }

        return [
            'id' => $this->id,
            'formasi_id' => $this->formasiId,
            'jalur_slug' => $this->jalurSlug,
            'nama_event' => $this->namaEvent,
            'jenis_pengadaan' => $this->jenisPengadaan,
            'jenis_formasi' => $this->jenisFormasi ?? 'UMUM',
            'jabatan_kode' => $this->jabatanKode,
            'ins_nm' => $this->insNm,
            'jp_nama' => $this->jpNama,
            'group_pendidikan' => $this->groupPendidikan,
            'pendidikan_nm' => $this->pendidikanNm,
            'lokasi_nm' => $this->lokasiNm,
            'provinsi' => $this->provinsi ?? 'Pusat / Nasional',
            'kabupaten_kota' => $this->kabupatenKota,
            'region' => $this->region ?? 'Pusat / Nasional',
            'is_disabilitas' => $this->isDisabilitas,
            'jml_formasi' => $this->jmlFormasi,
            'usia_min' => $this->usiaMin,
            'usia_max' => $this->usiaMax,
            'usia_label' => $usiaLabel,
            'gaji_min' => $this->gajiMin,
            'gaji_max' => $this->gajiMax,
            'gaji_label' => $gajiLabel,
            'jobdesc' => $this->jobdesc,
            'is_butuh_str' => $this->isButuhStr,
            'persyaratan' => $this->persyaratan,
            'skor_aman_estimasi' => $this->skorAmanEstimasi,
            'sumber_data' => $this->sumberData,
            'logo_url' => $this->logoUrl ?? self::logoUntukInstansi($this->insNm),
            'portal_url' => self::portalUntukInstansi($this->insNm),
        ];
    }
}
