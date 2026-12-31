<?php

namespace App\Services\Kredit;

use App\Enums\JenisMutasiKredit;
use App\Models\DompetKredit;
use App\Models\MutasiKredit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DompetKreditService
{
    public function inisialisasiDompet(User $user, int $bonusDaftar = 1, int $saldoRupiahAwal = 0): DompetKredit
    {
        return DB::transaction(function () use ($user, $bonusDaftar, $saldoRupiahAwal): DompetKredit {
            $dompet = DompetKredit::firstOrCreate(
                ['user_id' => $user->id],
                ['saldo_kredit' => 0, 'saldo_rupiah' => $saldoRupiahAwal, 'diperbarui_pada' => now()]
            );

            if ($dompet->wasRecentlyCreated && $bonusDaftar > 0) {
                $this->catatMutasi(
                    dompet: $dompet,
                    jenis: JenisMutasiKredit::BonusDaftar,
                    nominal: $bonusDaftar,
                    referensiTipe: 'user',
                    referensiId: $user->id,
                    keterangan: 'Bonus pendaftaran pengguna baru (3 paket gratis tersedia)'
                );
            }

            return $dompet->fresh();
        });
    }

    public function potongSaldoRupiah(User $user, int $nominalRupiah, string $referensiTipe, int $referensiId, string $keterangan): void
    {
        if ($nominalRupiah <= 0) {
            return;
        }

        DB::transaction(function () use ($user, $nominalRupiah, $referensiTipe, $referensiId, $keterangan): void {
            $dompet = DompetKredit::query()
                ->where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (! $dompet) {
                $dompet = DompetKredit::create([
                    'user_id' => $user->id,
                    'saldo_kredit' => 0,
                    'saldo_rupiah' => 0,
                    'diperbarui_pada' => now(),
                ]);
            }

            if ($dompet->saldo_rupiah < $nominalRupiah) {
                $format = number_format($nominalRupiah, 0, ',', '.');
                throw new RuntimeException("Saldo belum cukup untuk paket Rp{$format}. Silakan isi saldo via QRIS terlebih dahulu.");
            }

            $sebelum = $dompet->saldo_rupiah;
            $sesudah = $sebelum - $nominalRupiah;

            $dompet->update([
                'saldo_rupiah' => $sesudah,
                'diperbarui_pada' => now(),
            ]);

            MutasiKredit::create([
                'dompet_kredit_id' => $dompet->id,
                'jenis' => JenisMutasiKredit::PakaiTryout,
                'nominal_kredit' => -$nominalRupiah,
                'saldo_sebelum' => $sebelum,
                'saldo_sesudah' => $sesudah,
                'referensi_tipe' => $referensiTipe,
                'referensi_id' => $referensiId,
                'keterangan' => $keterangan,
                'dibuat_pada' => now(),
            ]);
        });
    }

    private function catatMutasi(
        DompetKredit $dompet,
        JenisMutasiKredit $jenis,
        int $nominal,
        string $referensiTipe,
        int $referensiId,
        string $keterangan
    ): void {
        $sebelum = $dompet->saldo_kredit;
        $sesudah = $sebelum + $nominal;

        $dompet->update([
            'saldo_kredit' => $sesudah,
            'diperbarui_pada' => now(),
        ]);

        MutasiKredit::create([
            'dompet_kredit_id' => $dompet->id,
            'jenis' => $jenis,
            'nominal_kredit' => $nominal,
            'saldo_sebelum' => $sebelum,
            'saldo_sesudah' => $sesudah,
            'referensi_tipe' => $referensiTipe,
            'referensi_id' => $referensiId,
            'keterangan' => $keterangan,
            'dibuat_pada' => now(),
        ]);
    }
}
