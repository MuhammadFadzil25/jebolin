<?php

namespace App\Models;

use App\Enums\StatusSesiUjian;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SesiUjian extends Model
{
    protected $table = 'sesi_ujian';

    protected $fillable = [
        'user_id',
        'paket_tryout_id',
        'formasi_seleksi_id',
        'status',
        'mulai_pada',
        'batas_akhir_pada',
        'selesai_pada',
        'total_skor',
        'skor_maksimal',
        'rincian_subtes_json',
        'lulus_ambang_batas',
        'persentil_nasional',
        'jumlah_pelanggaran',
        'maks_pelanggaran',
        'log_pelanggaran_json',
        'integritas_bersih',
        'alasan_selesai',
        'kode_verifikasi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => StatusSesiUjian::class,
            'mulai_pada' => 'datetime',
            'batas_akhir_pada' => 'datetime',
            'selesai_pada' => 'datetime',
            'total_skor' => 'float',
            'skor_maksimal' => 'float',
            'rincian_subtes_json' => 'array',
            'lulus_ambang_batas' => 'boolean',
            'persentil_nasional' => 'integer',
            'jumlah_pelanggaran' => 'integer',
            'maks_pelanggaran' => 'integer',
            'log_pelanggaran_json' => 'array',
            'integritas_bersih' => 'boolean',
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

    public function formasiSeleksi(): BelongsTo
    {
        return $this->belongsTo(FormasiSeleksi::class, 'formasi_seleksi_id');
    }

    public function jawabanPeserta(): HasMany
    {
        return $this->hasMany(JawabanPeserta::class);
    }
}
