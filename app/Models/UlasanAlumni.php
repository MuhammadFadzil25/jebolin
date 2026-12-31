<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UlasanAlumni extends Model
{
    protected $table = 'ulasan_alumni';

    protected $fillable = [
        'user_id',
        'jalur_ujian_id',
        'nama_tampil',
        'foto_cutout_path',
        'instansi_tujuan',
        'tahun_lulus',
        'skor_awal',
        'skor_akhir',
        'rating',
        'komentar',
        'is_terverifikasi',
        'is_tampil',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tahun_lulus' => 'integer',
            'skor_awal' => 'integer',
            'skor_akhir' => 'integer',
            'rating' => 'integer',
            'is_terverifikasi' => 'boolean',
            'is_tampil' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function jalurUjian(): BelongsTo
    {
        return $this->belongsTo(JalurUjian::class);
    }
}
