<?php

namespace App\Services\Ujian;

use App\Enums\MetodeSkoring;
use App\Enums\StatusSesiUjian;
use App\Models\AksesPaketUser;
use App\Models\BukuKesalahan;
use App\Models\FormasiSeleksi;
use App\Models\JawabanPeserta;
use App\Models\OpsiJawaban;
use App\Models\PaketTryout;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\User;
use App\Services\Kredit\DompetKreditService;
use App\Services\Peringkat\PapanPeringkatService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class UjianCatService
{
    public function __construct(
        private readonly DompetKreditService $dompetKreditService,
        private readonly PenilaianSkorService $penilaianSkorService,
        private readonly PapanPeringkatService $papanPeringkatService,
    ) {}

    public function mulaiSesi(User $user, PaketTryout $paket): SesiUjian
    {
        $sesiBerjalan = SesiUjian::query()
            ->where('user_id', $user->id)
            ->where('paket_tryout_id', $paket->id)
            ->where('status', StatusSesiUjian::Berjalan)
            ->where('batas_akhir_pada', '>', now())
            ->first();

        if ($sesiBerjalan) {
            return $sesiBerjalan;
        }

        if ($paket->is_tryout_akbar) {
            $statusJadwal = $paket->statusJadwalEvent();
            if ($statusJadwal === 'akan_datang') {
                throw new RuntimeException('Event Tryout Akbar belum dimulai. Cek jadwal pembukaan di halaman paket.');
            }
            if ($statusJadwal === 'berakhir') {
                throw new RuntimeException('Periode Event Tryout Akbar ini sudah berakhir.');
            }

            $sudahIkutEvent = SesiUjian::query()
                ->where('user_id', $user->id)
                ->where('paket_tryout_id', $paket->id)
                ->where('status', StatusSesiUjian::Selesai)
                ->exists();

            if ($sudahIkutEvent) {
                throw new RuntimeException('Event Tryout Akbar hanya dapat diikuti 1 kali per akun. Lihat hasil dan peringkat Anda di Rapor.');
            }
        }

        if ($paket->is_gratis) {
            if ($paket->tipe !== 'auto_drill' && ! $user->sudahLengkapiProfilUjianGratis()) {
                $kurang = implode(', ', $user->daftarSyaratProfilBelumLengkap());
                throw new RuntimeException("Lengkapi profil & verifikasi email terlebih dahulu untuk memulai ujian gratis. Belum lengkap: {$kurang}.");
            }

            $sudahSelesai = SesiUjian::query()
                ->where('user_id', $user->id)
                ->where('paket_tryout_id', $paket->id)
                ->where('status', StatusSesiUjian::Selesai)
                ->count();

            if ($sudahSelesai >= max(1, $paket->batas_gratis_per_user)) {
                throw new RuntimeException('Kuota gratis 1× untuk paket ini sudah digunakan. Pilih paket gratis lainnya atau lanjutkan ke paket berbayar.');
            }
        }

        $punyaAksesPaket = ! $paket->is_gratis && AksesPaketUser::query()
            ->where('user_id', $user->id)
            ->where('paket_tryout_id', $paket->id)
            ->where(function ($q): void {
                $q->whereNull('aktif_sampai')->orWhere('aktif_sampai', '>', now());
            })
            ->exists();

        $daftarSoal = $paket->daftarSoal()->with('opsiJawaban')->get();
        $skorMaksimal = 0.0;
        foreach ($daftarSoal as $soal) {
            $skorMaksimal += $this->bobotMaksimalSoal($soal);
        }

        return DB::transaction(function () use ($user, $paket, $punyaAksesPaket, $skorMaksimal): SesiUjian {
            $sesi = SesiUjian::create([
                'user_id' => $user->id,
                'paket_tryout_id' => $paket->id,
                'formasi_seleksi_id' => $user->formasi_pilihan_id,
                'status' => StatusSesiUjian::Berjalan,
                'mulai_pada' => now(),
                'batas_akhir_pada' => now()->addMinutes($paket->durasi_menit),
                'skor_maksimal' => $skorMaksimal,
                'jumlah_pelanggaran' => 0,
                'maks_pelanggaran' => 3,
                'integritas_bersih' => true,
                'alasan_selesai' => 'manual',
            ]);

            if (! $paket->is_gratis && $paket->harga_rupiah > 0 && ! $punyaAksesPaket) {
                $this->dompetKreditService->potongSaldoRupiah(
                    user: $user,
                    nominalRupiah: $paket->harga_rupiah,
                    referensiTipe: 'sesi_ujian',
                    referensiId: $sesi->id,
                    keterangan: "Pembelian {$paket->judul}"
                );
            }

            return $sesi;
        });
    }

    /**
     * @return array{jumlah_pelanggaran: int, maks_pelanggaran: int, auto_selesai: bool, redirect_url: string|null}
     */
    public function catatPelanggaran(SesiUjian $sesi, string $jenis, string $keterangan): array
    {
        if ($sesi->status === StatusSesiUjian::Selesai) {
            return [
                'jumlah_pelanggaran' => $sesi->jumlah_pelanggaran,
                'maks_pelanggaran' => $sesi->maks_pelanggaran,
                'auto_selesai' => true,
                'redirect_url' => route('rapor.tampil', $sesi),
            ];
        }

        $log = $sesi->log_pelanggaran_json ?? [];
        $log[] = [
            'jenis' => $jenis,
            'keterangan' => $keterangan,
            'waktu' => now()->toIso8601String(),
        ];

        $jumlahBaru = $sesi->jumlah_pelanggaran + 1;
        $sesi->update([
            'jumlah_pelanggaran' => $jumlahBaru,
            'log_pelanggaran_json' => $log,
            'integritas_bersih' => false,
        ]);

        if ($jumlahBaru >= max(1, $sesi->maks_pelanggaran)) {
            $this->selesaikanSesi($sesi, 'pelanggaran_batas');

            return [
                'jumlah_pelanggaran' => $jumlahBaru,
                'maks_pelanggaran' => $sesi->maks_pelanggaran,
                'auto_selesai' => true,
                'redirect_url' => route('rapor.tampil', $sesi),
            ];
        }

        return [
            'jumlah_pelanggaran' => $jumlahBaru,
            'maks_pelanggaran' => $sesi->maks_pelanggaran,
            'auto_selesai' => false,
            'redirect_url' => null,
        ];
    }

    /**
     * Mengembalikan daftar soal dan opsi tanpa kunci jawaban ataupun pembahasan selama ujian berlangsung.
     *
     * @return list<array<string, mixed>>
     */
    public function ambilPayloadSoalTanpaKunci(SesiUjian $sesi): array
    {
        $sesi->load([
            'paketTryout.daftarSoal' => fn ($q) => $q->with([
                'topikMateri.subtesUjian',
                'opsiJawaban:id,soal_id,label,isi_html',
            ]),
            'jawabanPeserta',
        ]);

        $mapJawaban = $sesi->jawabanPeserta->keyBy('soal_id');

        return $sesi->paketTryout->daftarSoal->map(function (Soal $soal, int $idx) use ($mapJawaban): array {
            /** @var JawabanPeserta|null $jawab */
            $jawab = $mapJawaban->get($soal->id);

            return [
                'id' => $soal->id,
                'nomor' => $idx + 1,
                'subtes' => $soal->topikMateri?->subtesUjian?->kode ?? 'UMUM',
                'topik' => $soal->topikMateri?->nama ?? '-',
                'teks' => $this->sanitasiHtmlSoal($soal->pertanyaan_html),
                'teks_sorot' => $this->sanitasiHtmlSoal($soal->pertanyaan_sorot_html ?? $soal->pertanyaan_html),
                'opsi' => $soal->opsiJawaban->map(fn (OpsiJawaban $opsi): array => [
                    'id' => $opsi->id,
                    'label' => $opsi->label,
                    'teks' => $opsi->isi_html,
                ])->values()->all(),
                'opsi_terpilih_id' => $jawab?->opsi_terpilih_id,
                'ditandai_ragu' => (bool) ($jawab?->ditandai_ragu ?? false),
                'opsi_dicoret' => $jawab?->opsi_dicoret_json ?? [],
                'durasi_detik' => (int) ($jawab?->durasi_detik ?? 0),
            ];
        })->values()->all();
    }

    /**
     * @param  array<int, string>  $opsiDicoret
     */
    public function simpanJawabanSementara(
        SesiUjian $sesi,
        int $soalId,
        ?int $opsiId,
        bool $ditandaiRagu,
        array $opsiDicoret,
        int $durasiDetik
    ): void {
        if ($sesi->status !== StatusSesiUjian::Berjalan) {
            return;
        }

        if ($sesi->batas_akhir_pada && now()->greaterThan($sesi->batas_akhir_pada->copy()->addSeconds(5))) {
            abort(422, 'Waktu ujian sudah habis. Jawaban tidak dapat diubah lagi.');
        }

        $batasMaksDetik = $sesi->mulai_pada
            ? max(5, (int) $sesi->mulai_pada->diffInSeconds(now()) + 10)
            : 3600;
        $durasiValid = max(0, min($durasiDetik, $batasMaksDetik));

        $termasukPaket = $sesi->paketTryout->daftarSoal()->where('soal.id', $soalId)->exists();
        if (! $termasukPaket) {
            abort(422, 'Soal tidak termasuk dalam paket ujian ini.');
        }

        $opsiValidId = null;
        if ($opsiId !== null) {
            $opsiValidId = OpsiJawaban::query()
                ->where('id', $opsiId)
                ->where('soal_id', $soalId)
                ->value('id');
        }

        $sebelumnya = JawabanPeserta::query()
            ->where('sesi_ujian_id', $sesi->id)
            ->where('soal_id', $soalId)
            ->first();

        $jumlahGanti = $sebelumnya?->jumlah_ganti_jawaban ?? 0;
        $gantiBenarKeSalah = (bool) ($sebelumnya?->ganti_benar_ke_salah ?? false);

        if ($sebelumnya && $sebelumnya->opsi_terpilih_id !== $opsiValidId && $sebelumnya->opsi_terpilih_id !== null) {
            $jumlahGanti++;
            $opsiLama = OpsiJawaban::find($sebelumnya->opsi_terpilih_id);
            $opsiBaru = $opsiValidId ? OpsiJawaban::find($opsiValidId) : null;
            if ($opsiLama?->is_benar && (! $opsiBaru || ! $opsiBaru->is_benar)) {
                $gantiBenarKeSalah = true;
            }
        }

        JawabanPeserta::updateOrCreate(
            ['sesi_ujian_id' => $sesi->id, 'soal_id' => $soalId],
            [
                'opsi_terpilih_id' => $opsiValidId,
                'durasi_detik' => max($sebelumnya?->durasi_detik ?? 0, $durasiValid),
                'jumlah_ganti_jawaban' => $jumlahGanti,
                'ganti_benar_ke_salah' => $gantiBenarKeSalah,
                'ditandai_ragu' => $ditandaiRagu,
                'opsi_dicoret_json' => array_values(array_unique($opsiDicoret)),
            ]
        );
    }

    public function selesaikanSesi(SesiUjian $sesi, string $alasan = 'manual'): SesiUjian
    {
        if ($sesi->status === StatusSesiUjian::Selesai) {
            return $sesi;
        }

        $hasil = DB::transaction(function () use ($sesi, $alasan): SesiUjian {
            $sesi->load([
                'paketTryout.jalurUjian',
                'paketTryout.daftarSoal' => fn ($q) => $q->with([
                    'topikMateri.subtesUjian',
                    'opsiJawaban',
                    'statistikGlobal',
                ]),
                'formasiSeleksi',
                'jawabanPeserta',
            ]);

            $mapJawaban = $sesi->jawabanPeserta->keyBy('soal_id');
            $rekapSubtes = [];
            $totalSkor = 0.0;
            $skorMaks = 0.0;

            foreach ($sesi->paketTryout->daftarSoal as $soal) {
                $subtes = $soal->topikMateri?->subtesUjian;
                $kodeSubtes = $subtes?->kode ?? 'UMUM';
                if (! isset($rekapSubtes[$kodeSubtes])) {
                    $rekapSubtes[$kodeSubtes] = [
                        'kode' => $kodeSubtes,
                        'nama' => $subtes?->nama ?? $kodeSubtes,
                        'skor' => 0.0,
                        'maks' => 0.0,
                        'pg' => 0.0,
                    ];
                }

                /** @var JawabanPeserta|null $jawab */
                $jawab = $mapJawaban->get($soal->id);
                $opsiTerpilih = $jawab?->opsi_terpilih_id
                    ? $soal->opsiJawaban->firstWhere('id', $jawab->opsi_terpilih_id)
                    : null;

                $evaluasi = $this->penilaianSkorService->evaluasiJawaban(
                    soal: $soal,
                    opsiTerpilih: $opsiTerpilih,
                    durasiDetik: (int) ($jawab?->durasi_detik ?? 0),
                    gantiBenarKeSalah: (bool) ($jawab?->ganti_benar_ke_salah ?? false)
                );

                JawabanPeserta::updateOrCreate(
                    ['sesi_ujian_id' => $sesi->id, 'soal_id' => $soal->id],
                    [
                        'opsi_terpilih_id' => $opsiTerpilih?->id,
                        'skor_diperoleh' => $evaluasi['skor'],
                        'is_benar' => $evaluasi['is_benar'],
                        'durasi_detik' => (int) ($jawab?->durasi_detik ?? 0),
                        'jumlah_ganti_jawaban' => (int) ($jawab?->jumlah_ganti_jawaban ?? 0),
                        'ganti_benar_ke_salah' => (bool) ($jawab?->ganti_benar_ke_salah ?? false),
                        'ditandai_ragu' => (bool) ($jawab?->ditandai_ragu ?? false),
                        'opsi_dicoret_json' => $jawab?->opsi_dicoret_json ?? [],
                        'status_evaluasi' => $evaluasi['status_evaluasi'],
                    ]
                );

                if (! $evaluasi['is_benar'] || ($jawab?->ditandai_ragu ?? false)) {
                    $existingSalah = BukuKesalahan::query()
                        ->where('user_id', $sesi->user_id)
                        ->where('soal_id', $soal->id)
                        ->first();

                    BukuKesalahan::updateOrCreate(
                        ['user_id' => $sesi->user_id, 'soal_id' => $soal->id],
                        [
                            'topik_materi_id' => $soal->topik_materi_id,
                            'sumber_sesi_id' => $sesi->id,
                            'alasan_masuk' => ! $evaluasi['is_benar'] ? ($evaluasi['status_evaluasi'] === 'Ceroboh' ? 'ceroboh' : 'salah') : 'ragu',
                            'jumlah_salah' => ($existingSalah?->jumlah_salah ?? 0) + ($evaluasi['is_benar'] ? 0 : 1),
                            'sudah_dikuasai' => false,
                            'tahap_penguasaan' => 0,
                            'jadwal_ulang_berikutnya' => now()->addDay(),
                            'terakhir_diulang_pada' => now(),
                        ]
                    );
                } else {
                    $existingBenar = BukuKesalahan::query()
                        ->where('user_id', $sesi->user_id)
                        ->where('soal_id', $soal->id)
                        ->where('sudah_dikuasai', false)
                        ->first();

                    if ($existingBenar) {
                        $tahapBaru = min(3, ((int) $existingBenar->tahap_penguasaan) + 1);
                        $hariBerikutnya = match ($tahapBaru) {
                            1 => 1,
                            2 => 3,
                            default => 7,
                        };
                        $existingBenar->update([
                            'tahap_penguasaan' => $tahapBaru,
                            'jadwal_ulang_berikutnya' => now()->addDays($hariBerikutnya),
                            'sudah_dikuasai' => true,
                            'terakhir_diulang_pada' => now(),
                        ]);
                    }
                }

                $maksSoal = $this->bobotMaksimalSoal($soal);
                $rekapSubtes[$kodeSubtes]['skor'] += $evaluasi['skor'];
                $rekapSubtes[$kodeSubtes]['maks'] += $maksSoal;
                $totalSkor += $evaluasi['skor'];
                $skorMaks += $maksSoal;
            }

            $jalurSlug = (string) ($sesi->paketTryout?->jalurUjian?->slug ?? 'cpns');
            $pgMap = $this->ambilPetaPassingGradeResmi($jalurSlug, $sesi->formasiSeleksi);

            $lulusSemua = true;
            foreach ($rekapSubtes as &$sub) {
                $kode = strtoupper((string) $sub['kode']);
                if (isset($pgMap[$kode]) && $pgMap[$kode]['maks'] > 0) {
                    $aturan = $pgMap[$kode];
                    if (abs($sub['maks'] - $aturan['maks']) < 0.01) {
                        $sub['pg'] = (float) $aturan['pg'];
                    } else {
                        $sub['pg'] = (float) round($sub['maks'] * ($aturan['pg'] / $aturan['maks']), 0);
                    }
                } else {
                    $sub['pg'] = (float) round($sub['maks'] * 0.6, 0);
                }

                if ($sub['skor'] < $sub['pg']) {
                    $lulusSemua = false;
                }
            }
            unset($sub);

            $persentil = $this->hitungPersentilNyataDb($sesi, $totalSkor);

            $sesi->update([
                'status' => StatusSesiUjian::Selesai,
                'selesai_pada' => now(),
                'total_skor' => $totalSkor,
                'skor_maksimal' => $skorMaks,
                'rincian_subtes_json' => array_values($rekapSubtes),
                'lulus_ambang_batas' => $lulusSemua,
                'persentil_nasional' => $persentil,
                'alasan_selesai' => $alasan,
                'kode_verifikasi' => $sesi->kode_verifikasi ?: 'JBL-'.strtoupper(Str::random(10)),
            ]);

            return $sesi->fresh();
        });

        $this->papanPeringkatService->invalidateCache($hasil->paketTryout->jalur_ujian_id);
        $this->papanPeringkatService->invalidateCacheFormasi($hasil->formasi_seleksi_id);

        return $hasil;
    }

    private function bobotMaksimalSoal(Soal $soal): float
    {
        if ($soal->metode_skoring === MetodeSkoring::SkalaTkp) {
            $maxOpsi = (int) ($soal->opsiJawaban->max('poin_opsi') ?? 5);

            return (float) max(1, $maxOpsi);
        }

        $bobot = (float) ($soal->bobot_benar ?? 5.0);

        return $bobot > 0 ? $bobot : 5.0;
    }

    /**
     * @return array<string, array{pg: float, maks: float}>
     */
    private function ambilPetaPassingGradeResmi(string $jalurSlug, ?FormasiSeleksi $formasi): array
    {
        $cfg = config("jebolin.passing_grade.{$jalurSlug}.subtes", []);
        $map = [];

        foreach ($cfg as $item) {
            $kode = strtoupper((string) ($item['kode'] ?? ''));
            if ($kode === '') {
                continue;
            }
            $pg = (float) ($item['pg'] ?? 0);
            $maks = (float) ($item['maks'] ?? 100);
            $map[$kode] = ['pg' => $pg, 'maks' => $maks];
        }

        if ($jalurSlug === 'cpns' && $formasi && $formasi->jenis_formasi && isset($map['TIU'])) {
            $jenis = strtoupper($formasi->jenis_formasi);
            if (str_contains($jenis, 'CUMLAUDE') || str_contains($jenis, 'TERBAIK') || str_contains($jenis, 'DIASPORA')) {
                $map['TIU']['pg'] = 85.0;
            } elseif (str_contains($jenis, 'DISABILITAS') || str_contains($jenis, 'PAPUA')) {
                $map['TIU']['pg'] = 60.0;
            }
        }

        return $map;
    }

    private function hitungPersentilNyataDb(SesiUjian $sesi, float $totalSkor): int
    {
        $sesiPembanding = SesiUjian::query()
            ->where('paket_tryout_id', $sesi->paket_tryout_id)
            ->where('status', StatusSesiUjian::Selesai)
            ->where('integritas_bersih', true)
            ->where('user_id', '!=', $sesi->user_id)
            ->orderByDesc('total_skor')
            ->get(['user_id', 'total_skor']);

        $skorTerbaikPerUser = [];
        foreach ($sesiPembanding as $row) {
            if (! isset($skorTerbaikPerUser[$row->user_id])) {
                $skorTerbaikPerUser[$row->user_id] = (float) $row->total_skor;
            }
        }

        $lebihTinggi = 0;
        foreach ($skorTerbaikPerUser as $skor) {
            if ($skor > $totalSkor) {
                $lebihTinggi++;
            }
        }

        $totalPeserta = count($skorTerbaikPerUser) + 1;
        $peringkat = $lebihTinggi + 1;

        return max(1, min(100, (int) ceil(($peringkat / $totalPeserta) * 100)));
    }

    private function sanitasiHtmlSoal(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        $bersih = strip_tags($html, '<p><br><strong><b><em><i><u><sub><sup><mark><ul><ol><li><span>');
        $bersih = preg_replace('/\s+on[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $bersih) ?? $bersih;
        $bersih = preg_replace('/(href|src)\s*=\s*["\']?\s*javascript:[^"\'>\s]*/i', '', $bersih) ?? $bersih;

        return $bersih;
    }
}
