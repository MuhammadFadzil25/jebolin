<?php

namespace App\Models;

use App\Enums\LevelKesulitanSoal;
use App\Enums\MetodeSkoring;
use App\Enums\StatusArsipSoal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Soal extends Model
{
    protected $table = 'soal';

    protected $fillable = [
        'topik_materi_id',
        'kode_internal',
        'pertanyaan_html',
        'pertanyaan_sorot_html',
        'pembahasan_html',
        'metode_skoring',
        'bobot_benar',
        'bobot_salah',
        'tingkat_kesulitan',
        'daya_beda',
        'level_kesulitan',
        'tahun_referensi',
        'sumber_referensi',
        'jenis_ujian_referensi',
        'status_arsip',
        'diarsipkan_pada',
        'catatan_kurasi',
        'is_aktif',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metode_skoring' => MetodeSkoring::class,
            'level_kesulitan' => LevelKesulitanSoal::class,
            'tahun_referensi' => 'integer',
            'status_arsip' => StatusArsipSoal::class,
            'diarsipkan_pada' => 'datetime',
            'bobot_benar' => 'float',
            'bobot_salah' => 'float',
            'tingkat_kesulitan' => 'float',
            'daya_beda' => 'float',
            'is_aktif' => 'boolean',
        ];
    }

    public function topikMateri(): BelongsTo
    {
        return $this->belongsTo(TopikMateri::class);
    }

    public function opsiJawaban(): HasMany
    {
        return $this->hasMany(OpsiJawaban::class)->orderBy('label');
    }

    public function statistikGlobal(): HasOne
    {
        return $this->hasOne(StatistikSoalGlobal::class, 'soal_id');
    }

    public function paketTryout(): BelongsToMany
    {
        return $this->belongsToMany(PaketTryout::class, 'paket_soal', 'soal_id', 'paket_tryout_id')
            ->withPivot('nomor_urut');
    }

    public function labelReferensiLengkap(): ?string
    {
        $sumber = trim((string) ($this->sumber_referensi ?? ''));
        if ($sumber === '') {
            return null;
        }

        if ($this->tahun_referensi && ! str_contains($sumber, (string) $this->tahun_referensi)) {
            return "{$sumber} ({$this->tahun_referensi})";
        }

        return $sumber;
    }
}
