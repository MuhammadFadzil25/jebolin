<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MitraLulusan extends Model
{
    protected $table = 'mitra_lulusan';

    protected $fillable = [
        'jalur_ujian_id',
        'nama_instansi',
        'kategori',
        'logo_path',
        'jumlah_lulusan',
        'is_tampil',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_lulusan' => 'integer',
            'is_tampil' => 'boolean',
            'urutan' => 'integer',
        ];
    }

    public function jalurUjian(): BelongsTo
    {
        return $this->belongsTo(JalurUjian::class);
    }
}
