<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KunciHalamanPublik extends Model
{
    protected $table = 'kunci_halaman_publik';

    protected $fillable = [
        'kunci',
        'nama_halaman',
        'grup',
        'path_url',
        'terkunci',
        'pesan_kunci',
        'diperbarui_oleh',
    ];

    protected function casts(): array
    {
        return [
            'terkunci' => 'boolean',
        ];
    }

    public function diperbaruiOleh(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diperbarui_oleh');
    }
}
