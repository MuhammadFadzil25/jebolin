<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AksesPaketUser extends Model
{
    protected $table = 'akses_paket_user';

    protected $fillable = [
        'user_id',
        'paket_tryout_id',
        'transaksi_pembayaran_id',
        'sumber',
        'aktif_mulai',
        'aktif_sampai',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'aktif_mulai' => 'datetime',
            'aktif_sampai' => 'datetime',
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

    public function transaksiPembayaran(): BelongsTo
    {
        return $this->belongsTo(TransaksiPembayaran::class);
    }
}
