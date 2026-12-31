<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TopikMateri extends Model
{
    protected $table = 'topik_materi';

    protected $fillable = [
        'subtes_ujian_id',
        'slug',
        'nama',
    ];

    public function subtesUjian(): BelongsTo
    {
        return $this->belongsTo(SubtesUjian::class);
    }

    public function soal(): HasMany
    {
        return $this->hasMany(Soal::class);
    }
}
