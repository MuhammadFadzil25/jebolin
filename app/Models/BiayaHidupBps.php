<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BiayaHidupBps extends Model
{
    protected $table = 'biaya_hidup_bps';

    protected $fillable = [
        'provinsi',
        'region',
        'pengeluaran_2024',
        'pengeluaran_2025',
        'estimasi_2026',
        'makanan_2025',
        'non_makanan_2025',
        'biaya_hidup_lajang_kota',
        'sumber_bps',
    ];

    protected function casts(): array
    {
        return [
            'pengeluaran_2024' => 'integer',
            'pengeluaran_2025' => 'integer',
            'estimasi_2026' => 'integer',
            'makanan_2025' => 'integer',
            'non_makanan_2025' => 'integer',
            'biaya_hidup_lajang_kota' => 'integer',
        ];
    }
}
