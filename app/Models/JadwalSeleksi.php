<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalSeleksi extends Model
{
    protected $table = 'jadwal_seleksi';

    protected $fillable = [
        'jalur_ujian_id',
        'judul_tahap',
        'keterangan',
        'mulai_pada',
        'selesai_pada',
        'sumber_resmi_url',
        'is_aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'mulai_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'is_aktif' => 'boolean',
        ];
    }

    public function jalurUjian(): BelongsTo
    {
        return $this->belongsTo(JalurUjian::class);
    }
}
