<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AksiNyata extends Model
{
    protected $table = 'aksi_nyata';

    protected $fillable = [
        'slug',
        'judul',
        'kategori',
        'ringkasan',
        'dampak_angka',
        'tanggal_kegiatan',
        'lokasi',
        'is_tampil',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tanggal_kegiatan' => 'date',
            'is_tampil' => 'boolean',
            'urutan' => 'integer',
        ];
    }
}
