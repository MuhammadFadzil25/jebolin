<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DompetKredit extends Model
{
    public $timestamps = false;

    protected $table = 'dompet_kredit';

    protected $fillable = [
        'user_id',
        'saldo_kredit',
        'saldo_rupiah',
        'diperbarui_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'saldo_kredit' => 'integer',
            'saldo_rupiah' => 'integer',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiKredit::class)->latest('dibuat_pada');
    }
}
