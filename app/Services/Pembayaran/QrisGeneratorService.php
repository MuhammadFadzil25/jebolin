<?php

namespace App\Services\Pembayaran;

class QrisGeneratorService
{
    /**
     * Mengubah payload QRIS statis menjadi QRIS dinamis EMVCo dengan nominal tetap (Tag 54)
     * dan checksum CRC-16/CCITT-FALSE baru (Tag 63).
     */
    public function buatDynamicQris(int $nominalRupiah, ?string $staticPayload = null): string
    {
        $nominal = max(1, $nominalRupiah);
        $base = trim((string) ($staticPayload ?? config('jebolin.pembayaran.qris_static_payload', '')));

        if ($base === '') {
            return '';
        }

        // Hapus CRC lama (tag 6304 + 4 karakter) bila ada
        $posisiCrc = strrpos($base, '6304');
        if ($posisiCrc !== false) {
            $base = substr($base, 0, $posisiCrc);
        }

        // Hapus tag 54 lama jika sudah ada agar tidak duplikat
        $base = preg_replace('/54\d{2}\d+/', '', $base, 1) ?? $base;

        // Ubah Point of Initiation Method dari Statis (11) ke Dinamis (12)
        if (str_contains($base, '010211')) {
            $base = (string) preg_replace('/010211/', '010212', $base, 1);
        }

        $nominalStr = (string) $nominal;
        $tag54 = '54'.str_pad((string) strlen($nominalStr), 2, '0', STR_PAD_LEFT).$nominalStr;

        if (str_contains($base, '5303360')) {
            $posisiMataUang = strpos($base, '5303360');
            if ($posisiMataUang !== false) {
                $sisip = $posisiMataUang + 7;
                $payloadTanpaCrc = substr($base, 0, $sisip).$tag54.substr($base, $sisip).'6304';
            } else {
                $payloadTanpaCrc = $base.$tag54.'6304';
            }
        } else {
            $payloadTanpaCrc = $base.$tag54.'6304';
        }

        return $payloadTanpaCrc.$this->hitungCrc16($payloadTanpaCrc);
    }

    public function hitungCrc16(string $payload): string
    {
        $crc = 0xFFFF;
        $panjang = strlen($payload);

        for ($i = 0; $i < $panjang; $i++) {
            $crc ^= (ord($payload[$i]) << 8);
            for ($j = 0; $j < 8; $j++) {
                if (($crc & 0x8000) !== 0) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }
}
