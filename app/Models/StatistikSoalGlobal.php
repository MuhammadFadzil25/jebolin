<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StatistikSoalGlobal extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'soal_id';

    protected $table = 'statistik_soal_global';

    protected $fillable = [
        'soal_id',
        'total_sampel',
        'persen_benar',
        'persen_lewati',
        'rata_waktu_detik',
        'rata_waktu_topper_detik',
        'diperbarui_pada',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_sampel' => 'integer',
            'persen_benar' => 'float',
            'persen_lewati' => 'float',
            'rata_waktu_detik' => 'integer',
            'rata_waktu_topper_detik' => 'integer',
            'diperbarui_pada' => 'datetime',
        ];
    }

    public function soal(): BelongsTo
    {
        return $this->belongsTo(Soal::class);
    }
}
