<?php

namespace App\Console\Commands;

use App\Enums\RoleSlug;
use App\Mail\KuisHarianNotificationMail;
use App\Models\Soal;
use App\Models\User;
use App\Services\Notifikasi\WhatsAppNotifikasiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class KirimKuisHarianCommand extends Command
{
    protected $signature = 'jebolin:kirim-kuis-harian {--dry-run : Hanya simulasi tanpa mengirim email/WA}';

    protected $description = 'Mengirim ringkasan kuis harian via Email & WhatsApp ke peserta yang mengaktifkan pengingat.';

    public function handle(WhatsAppNotifikasiService $waService): int
    {
        $dryRun = (bool) $this->option('dry-run');

        $cuplikan = Soal::query()
            ->with('topikMateri.subtesUjian')
            ->inRandomOrder()
            ->limit(3)
            ->get()
            ->map(fn (Soal $s): array => [
                'subtes' => (string) ($s->topikMateri?->subtesUjian?->kode ?? 'SKD'),
                'topik' => (string) ($s->topikMateri?->nama ?? 'Latihan Harian'),
                'pertanyaan' => mb_strimwidth(strip_tags((string) $s->pertanyaan), 0, 140, '...'),
            ])
            ->values()
            ->all();

        $peserta = User::query()
            ->where('role_slug', RoleSlug::Peserta->value)
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->where('notif_kuis_harian_email', true)
                    ->orWhere('notif_kuis_harian_wa', true);
            })
            ->get();

        $emailTerkirim = 0;
        $waTerkirim = 0;
        $urlDash = route('peserta.materi.index');

        foreach ($peserta as $user) {
            if ($user->notif_kuis_harian_email && $user->sudahVerifikasiEmail()) {
                if (! $dryRun) {
                    try {
                        Mail::to($user->email)->send(new KuisHarianNotificationMail($user, $cuplikan, $urlDash));
                        $emailTerkirim++;
                    } catch (Throwable) {
                        // Jangan hentikan batch bila 1 email gagal SMTP
                    }
                } else {
                    $emailTerkirim++;
                }
            }

            if ($user->notif_kuis_harian_wa && filled($user->no_hp)) {
                $pesanWa = "Halo {$user->name}! Kuis Harian jebolin.com sudah siap (".count($cuplikan)." soal pemanasan). Buka: {$urlDash}";
                if ($dryRun || $waService->kirimPesan((string) $user->no_hp, $pesanWa)) {
                    $waTerkirim++;
                }
            }
        }

        $mode = $dryRun ? '[DRY-RUN] ' : '';
        $this->info("{$mode}Target peserta: {$peserta->count()} | Email: {$emailTerkirim} | WhatsApp: {$waTerkirim}");

        return self::SUCCESS;
    }
}
