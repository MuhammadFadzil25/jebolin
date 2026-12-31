<?php

namespace App\Services\Formasi;

class ParserJenjangFormasiService
{
    /**
     * Memetakan metadata pendidikan SSCASN/formasi ke kode jenjang baku terindeks.
     */
    public function parse(?string $groupPendidikan, ?string $kualifikasi): string
    {
        $teks = strtoupper(trim(($groupPendidikan ?? '').' '.($kualifikasi ?? '')));

        if ($teks === '' || str_contains($teks, 'SEMUA JURUSAN') && ! preg_match('/\b(S-?1|S-?2|S-?3|D-?III|D-?IV|D3|D4|SMA|SLTA)\b/', $teks)) {
            return 'UMUM';
        }

        if (preg_match('/\b(S-?3|DOKTOR|PH\.?D)\b/', $teks)) {
            return 'S3';
        }

        if (preg_match('/\b(S-?2|MAGISTER|SPESIALIS)\b/', $teks)) {
            return 'S2';
        }

        if (preg_match('/\b(PROFESI|DOKTER|APOTEKER|NERS|PPG)\b/', $teks)) {
            return 'PROFESI';
        }

        if (preg_match('/\b(S-?1|D-?IV|D4|SARJANA|DIPLOMA IV)\b/', $teks)) {
            return 'D4_S1';
        }

        if (preg_match('/\b(D-?III|D3|DIPLOMA III)\b/', $teks)) {
            return 'D3';
        }

        if (preg_match('/\b(SLTA|SMA|SMK|SMU|MA\s|MAN\s|MADRASAH ALIYAH|SEDERAJAT|PAKET C)\b/', $teks)) {
            return 'SLTA';
        }

        return 'UMUM';
    }

    /**
     * Memetakan pilihan jenjang dari UI / profil peserta ke kode baku.
     */
    public function kodeDariInput(string $jenjang): ?string
    {
        return match (strtoupper(trim($jenjang))) {
            'SMA / SMK / MA', 'SLTA / SMA / SMK / MA', 'SMA', 'SMK', 'SLTA', 'SMA/SMK' => 'SLTA',
            'D-III', 'D3', 'DIPLOMA III (D-III)' => 'D3',
            'D-IV / S-1', 'S-1', 'D-IV', 'S1', 'D4', 'S-1/D-IV', 'DIPLOMA IV (D-IV)', 'SARJANA (S-1)' => 'D4_S1',
            'PROFESI' => 'PROFESI',
            'S-2', 'S2', 'MAGISTER (S-2)' => 'S2',
            'S-3', 'S3', 'DOKTOR (S-3)' => 'S3',
            default => null,
        };
    }
}
