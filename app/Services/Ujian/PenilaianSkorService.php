<?php

namespace App\Services\Ujian;

use App\Enums\MetodeSkoring;
use App\Models\OpsiJawaban;
use App\Models\Soal;

class PenilaianSkorService
{
    /**
     * @return array{skor: float, is_benar: bool, status_evaluasi: string}
     */
    public function evaluasiJawaban(
        Soal $soal,
        ?OpsiJawaban $opsiTerpilih,
        int $durasiDetik,
        bool $gantiBenarKeSalah
    ): array {
        $waktuTopper = (int) ($soal->statistikGlobal?->rata_waktu_topper_detik ?? 30);

        if (! $opsiTerpilih) {
            return [
                'skor' => 0.0,
                'is_benar' => false,
                'status_evaluasi' => 'Dilewati',
            ];
        }

        if ($soal->metode_skoring === MetodeSkoring::SkalaTkp) {
            $poin = (float) $opsiTerpilih->poin_opsi;
            $isTerbaik = $poin >= 5.0;

            $status = match (true) {
                $isTerbaik && $durasiDetik > $waktuTopper * 2.2 => 'Buang Waktu',
                $isTerbaik => 'Tepat',
                $poin >= 4.0 => 'Hampir Tepat',
                default => 'Salah Konsep',
            };

            return [
                'skor' => $poin,
                'is_benar' => $isTerbaik,
                'status_evaluasi' => $status,
            ];
        }

        $benar = (bool) $opsiTerpilih->is_benar;

        if ($benar) {
            $status = $durasiDetik > $waktuTopper * 2.2 ? 'Buang Waktu' : 'Tepat';

            return [
                'skor' => (float) $soal->bobot_benar,
                'is_benar' => true,
                'status_evaluasi' => $status,
            ];
        }

        $status = match (true) {
            $gantiBenarKeSalah || $durasiDetik < 10 => 'Ceroboh',
            $durasiDetik > $waktuTopper * 2.2 => 'Buang Waktu',
            default => 'Salah Konsep',
        };

        return [
            'skor' => (float) $soal->bobot_salah,
            'is_benar' => false,
            'status_evaluasi' => $status,
        ];
    }
}
