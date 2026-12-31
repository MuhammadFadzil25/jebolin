<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengumumanDashboard extends Model
{
    protected $table = 'pengumuman_dashboard';

    protected $fillable = [
        'jalur_slug',
        'judul',
        'isi',
        'tipe',
        'tautan_label',
        'tautan_url',
        'is_aktif',
        'urutan',
        'dibuat_oleh',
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

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }
}
