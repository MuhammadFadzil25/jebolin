<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BukuKesalahan extends Model
{
    protected $table = 'buku_kesalahan';

    protected $fillable = [
        'user_id',
        'soal_id',
        'topik_materi_id',
        'sumber_sesi_id',
        'alasan_masuk',
        'jumlah_salah',
        'sudah_dikuasai',
        'tahap_penguasaan',
        'jadwal_ulang_berikutnya',
        'terakhir_diulang_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'jumlah_salah' => 'integer',
            'sudah_dikuasai' => 'boolean',
            'tahap_penguasaan' => 'integer',
            'jadwal_ulang_berikutnya' => 'datetime',
            'terakhir_diulang_pada' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class);
    }

    public function topikMateri(): BelongsTo
    {
        return $this->belongsTo(TopikMateri::class);
    }
}
