<?php

namespace App\Models;

use App\Enums\MetodeSkoring;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SubtesUjian extends Model
{
    protected $table = 'subtes_ujian';

    protected $fillable = [
        'jalur_ujian_id',
        'kode',
        'nama',
        'metode_skoring',
        'ambang_batas',
        'skor_maksimal',
        'urutan',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metode_skoring' => MetodeSkoring::class,
            'ambang_batas' => 'integer',
            'skor_maksimal' => 'integer',
            'urutan' => 'integer',
        ];
    }

    public function jalurUjian(): BelongsTo
    {
        return $this->belongsTo(JalurUjian::class);
    }

    public function topikMateri(): HasMany
    {
        return $this->hasMany(TopikMateri::class);
    }
}
