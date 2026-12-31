<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PaketTryout extends Model
{
    protected $table = 'paket_tryout';

    protected $fillable = [
        'jalur_ujian_id',
        'slug',
        'judul',
        'tipe',
        'kategori_produk',
        'is_tryout_akbar',
        'event_mulai_pada',
        'event_selesai_pada',
        'ringkasan',
        'komposisi_json',
        'durasi_menit',
        'jumlah_soal',
        'biaya_kredit',
        'is_gratis',
        'batas_gratis_per_user',
        'harga_rupiah',
        'status',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'komposisi_json' => 'array',
            'durasi_menit' => 'integer',
            'jumlah_soal' => 'integer',
            'biaya_kredit' => 'integer',
            'is_gratis' => 'boolean',
            'is_tryout_akbar' => 'boolean',
            'event_mulai_pada' => 'datetime',
            'event_selesai_pada' => 'datetime',
            'batas_gratis_per_user' => 'integer',
            'harga_rupiah' => 'integer',
        ];
    }

    public function sedangBukaEvent(): bool
    {
        if (! $this->is_tryout_akbar) {
            return true;
        }

        $sekarang = now();
        if ($this->event_mulai_pada && $sekarang->lt($this->event_mulai_pada)) {
            return false;
        }
        if ($this->event_selesai_pada && $sekarang->gt($this->event_selesai_pada)) {
            return false;
        }

        return true;
    }

    public function statusJadwalEvent(): string
    {
        if (! $this->is_tryout_akbar) {
            return 'reguler';
        }

        $sekarang = now();
        if ($this->event_mulai_pada && $sekarang->lt($this->event_mulai_pada)) {
            return 'akan_datang';
        }
        if ($this->event_selesai_pada && $sekarang->gt($this->event_selesai_pada)) {
            return 'berakhir';
        }

        return 'berlangsung';
    }

    public function jalurUjian(): BelongsTo
    {
        return $this->belongsTo(JalurUjian::class);
    }

    public function daftarSoal(): BelongsToMany
    {
        return $this->belongsToMany(Soal::class, 'paket_soal')
            ->withPivot('nomor_urut')
            ->orderByPivot('nomor_urut');
    }

    public function sesiUjian(): HasMany
    {
        return $this->hasMany(SesiUjian::class);
    }
}
