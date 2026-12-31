<?php

namespace App\Models;

use App\Enums\JenisMutasiKredit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiKredit extends Model
{
    public $timestamps = false;

    protected $table = 'mutasi_kredit';

    protected $fillable = [
        'dompet_kredit_id',
        'jenis',
        'nominal_kredit',
        'saldo_sebelum',
        'saldo_sesudah',
        'referensi_tipe',
        'referensi_id',
        'keterangan',
        'dibuat_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jenis' => JenisMutasiKredit::class,
            'nominal_kredit' => 'integer',
            'saldo_sebelum' => 'integer',
            'saldo_sesudah' => 'integer',
            'dibuat_pada' => 'datetime',
        ];
    }

    public function dompetKredit(): BelongsTo
    {
        return $this->belongsTo(DompetKredit::class);
    }
}
