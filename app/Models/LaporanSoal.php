<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LaporanSoal extends Model
{
    protected $table = 'laporan_soal';

    protected $fillable = [
        'user_id',
        'soal_id',
        'sesi_ujian_id',
        'kategori',
        'catatan',
        'status',
        'ditinjau_oleh',
        'catatan_admin',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class);
    }

    public function sesiUjian(): BelongsTo
    {
        return $this->belongsTo(SesiUjian::class);
    }

    public function peninjau(): BelongsTo
    {
        return $this->belongsTo(User::class, 'ditinjau_oleh');
    }

    public function labelKategori(): string
    {
        return match ($this->kategori) {
            'kunci_salah' => 'Kunci Jawaban Meragukan',
            'soal_ambigu' => 'Redaksi Soal Ambigu',
            'typo' => 'Kesalahan Ketik / Format',
            default => 'Catatan Lainnya',
        };
    }
}
