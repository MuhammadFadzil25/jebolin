<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RiwayatSkorFormasi2024 extends Model
{
    protected $table = 'riwayat_skor_formasi_2024';

    protected $fillable = [
        'nama_instansi',
        'kata_kunci_jabatan',
        'nama_jabatan_acuan',
        'jenjang',
        'kuota_2024',
        'peserta_skd_2024',
        'rasio_2024',
        'skor_pl_terendah',
        'skor_pl_median',
        'skor_pl_tertinggi',
        'skor_integrasi_terendah',
        'sumber_dokumen',
        'tahun_seleksi',
    ];

    protected function casts(): array
    {
        return [
            'kuota_2024' => 'integer',
            'peserta_skd_2024' => 'integer',
            'rasio_2024' => 'float',
            'skor_pl_terendah' => 'integer',
            'skor_pl_median' => 'integer',
            'skor_pl_tertinggi' => 'integer',
            'skor_integrasi_terendah' => 'float',
            'tahun_seleksi' => 'integer',
        ];
    }
}
