<?php

namespace App\Services\Pembayaran;

use App\Models\AksesPaketUser;
use App\Models\DompetKredit;
use App\Models\LogAktivitas;
use App\Models\PaketTryout;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AktivasiPembayaranService
{
    public function aktifkanTransaksi(
        TransaksiPembayaran $transaksi,
        ?User $admin = null,
        string $catatan = '',
        ?string $ip = null
    ): TransaksiPembayaran {
        return DB::transaction(function () use ($transaksi, $admin, $catatan, $ip): TransaksiPembayaran {
            $trx = TransaksiPembayaran::query()
                ->with(['user', 'paketTryout'])
                ->lockForUpdate()
                ->findOrFail($transaksi->id);

            if ($trx->status === 'lunas') {
                return $trx;
            }

            $trx->update([
                'status' => 'lunas',
                'dibayar_pada' => now(),
                'diverifikasi_oleh' => $admin?->id,
                'catatan_verifikasi' => $catatan !== '' ? $catatan : 'Pembayaran dikonfirmasi dan akses telah aktif.',
            ]);

            $user = $trx->user;
            if ($user) {
                $paketDibuka = $this->tentukanPaketUntukDibuka($trx, $user);

                if ($paketDibuka !== []) {
                    foreach ($paketDibuka as $paketId) {
                        AksesPaketUser::updateOrCreate(
                            [
                                'user_id' => $user->id,
                                'paket_tryout_id' => $paketId,
                            ],
                            [
                                'transaksi_pembayaran_id' => $trx->id,
                                'sumber' => $trx->jenis_item,
                                'aktif_mulai' => now(),
                                'aktif_sampai' => null,
                            ]
                        );
                    }
                } else {
                    $dompet = DompetKredit::firstOrCreate(
                        ['user_id' => $user->id],
                        ['saldo_kredit' => 0, 'saldo_rupiah' => 0]
                    );
                    $dompet->increment('saldo_rupiah', $trx->nominal_rupiah);
                }

                $this->kirimEmailStrukAman($user, $trx);
            }

            LogAktivitas::create([
                'actor_id' => $admin?->id ?? $trx->user_id,
                'role_aktif' => $admin?->role_slug->value ?? 'sistem',
                'aksi' => 'pembayaran_lunas',
                'objek_tipe' => 'transaksi_pembayaran',
                'objek_id' => $trx->id,
                'ringkasan_json' => [
                    'invoice' => $trx->nomor_invoice,
                    'nominal' => $trx->nominal_rupiah,
                    'jenis_item' => $trx->jenis_item,
                    'status' => 'berhasil',
                ],
                'ip_address' => $ip,
                'dibuat_pada' => now(),
            ]);

            return $trx->fresh(['user', 'paketTryout']);
        });
    }

    public function tolakTransaksi(
        TransaksiPembayaran $transaksi,
        User $admin,
        string $alasan = '',
        ?string $ip = null
    ): TransaksiPembayaran {
        $transaksi->update([
            'status' => 'ditolak',
            'diverifikasi_oleh' => $admin->id,
            'catatan_verifikasi' => $alasan !== '' ? $alasan : 'Mutasi pembayaran belum ditemukan.',
        ]);

        LogAktivitas::create([
            'actor_id' => $admin->id,
            'role_aktif' => $admin->role_slug->value,
            'aksi' => 'pembayaran_ditolak',
            'objek_tipe' => 'transaksi_pembayaran',
            'objek_id' => $transaksi->id,
            'ringkasan_json' => [
                'invoice' => $transaksi->nomor_invoice,
                'alasan' => $alasan,
                'status' => 'error',
            ],
            'ip_address' => $ip,
            'dibuat_pada' => now(),
        ]);

        return $transaksi->fresh();
    }

    /**
     * @return list<int>
     */
    private function tentukanPaketUntukDibuka(TransaksiPembayaran $trx, User $user): array
    {
        $meta = is_array($trx->meta_json) ? $trx->meta_json : [];

        if (! empty($meta['paket_ids']) && is_array($meta['paket_ids'])) {
            return array_values(array_unique(array_map('intval', $meta['paket_ids'])));
        }

        if ($trx->jenis_item === 'bundle_3_paket') {
            $jalurId = (int) ($meta['jalur_id'] ?? $user->jalur_fokus_id ?? 0);
            $query = PaketTryout::query()
                ->where('status', 'aktif')
                ->where('is_gratis', false)
                ->where('kategori_produk', 'tryout');

            if ($jalurId > 0) {
                $query->where('jalur_ujian_id', $jalurId);
            }

            return $query->limit(3)->pluck('id')->map(fn ($id): int => (int) $id)->all();
        }

        if ($trx->paket_tryout_id) {
            return [(int) $trx->paket_tryout_id];
        }

        if (! empty($meta['paket_slug'])) {
            $id = PaketTryout::where('slug', (string) $meta['paket_slug'])->value('id');
            if ($id) {
                return [(int) $id];
            }
        }

        return [];
    }

    private function kirimEmailStrukAman(User $user, TransaksiPembayaran $trx): void
    {
        try {
            $nominal = number_format($trx->nominal_rupiah, 0, ',', '.');
            $isi = "Halo {$user->name},\n\nPembayaran Anda dengan invoice {$trx->nomor_invoice} sebesar Rp{$nominal} telah terkonfirmasi LUNAS.\nAkses paket belajar Anda sudah aktif di dashboard jebolin.com.\n\nSalam sukses,\n".config('jebolin.legalitas.nama_entitas');
            Mail::raw($isi, function ($pesan) use ($user, $trx): void {
                $pesan->to($user->email, $user->name)
                    ->subject("Pembayaran Lunas — {$trx->nomor_invoice}");
            });
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email struk pembayaran: '.$e->getMessage());
        }
    }
}
