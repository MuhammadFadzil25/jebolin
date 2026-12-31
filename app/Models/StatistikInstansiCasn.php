<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StatistikInstansiCasn extends Model
{
    protected $table = 'statistik_instansi_casn';

    protected $fillable = [
        'nama_instansi',
        'singkatan',
        'kata_kunci_cocok',
        'kategori',
        'kuota_2024',
        'pelamar_2024',
        'rasio_2024',
        'pl_min_2024',
        'pl_median_2024',
        'pl_max_2024',
        'formasi_2026',
        'kuota_2026',
        'pelamar_submit_2026',
        'rasio_2026',
        'tanggal_snapshot_2026',
        'proyeksi_ambang_2027',
        'catatan_proyeksi_2027',
        'format_skb',
        'skb_menggugurkan',
        'komponen_skb_json',
        'perpres_tukin',
        'tukin_kelas_7',
        'tukin_kelas_8',
        'tukin_kelas_9',
        'tukin_cpns_persen',
        'sumber_2024',
        'sumber_2026',
        'url_portal_resmi',
    ];

    protected function casts(): array
    {
        return [
            'kata_kunci_cocok' => 'array',
            'komponen_skb_json' => 'array',
            'skb_menggugurkan' => 'boolean',
            'kuota_2024' => 'integer',
            'pelamar_2024' => 'integer',
            'rasio_2024' => 'float',
            'pl_min_2024' => 'integer',
            'pl_median_2024' => 'integer',
            'pl_max_2024' => 'integer',
            'formasi_2026' => 'integer',
            'kuota_2026' => 'integer',
            'pelamar_submit_2026' => 'integer',
            'rasio_2026' => 'float',
            'proyeksi_ambang_2027' => 'integer',
            'tukin_kelas_7' => 'integer',
            'tukin_kelas_8' => 'integer',
            'tukin_kelas_9' => 'integer',
            'tukin_cpns_persen' => 'integer',
        ];
    }

    public function labelFormatSkb(): string
    {
        return match ($this->format_skb) {
            'full_cat' => 'Full CAT BKN',
            'kondisional' => 'CAT + Kondisional (sesuai jabatan)',
            default => $this->skb_menggugurkan
                ? 'CAT + Non-CAT Menggugurkan'
                : 'CAT + Tambahan Non-CAT',
        };
    }
}
