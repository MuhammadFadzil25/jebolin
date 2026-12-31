<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JawabanPeserta extends Model
{
    protected $table = 'jawaban_peserta';

    protected $fillable = [
        'sesi_ujian_id',
        'soal_id',
        'opsi_terpilih_id',
        'skor_diperoleh',
        'is_benar',
        'durasi_detik',
        'jumlah_ganti_jawaban',
        'ganti_benar_ke_salah',
        'ditandai_ragu',
        'opsi_dicoret_json',
        'status_evaluasi',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'skor_diperoleh' => 'float',
            'is_benar' => 'boolean',
            'durasi_detik' => 'integer',
            'jumlah_ganti_jawaban' => 'integer',
            'ganti_benar_ke_salah' => 'boolean',
            'ditandai_ragu' => 'boolean',
            'opsi_dicoret_json' => 'array',
        ];
    }

    public function sesiUjian(): BelongsTo
    {
        return $this->belongsTo(SesiUjian::class);
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class);
    }

    public function opsiTerpilih(): BelongsTo
    {
        return $this->belongsTo(OpsiJawaban::class, 'opsi_terpilih_id');
    }
}
