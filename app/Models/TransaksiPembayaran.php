<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiPembayaran extends Model
{
    protected $table = 'transaksi_pembayaran';

    protected $fillable = [
        'user_id',
        'paket_tryout_id',
        'nomor_invoice',
        'idempotency_key',
        'jenis_item',
        'nominal_rupiah',
        'jumlah_kredit',
        'provider',
        'payload_qris',
        'meta_json',
        'status',
        'diverifikasi_oleh',
        'catatan_verifikasi',
        'dibayar_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'nominal_rupiah' => 'integer',
            'jumlah_kredit' => 'integer',
            'meta_json' => 'array',
            'dibayar_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function paketTryout(): BelongsTo
    {
        return $this->belongsTo(PaketTryout::class);
    }

    public function verifikator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diverifikasi_oleh');
    }
}
