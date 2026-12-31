<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class KunjunganWeb extends Model
{
    protected $table = 'kunjungan_web';

    public $timestamps = false;

    protected $fillable = [
        'ip_address',
        'path',
        'method',
        'referer_host',
        'referer_url',
        'perangkat',
        'user_agent',
        'user_id',
        'is_klik_cta',
        'dibuat_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_klik_cta' => 'boolean',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
