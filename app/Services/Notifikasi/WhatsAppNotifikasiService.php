<?php

namespace App\Services\Notifikasi;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppNotifikasiService
{
    public function kirimPesan(string $nomorTujuan, string $pesan): bool
    {
        $nomor = preg_replace('/\D+/', '', $nomorTujuan) ?? '';
        if ($nomor === '') {
            return false;
        }

        if (str_starts_with($nomor, '0')) {
            $nomor = '62'.substr($nomor, 1);
        }

        $endpoint = trim((string) config('jebolin.whatsapp_gateway.endpoint', ''));
        $token = trim((string) config('jebolin.whatsapp_gateway.token', ''));

        if ($endpoint === '') {
            Log::info('WA kuis harian (mode log / belum dikonfigurasi endpoint)', [
                'tujuan' => $nomor,
                'panjang_pesan' => mb_strlen($pesan),
            ]);

            return false;
        }

        try {
            $resp = Http::timeout(8)
                ->withHeaders($token !== '' ? ['Authorization' => $token] : [])
                ->post($endpoint, [
                    'target' => $nomor,
                    'message' => $pesan,
                ]);

            return $resp->successful();
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim WhatsApp notifikasi', [
                'tujuan' => $nomor,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
