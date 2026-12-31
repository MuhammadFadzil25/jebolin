<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KisiKisiSkbPanrb extends Model
{
    protected $table = 'kisi_kisi_skb_panrb';

    protected $fillable = [
        'kode_rumpun',
        'nama_jabatan_resmi',
        'kata_kunci_json',
        'nomor_surat',
        'kemampuan_umum_json',
        'kemampuan_khusus_json',
        'regulasi_utama_json',
        'sumber_dokumen',
    ];

    protected function casts(): array
    {
        return [
            'kata_kunci_json' => 'array',
            'kemampuan_umum_json' => 'array',
            'kemampuan_khusus_json' => 'array',
            'regulasi_utama_json' => 'array',
        ];
    }
}
