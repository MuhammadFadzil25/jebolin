<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Models\LogAktivitas;
use App\Models\PaketTryout;
use App\Models\TransaksiPembayaran;
use App\Services\Pembayaran\PaymentGatewayService;
use App\Services\Pembayaran\QrisGeneratorService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PembayaranController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly QrisGeneratorService $qrisService,
        private readonly PaymentGatewayService $paymentGatewayService,
    ) {}

    public function buatInvoice(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'string', 'in:satuan,semua,bank_soal,tryout_akbar'],
            'paket_slug' => ['nullable', 'string', 'max:100'],
            'metode' => ['nullable', 'string', 'in:qris,transfer'],
        ]);

        $user = $request->user();
        $mode = $data['mode'];
        $metode = $data['metode'] ?? 'qris';

        $paket = ! empty($data['paket_slug'])
            ? PaketTryout::where('slug', $data['paket_slug'])->first()
            : null;

        $paketIds = [];
        if ($mode === 'semua') {
            $hargaDasar = (int) config('jebolin.harga_bundle_default', 12000);
            $queryBundle = PaketTryout::query()
                ->where('status', 'aktif')
                ->where('is_gratis', false)
                ->where('kategori_produk', 'tryout');
            if ($user->jalur_fokus_id) {
                $queryBundle->where('jalur_ujian_id', $user->jalur_fokus_id);
            }
            $paketIds = $queryBundle->limit(3)->pluck('id')->map(fn ($id): int => (int) $id)->all();
            $jumlahPaket = max(1, count($paketIds));
            $jenisItem = 'bundle_3_paket';
            $judulItem = 'Paket Hemat 3 Tryout Pendalaman';
        } elseif ($mode === 'bank_soal') {
            $hargaDasar = (int) ($paket?->harga_rupiah ?: config('jebolin.harga_bank_soal_default', 15000));
            $jumlahPaket = 1;
            $jenisItem = 'bank_soal';
            $judulItem = $paket?->judul ?? 'Modul Bank Soal + Pembahasan Lengkap';
            if ($paket) {
                $paketIds = [$paket->id];
            }
        } elseif ($mode === 'tryout_akbar') {
            $hargaDasar = (int) ($paket?->harga_rupiah ?: config('jebolin.harga_tryout_akbar_default', 15000));
            $jumlahPaket = 1;
            $jenisItem = 'tryout_akbar';
            $judulItem = $paket?->judul ?? 'Event Tryout Akbar Nasional';
            if ($paket) {
                $paketIds = [$paket->id];
            }
        } else {
            $hargaDasar = (int) ($paket?->harga_rupiah ?: config('jebolin.harga_paket_default', 5000));
            $jumlahPaket = 1;
            $jenisItem = 'satuan_paket';
            $judulItem = $paket?->judul ?? 'Paket Tryout Pendalaman';
            if ($paket) {
                $paketIds = [$paket->id];
            }
        }

        $kodeUnik = 11;
        $nominalTotal = $hargaDasar + $kodeUnik;
        $nominalDipakai = TransaksiPembayaran::query()
            ->whereIn('status', ['menunggu', 'menunggu_verifikasi'])
            ->whereDate('created_at', today())
            ->pluck('nominal_rupiah')
            ->all();

        for ($percobaan = 0; $percobaan < 25; $percobaan++) {
            $kandidat = random_int(11, 499);
            if (! in_array($hargaDasar + $kandidat, $nominalDipakai, true)) {
                $kodeUnik = $kandidat;
                $nominalTotal = $hargaDasar + $kodeUnik;
                break;
            }
        }

        $nomorInvoice = 'JBL-'.now()->format('ymd').'-'.strtoupper(Str::random(5));

        $transaksi = TransaksiPembayaran::create([
            'user_id' => $user->id,
            'paket_tryout_id' => $mode !== 'semua' ? $paket?->id : null,
            'nomor_invoice' => $nomorInvoice,
            'idempotency_key' => (string) Str::uuid(),
            'jenis_item' => $jenisItem,
            'nominal_rupiah' => $nominalTotal,
            'jumlah_kredit' => $jumlahPaket,
            'provider' => $metode === 'transfer' ? 'transfer_bank' : (string) config('jebolin.pembayaran.gateway_provider', 'qris_emvco'),
            'payload_qris' => null,
            'meta_json' => [
                'paket_slug' => $paket?->slug,
                'judul_item' => $judulItem,
                'jalur_id' => $user->jalur_fokus_id,
                'paket_ids' => $paketIds,
            ],
            'status' => 'menunggu',
        ]);

        $providerAktif = $metode === 'transfer' ? 'transfer_bank' : 'qris_emvco';
        $payloadQris = null;
        $checkoutUrl = null;
        $gatewayRef = null;

        if ($metode !== 'transfer') {
            $tagihan = $this->paymentGatewayService->buatTagihan($transaksi->load('user'));
            $providerAktif = $tagihan['provider'];
            $payloadQris = $tagihan['payload_qris'];
            $checkoutUrl = $tagihan['checkout_url'];
            $gatewayRef = $tagihan['gateway_reference'];

            $transaksi->update([
                'provider' => $providerAktif,
                'payload_qris' => $payloadQris,
                'meta_json' => [
                    ...($transaksi->meta_json ?? []),
                    'checkout_url' => $checkoutUrl,
                    'gateway_reference' => $gatewayRef,
                ],
            ]);
        }

        $qrisTersedia = is_string($payloadQris) && $payloadQris !== '';

        $waNumber = preg_replace('/\D+/', '', (string) config('jebolin.kontak.whatsapp_cs', '')) ?? '';
        $whatsappUrl = $waNumber !== ''
            ? "https://wa.me/{$waNumber}?text=".urlencode("Halo CS jebolin.com, saya {$user->name} ({$user->email}) ingin konfirmasi pembayaran invoice {$nomorInvoice} sebesar Rp".number_format($nominalTotal, 0, ',', '.')." untuk {$judulItem}.")
            : null;

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $user->id,
            'role_aktif' => $user->role_slug->value,
            'aksi' => 'pembayaran_buat_invoice',
            'objek_tipe' => 'transaksi_pembayaran',
            'objek_id' => $transaksi->id,
            'ringkasan_json' => [
                'invoice' => $nomorInvoice,
                'nominal' => $nominalTotal,
                'jenis_item' => $jenisItem,
                'metode' => $metode,
                'status' => 'berhasil',
            ],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Invoice pembayaran berhasil dibuat.',
            'data' => [
                'id' => $transaksi->id,
                'nomor_invoice' => $transaksi->nomor_invoice,
                'judul_item' => $judulItem,
                'harga_dasar' => $hargaDasar,
                'kode_unik' => $kodeUnik,
                'nominal_rupiah' => $transaksi->nominal_rupiah,
                'provider' => $providerAktif,
                'qris_tersedia' => $qrisTersedia,
                'payload_qris' => $transaksi->payload_qris,
                'checkout_url' => $checkoutUrl,
                'rekening' => config('jebolin.pembayaran.rekening', []),
                'garansi' => config('jebolin.kontak.garansi'),
                'whatsapp_url' => $whatsappUrl,
                'status' => $transaksi->status,
            ],
        ]);
    }

    public function konfirmasi(Request $request, TransaksiPembayaran $transaksi): JsonResponse
    {
        if (! $request->user()->can('confirm', $transaksi)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berhak mengakses transaksi ini.',
                'data' => null,
            ], 403);
        }

        if ($transaksi->status === 'menunggu') {
            $transaksi->update(['status' => 'menunggu_verifikasi']);
        }

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => 'pembayaran_konfirmasi_kirim',
            'objek_tipe' => 'transaksi_pembayaran',
            'objek_id' => $transaksi->id,
            'ringkasan_json' => [
                'invoice' => $transaksi->nomor_invoice,
                'nominal' => $transaksi->nominal_rupiah,
                'status' => 'berhasil',
            ],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        $waNumber = preg_replace('/\D+/', '', (string) config('jebolin.kontak.whatsapp_cs', '')) ?? '';
        $whatsappUrl = $waNumber !== ''
            ? "https://wa.me/{$waNumber}?text=".urlencode("Halo CS jebolin.com, saya sudah transfer untuk invoice {$transaksi->nomor_invoice} sebesar Rp".number_format($transaksi->nominal_rupiah, 0, ',', '.').'. Mohon bantu cek aktivasi paket saya.')
            : null;

        return response()->json([
            'success' => true,
            'message' => "Konfirmasi invoice {$transaksi->nomor_invoice} diterima. Tim verifikasi sedang mengecek mutasi (< 5 menit).",
            'data' => [
                'nomor_invoice' => $transaksi->nomor_invoice,
                'status' => $transaksi->status,
                'whatsapp_url' => $whatsappUrl,
            ],
        ]);
    }

    public function status(Request $request, TransaksiPembayaran $transaksi): JsonResponse
    {
        if (! $request->user()->can('view', $transaksi)) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak berhak melihat status transaksi ini.',
                'data' => null,
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'Status transaksi berhasil dimuat.',
            'data' => [
                'id' => $transaksi->id,
                'nomor_invoice' => $transaksi->nomor_invoice,
                'status' => $transaksi->status,
                'nominal_rupiah' => (int) $transaksi->nominal_rupiah,
                'is_lunas' => $transaksi->status === 'lunas',
                'updated_at' => $transaksi->updated_at?->toIso8601String(),
            ],
        ]);
    }
}
