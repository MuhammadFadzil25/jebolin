<?php

namespace App\Services\Pembayaran;

use App\Models\TransaksiPembayaran;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentGatewayService
{
    public function __construct(
        private readonly QrisGeneratorService $qrisService,
    ) {}

    /**
     * Buat tagihan pembayaran melalui provider aktif (tripay, midtrans, atau qris_emvco).
     * Otomatis jatuh kembali ke QRIS EMVCo dinamis bila kredensial belum terpasang atau HTTP gagal.
     *
     * @return array{provider: string, payload_qris: string|null, checkout_url: string|null, gateway_reference: string|null}
     */
    public function buatTagihan(TransaksiPembayaran $transaksi): array
    {
        $provider = strtolower((string) config('jebolin.pembayaran.gateway_provider', 'qris_emvco'));

        if ($provider === 'tripay') {
            $hasil = $this->buatTagihanTripay($transaksi);
            if ($hasil !== null) {
                return $hasil;
            }
        } elseif ($provider === 'midtrans') {
            $hasil = $this->buatTagihanMidtrans($transaksi);
            if ($hasil !== null) {
                return $hasil;
            }
        }

        $qris = $this->qrisService->buatDynamicQris((int) $transaksi->nominal_rupiah);

        return [
            'provider' => 'qris_emvco',
            'payload_qris' => $qris !== '' ? $qris : null,
            'checkout_url' => null,
            'gateway_reference' => null,
        ];
    }

    /**
     * @return array{provider: string, payload_qris: string|null, checkout_url: string|null, gateway_reference: string|null}|null
     */
    private function buatTagihanTripay(TransaksiPembayaran $transaksi): ?array
    {
        $apiKey = trim((string) config('jebolin.pembayaran.tripay.api_key', ''));
        $privateKey = trim((string) config('jebolin.pembayaran.tripay.private_key', ''));
        $merchantCode = trim((string) config('jebolin.pembayaran.tripay.merchant_code', ''));
        $sandbox = (bool) config('jebolin.pembayaran.tripay.sandbox', true);

        if ($apiKey === '' || $privateKey === '' || $merchantCode === '') {
            Log::info('Kredensial Tripay belum lengkap, beralih ke QRIS EMVCo lokal.', [
                'invoice' => $transaksi->nomor_invoice,
            ]);

            return null;
        }

        $nominal = (int) $transaksi->nominal_rupiah;
        $endpoint = $sandbox
            ? 'https://tripay.co.id/api-sandbox/transaction/create'
            : 'https://tripay.co.id/api/transaction/create';

        $signature = hash_hmac('sha256', $merchantCode.$transaksi->nomor_invoice.$nominal, $privateKey);
        $user = $transaksi->user;
        $judul = (string) ($transaksi->meta_json['judul_item'] ?? 'Paket Tryout jebolin.com');

        try {
            $response = Http::timeout(10)
                ->withToken($apiKey)
                ->acceptJson()
                ->post($endpoint, [
                    'method' => 'QRIS',
                    'merchant_ref' => $transaksi->nomor_invoice,
                    'amount' => $nominal,
                    'customer_name' => (string) ($user?->name ?? 'Peserta Jebolin'),
                    'customer_email' => (string) ($user?->email ?? 'peserta@jebolin.com'),
                    'order_items' => [
                        [
                            'sku' => (string) ($transaksi->jenis_item ?: 'paket_tryout'),
                            'name' => $judul,
                            'price' => $nominal,
                            'quantity' => 1,
                        ],
                    ],
                    'callback_url' => route('api.v1.webhook.pembayaran'),
                    'return_url' => route('peserta.paket.index'),
                    'expired_time' => now()->addHours(24)->timestamp,
                    'signature' => $signature,
                ]);

            if (! $response->successful()) {
                Log::warning('Gagal membuat transaksi Tripay.', [
                    'invoice' => $transaksi->nomor_invoice,
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 300),
                ]);

                return null;
            }

            $data = $response->json('data', []);
            if (! is_array($data)) {
                return null;
            }

            return [
                'provider' => 'tripay',
                'payload_qris' => is_string($data['qr_string'] ?? null) && $data['qr_string'] !== '' ? $data['qr_string'] : null,
                'checkout_url' => is_string($data['checkout_url'] ?? null) ? $data['checkout_url'] : null,
                'gateway_reference' => is_string($data['reference'] ?? null) ? $data['reference'] : null,
            ];
        } catch (Throwable $e) {
            Log::warning('Exception saat menghubungi Tripay.', [
                'invoice' => $transaksi->nomor_invoice,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * @return array{provider: string, payload_qris: string|null, checkout_url: string|null, gateway_reference: string|null}|null
     */
    private function buatTagihanMidtrans(TransaksiPembayaran $transaksi): ?array
    {
        $serverKey = trim((string) config('jebolin.pembayaran.midtrans.server_key', ''));
        $sandbox = (bool) config('jebolin.pembayaran.midtrans.sandbox', true);

        if ($serverKey === '') {
            Log::info('Server Key Midtrans belum lengkap, beralih ke QRIS EMVCo lokal.', [
                'invoice' => $transaksi->nomor_invoice,
            ]);

            return null;
        }

        $nominal = (int) $transaksi->nominal_rupiah;
        $endpoint = $sandbox
            ? 'https://api.sandbox.midtrans.com/v2/charge'
            : 'https://api.midtrans.com/v2/charge';

        $user = $transaksi->user;

        try {
            $response = Http::timeout(10)
                ->withBasicAuth($serverKey, '')
                ->acceptJson()
                ->post($endpoint, [
                    'payment_type' => 'qris',
                    'transaction_details' => [
                        'order_id' => $transaksi->nomor_invoice,
                        'gross_amount' => $nominal,
                    ],
                    'customer_details' => [
                        'first_name' => (string) ($user?->name ?? 'Peserta Jebolin'),
                        'email' => (string) ($user?->email ?? 'peserta@jebolin.com'),
                    ],
                    'qris' => [
                        'acquirer' => 'gopay',
                    ],
                ]);

            if (! $response->successful()) {
                Log::warning('Gagal membuat charge Midtrans.', [
                    'invoice' => $transaksi->nomor_invoice,
                    'status' => $response->status(),
                    'body' => mb_substr($response->body(), 0, 300),
                ]);

                return null;
            }

            $json = $response->json();
            if (! is_array($json)) {
                return null;
            }

            $qrUrl = null;
            foreach ($json['actions'] ?? [] as $action) {
                if (is_array($action) && ($action['name'] ?? '') === 'generate-qr-code' && is_string($action['url'] ?? null)) {
                    $qrUrl = $action['url'];
                    break;
                }
            }

            return [
                'provider' => 'midtrans',
                'payload_qris' => is_string($json['qr_string'] ?? null) && $json['qr_string'] !== '' ? $json['qr_string'] : null,
                'checkout_url' => $qrUrl,
                'gateway_reference' => is_string($json['transaction_id'] ?? null) ? $json['transaction_id'] : null,
            ];
        } catch (Throwable $e) {
            Log::warning('Exception saat menghubungi Midtrans.', [
                'invoice' => $transaksi->nomor_invoice,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }
}
