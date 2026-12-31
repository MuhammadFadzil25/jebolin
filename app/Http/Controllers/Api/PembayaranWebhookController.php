<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\TransaksiPembayaran;
use App\Services\Pembayaran\AktivasiPembayaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PembayaranWebhookController extends Controller
{
    public function __construct(
        private readonly AktivasiPembayaranService $aktivasiService,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $payload = $request->json()->all();

        $verifikasi = $this->deteksiDanVerifikasiProvider($request, $rawBody, $payload);
        if ($verifikasi === null) {
            return response()->json([
                'success' => false,
                'message' => 'Tanda tangan webhook tidak valid atau belum dikonfigurasi.',
                'data' => null,
                'errors' => null,
            ], 401);
        }

        $nomorInvoice = trim($verifikasi['nomor_invoice']);
        $statusRaw = strtolower(trim($verifikasi['status']));
        $nominal = (int) round($verifikasi['nominal_rupiah']);

        if ($nomorInvoice === '' || $statusRaw === '' || $nominal <= 0) {
            return response()->json([
                'success' => false,
                'message' => 'Muatan webhook tidak lengkap.',
                'data' => null,
                'errors' => null,
            ], 422);
        }

        $transaksi = TransaksiPembayaran::where('nomor_invoice', $nomorInvoice)->first();
        if (! $transaksi) {
            return response()->json([
                'success' => false,
                'message' => 'Invoice tidak ditemukan.',
                'data' => null,
                'errors' => null,
            ], 404);
        }

        if ($nominal !== (int) $transaksi->nominal_rupiah) {
            return response()->json([
                'success' => false,
                'message' => 'Nominal pembayaran tidak sesuai dengan tagihan.',
                'data' => null,
                'errors' => null,
            ], 422);
        }

        if (in_array($statusRaw, ['paid', 'lunas', 'settlement', 'capture'], true)) {
            $trx = $this->aktivasiService->aktifkanTransaksi(
                $transaksi,
                null,
                "Terverifikasi otomatis melalui webhook ({$verifikasi['provider']}).",
                $request->ip()
            );

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran terverifikasi dan akses paket telah diaktifkan.',
                'data' => [
                    'nomor_invoice' => $trx->nomor_invoice,
                    'status' => $trx->status,
                    'provider' => $verifikasi['provider'],
                ],
                'errors' => null,
            ]);
        }

        if (in_array($statusRaw, ['expired', 'failed', 'deny', 'cancel'], true)) {
            $transaksi->update(['status' => 'kadaluarsa']);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status invoice diperbarui.',
            'data' => [
                'nomor_invoice' => $transaksi->nomor_invoice,
                'status' => $transaksi->status,
                'provider' => $verifikasi['provider'],
            ],
            'errors' => null,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{provider: string, nomor_invoice: string, status: string, nominal_rupiah: float}|null
     */
    private function deteksiDanVerifikasiProvider(Request $request, string $rawBody, array $payload): ?array
    {
        // 1. Jalur Tripay (X-Callback-Signature)
        $tripaySig = (string) $request->header('X-Callback-Signature', '');
        if ($tripaySig !== '') {
            $privateKey = (string) config('jebolin.pembayaran.tripay.private_key', '');
            if ($privateKey === '' || ! hash_equals(hash_hmac('sha256', $rawBody, $privateKey), $tripaySig)) {
                return null;
            }

            return [
                'provider' => 'tripay',
                'nomor_invoice' => (string) ($payload['merchant_ref'] ?? ''),
                'status' => (string) ($payload['status'] ?? ''),
                'nominal_rupiah' => (float) ($payload['total_amount'] ?? $payload['amount_received'] ?? 0),
            ];
        }

        // 2. Jalur Midtrans (signature_key SHA-512)
        if (isset($payload['signature_key'], $payload['order_id'], $payload['status_code'], $payload['gross_amount'])) {
            $serverKey = (string) config('jebolin.pembayaran.midtrans.server_key', '');
            $expectedMidtrans = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].$serverKey);
            if ($serverKey === '' || ! hash_equals($expectedMidtrans, (string) $payload['signature_key'])) {
                return null;
            }

            return [
                'provider' => 'midtrans',
                'nomor_invoice' => (string) $payload['order_id'],
                'status' => (string) ($payload['transaction_status'] ?? ''),
                'nominal_rupiah' => (float) $payload['gross_amount'],
            ];
        }

        // 3. Jalur Webhook Internal Jebolin (X-Jebolin-Signature)
        $secret = (string) config('jebolin.pembayaran.webhook_secret', '');
        $signature = (string) $request->header('X-Jebolin-Signature', '');
        if ($secret === '' || $signature === '') {
            return null;
        }

        if (! hash_equals(hash_hmac('sha256', $rawBody, $secret), $signature)) {
            return null;
        }

        return [
            'provider' => 'internal',
            'nomor_invoice' => (string) ($request->input('nomor_invoice') ?? $payload['nomor_invoice'] ?? ''),
            'status' => (string) ($request->input('status') ?? $payload['status'] ?? ''),
            'nominal_rupiah' => (float) ($request->input('nominal_rupiah') ?? $payload['nominal_rupiah'] ?? 0),
        ];
    }
}
