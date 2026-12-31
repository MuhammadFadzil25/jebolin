<?php

namespace App\Jobs;

use App\Models\SesiUjian;
use App\Services\Notifikasi\NotifikasiPeringkatService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class KirimNotifikasiSesiSelesaiJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [30, 120];

    public function __construct(
        public readonly int $sesiUjianId,
    ) {}

    public function handle(NotifikasiPeringkatService $notifikasiPeringkatService): void
    {
        $sesi = SesiUjian::query()->find($this->sesiUjianId);
        if (! $sesi) {
            return;
        }

        $notifikasiPeringkatService->prosesSetelahSesiSelesai($sesi);
    }
}
