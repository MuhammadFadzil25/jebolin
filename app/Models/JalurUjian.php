<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JalurUjian extends Model
{
    protected $table = 'jalur_ujian';

    protected $fillable = [
        'slug',
        'label',
        'nama_sub_brand',
        'warna_primer',
        'warna_aksen',
        'judul_hero',
        'metadata_hero',
        'skala_skor_label',
        'catatan_paket',
        'is_aktif',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_aktif' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function subtesUjian(): HasMany
    {
        return $this->hasMany(SubtesUjian::class)->orderBy('urutan');
    }

    public function paketTryout(): HasMany
    {
        return $this->hasMany(PaketTryout::class);
    }

    public function jadwalSeleksi(): HasMany
    {
        return $this->hasMany(JadwalSeleksi::class)->orderBy('mulai_pada');
    }

    public function formasiSeleksi(): HasMany
    {
        return $this->hasMany(FormasiSeleksi::class);
    }

    public function ulasanAlumni(): HasMany
    {
        return $this->hasMany(UlasanAlumni::class);
    }

    public function perbandinganMateri(): HasMany
    {
        return $this->hasMany(PerbandinganMateri::class)->orderBy('urutan');
    }
}
