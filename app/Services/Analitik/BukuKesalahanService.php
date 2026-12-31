<?php

namespace App\Services\Analitik;

use App\Enums\StatusSesiUjian;
use App\Models\BukuKesalahan;
use App\Models\JalurUjian;
use App\Models\PaketTryout;
use App\Models\SesiUjian;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class BukuKesalahanService
{
    /**
     * @return array{
     *   total_belum_dikuasai: int,
     *   total_sudah_dikuasai: int,
     *   kelompok: list<array<string, mixed>>
     * }
     */
    public function ringkasanUntukUser(User $user): array
    {
        $semua = BukuKesalahan::query()
            ->with(['soal.topikMateri.subtesUjian', 'soal.opsiJawaban'])
            ->where('user_id', $user->id)
            ->orderBy('sudah_dikuasai')
            ->orderByDesc('jumlah_salah')
            ->orderByDesc('updated_at')
            ->get();

        $belum = $semua->where('sudah_dikuasai', false);
        $sudah = $semua->where('sudah_dikuasai', true);

        $petaVideo = config('jebolin.mr_bayu_edutech.peta_video', []);
        $kelompok = $belum
            ->groupBy(fn (BukuKesalahan $item): string => (string) ($item->soal?->topikMateri?->subtesUjian?->kode ?? 'UMUM').' — '.($item->soal?->topikMateri?->nama ?? 'Umum'))
            ->map(function ($items, string $judul) use ($petaVideo): array {
                $first = $items->first();
                $kodeSubtes = (string) ($first?->soal?->topikMateri?->subtesUjian?->kode ?? 'UMUM');
                $namaTopik = (string) ($first?->soal?->topikMateri?->nama ?? 'Umum');
                $video = null;
                foreach ($petaVideo as $v) {
                    foreach ($v['kata_kunci'] ?? [] as $k) {
                        if (str_contains(strtolower($namaTopik), strtolower((string) $k))) {
                            $video = $v;
                            break 2;
                        }
                    }
                }
                if (! $video) {
                    foreach ($petaVideo as $v) {
                        if (strtoupper((string) ($v['subtes'] ?? '')) === strtoupper($kodeSubtes)) {
                            $video = $v;
                            break;
                        }
                    }
                }

                return [
                    'judul' => $judul,
                    'jumlah' => $items->count(),
                    'video_mr_bayu' => $video,
                    'daftar' => $items->map(function (BukuKesalahan $row): array {
                        $kunci = $row->soal?->opsiJawaban?->firstWhere('is_benar', true);
                        $tahapLabel = match ((int) $row->tahap_penguasaan) {
                            1 => 'Tahap 1 (H+1)',
                            2 => 'Tahap 2 (H+3)',
                            3 => 'Dikuasai (H+7)',
                            default => 'Baru Masuk (H+1)',
                        };

                        return [
                            'id' => $row->id,
                            'soal_id' => $row->soal_id,
                            'pertanyaan' => (string) ($row->soal?->pertanyaan_html ?? ''),
                            'pembahasan' => (string) ($row->soal?->pembahasan_html ?? ''),
                            'kunci_label' => (string) ($kunci?->label ?? '-'),
                            'alasan_masuk' => $row->alasan_masuk,
                            'jumlah_salah' => $row->jumlah_salah,
                            'tahap_penguasaan' => (int) $row->tahap_penguasaan,
                            'tahap_label' => $tahapLabel,
                            'jadwal_ulang' => $row->jadwal_ulang_berikutnya?->translatedFormat('d M Y') ?? 'Hari ini',
                        ];
                    })->values()->all(),
                ];
            })
            ->values()
            ->all();

        return [
            'total_belum_dikuasai' => $belum->count(),
            'total_sudah_dikuasai' => $sudah->count(),
            'kelompok' => $kelompok,
        ];
    }

    public function mulaiSesiAutoDrill(User $user): SesiUjian
    {
        $soalIds = BukuKesalahan::query()
            ->where('user_id', $user->id)
            ->where('sudah_dikuasai', false)
            ->orderByDesc('jumlah_salah')
            ->orderByDesc('updated_at')
            ->limit(15)
            ->pluck('soal_id')
            ->all();

        if (count($soalIds) === 0) {
            throw new RuntimeException('Belum ada soal salah atau ragu yang perlu dirombak. Selesaikan 1 paket tryout terlebih dahulu.');
        }

        return DB::transaction(function () use ($user, $soalIds): SesiUjian {
            $jalurId = $user->jalur_fokus_id
                ?? JalurUjian::where('slug', 'cpns')->value('id');

            $slug = 'auto-drill-user-'.$user->id;
            $paket = PaketTryout::updateOrCreate(
                ['slug' => $slug],
                [
                    'jalur_ujian_id' => $jalurId,
                    'judul' => 'Rombak Soal Salah (Auto-Drill)',
                    'tipe' => 'auto_drill',
                    'ringkasan' => count($soalIds).' soal prioritas perbaikan',
                    'komposisi_json' => ['Fokus' => count($soalIds).' soal belum dikuasai'],
                    'durasi_menit' => max(10, count($soalIds) * 2),
                    'jumlah_soal' => count($soalIds),
                    'biaya_kredit' => 0,
                    'is_gratis' => true,
                    'batas_gratis_per_user' => 99,
                    'harga_rupiah' => 0,
                    'status' => 'auto_drill',
                ]
            );

            $syncData = [];
            foreach ($soalIds as $idx => $soalId) {
                $syncData[$soalId] = ['nomor_urut' => $idx + 1];
            }
            $paket->daftarSoal()->sync($syncData);

            // Tutup sesi auto-drill lama yang masih berjalan agar mulai bersih
            SesiUjian::query()
                ->where('user_id', $user->id)
                ->where('paket_tryout_id', $paket->id)
                ->where('status', StatusSesiUjian::Berjalan)
                ->update(['status' => StatusSesiUjian::Kedaluwarsa]);

            return SesiUjian::create([
                'user_id' => $user->id,
                'paket_tryout_id' => $paket->id,
                'formasi_seleksi_id' => null,
                'status' => StatusSesiUjian::Berjalan,
                'mulai_pada' => now(),
                'batas_akhir_pada' => now()->addMinutes($paket->durasi_menit),
                'skor_maksimal' => count($soalIds) * 5,
                'jumlah_pelanggaran' => 0,
                'maks_pelanggaran' => 3,
                'integritas_bersih' => true,
                'alasan_selesai' => 'manual',
            ]);
        });
    }
}
