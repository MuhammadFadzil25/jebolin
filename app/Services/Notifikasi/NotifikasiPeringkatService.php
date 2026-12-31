<?php

namespace App\Services\Notifikasi;

use App\Enums\StatusSesiUjian;
use App\Mail\NotifikasiPeringkatTurunMail;
use App\Mail\RingkasanTryoutMail;
use App\Models\SesiUjian;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class NotifikasiPeringkatService
{
    public function prosesSetelahSesiSelesai(SesiUjian $sesi): void
    {
        $sesi->loadMissing(['user', 'paketTryout', 'formasiSeleksi']);
        $peserta = $sesi->user;

        if ($peserta && $peserta->email_verified_at && $peserta->notif_hasil_tryout) {
            try {
                Mail::to($peserta->email)->send(new RingkasanTryoutMail($peserta, $sesi));
            } catch (Throwable $e) {
                Log::warning('Gagal mengirim ringkasan tryout.', ['sesi_id' => $sesi->id, 'error' => $e->getMessage()]);
            }
        }

        if (! $sesi->integritas_bersih || ! $sesi->formasi_seleksi_id || ! $sesi->formasiSeleksi) {
            return;
        }

        $sesiTersalip = SesiUjian::query()
            ->with('user')
            ->where('formasi_seleksi_id', $sesi->formasi_seleksi_id)
            ->where('user_id', '!=', $sesi->user_id)
            ->where('status', StatusSesiUjian::Selesai)
            ->where('integritas_bersih', true)
            ->where('total_skor', '<', $sesi->total_skor)
            ->orderByDesc('total_skor')
            ->limit(15)
            ->get()
            ->unique('user_id')
            ->take(5);

        foreach ($sesiTersalip as $lama) {
            $target = $lama->user;
            if (! $target || ! $target->email_verified_at || ! $target->notif_peringkat_turun) {
                continue;
            }

            try {
                Mail::to($target->email)->send(new NotifikasiPeringkatTurunMail(
                    user: $target,
                    formasi: $sesi->formasiSeleksi,
                    skorAnda: (float) $lama->total_skor,
                    skorPesaing: (float) $sesi->total_skor,
                ));
            } catch (Throwable $e) {
                Log::warning('Gagal mengirim notifikasi peringkat turun.', [
                    'user_id' => $target->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
