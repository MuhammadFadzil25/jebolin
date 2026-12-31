<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PerbandinganMateri extends Model
{
    protected $table = 'perbandingan_materi';

    protected $fillable = [
        'jalur_ujian_id',
        'subtes_kode',
        'nama_modul',
        'tahun_lama',
        'materi_lama',
        'tahun_baru',
        'materi_baru',
        'status_perubahan',
        'catatan_analis',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun_lama' => 'integer',
            'tahun_baru' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function jalurUjian(): BelongsTo
    {
        return $this->belongsTo(JalurUjian::class);
    }
}
