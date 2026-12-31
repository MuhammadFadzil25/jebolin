<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FormasiSeleksi extends Model
{
    protected $table = 'formasi_seleksi';

    protected $fillable = [
        'jalur_ujian_id',
        'kode_eksternal',
        'event_id',
        'nama_event',
        'jenis_pengadaan',
        'jenis_formasi',
        'jabatan_kode',
        'nama_instansi',
        'nama_jabatan',
        'group_pendidikan',
        'jenjang_kode',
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
        'jobdesc',
        'is_butuh_str',
        'persyaratan_json',
        'skor_aman_estimasi',
        'sumber_data',
        'is_aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kuota' => 'integer',
            'usia_min' => 'integer',
            'usia_max' => 'integer',
            'gaji_min' => 'integer',
            'gaji_max' => 'integer',
            'is_disabilitas' => 'boolean',
            'is_butuh_str' => 'boolean',
            'persyaratan_json' => 'array',
            'skor_aman_estimasi' => 'float',
            'is_aktif' => 'boolean',
        ];
    }

    public function jalurUjian(): BelongsTo
    {
        return $this->belongsTo(JalurUjian::class);
    }

    public function sesiUjian(): HasMany
    {
        return $this->hasMany(SesiUjian::class);
    }

    public function rentangGajiLabel(): string
    {
        if (! $this->gaji_min && ! $this->gaji_max) {
            return 'Sesuai ketentuan instansi';
        }

        $min = number_format((int) $this->gaji_min, 0, ',', '.');
        $max = number_format((int) ($this->gaji_max ?? $this->gaji_min), 0, ',', '.');

        return "Rp{$min} – Rp{$max}";
    }

    public function rentangUsiaLabel(): string
    {
        if (! $this->usia_min && ! $this->usia_max) {
            return 'Sesuai ketentuan instansi';
        }

        if ($this->usia_min && $this->usia_max) {
            return "{$this->usia_min} – {$this->usia_max} tahun";
        }

        return $this->usia_max ? "Maks {$this->usia_max} tahun" : "Min {$this->usia_min} tahun";
    }

    /**
     * @return list<array{nama: string, wajib: bool}>
     */
    public function daftarPersyaratan(): array
    {
        $raw = is_array($this->persyaratan_json) ? $this->persyaratan_json : [];
        $hasil = [];

        foreach ($raw as $item) {
            if (! is_array($item)) {
                continue;
            }
            $nama = trim((string) ($item['nama'] ?? ''));
            if ($nama === '') {
                continue;
            }
            $hasil[] = [
                'nama' => $nama,
                'wajib' => (bool) ($item['wajib'] ?? $item['mandatory'] ?? true),
            ];
        }

        return $hasil;
    }
}
