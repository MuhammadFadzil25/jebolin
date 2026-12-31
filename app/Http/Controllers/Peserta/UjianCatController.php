<?php

namespace App\Http\Controllers\Peserta;

use App\Enums\StatusSesiUjian;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ujian\SimpanJawabanRequest;
use App\Jobs\KirimNotifikasiSesiSelesaiJob;
use App\Models\BukuKesalahan;
use App\Models\LaporanSoal;
use App\Models\PaketTryout;
use App\Models\SesiUjian;
use App\Services\Formasi\AmbangAmanFormasiService;
use App\Services\Peringkat\PapanPeringkatService;
use App\Services\Ujian\UjianCatService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class UjianCatController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly UjianCatService $ujianCatService,
        private readonly PapanPeringkatService $papanPeringkatService,
    ) {}

    public function mulai(Request $request, PaketTryout $paket): RedirectResponse
    {
        if ($paket->status !== 'aktif') {
            return back()->with('galat', 'Paket tryout ini belum tersedia.');
        }

        try {
            $sesi = $this->ujianCatService->mulaiSesi($request->user(), $paket);
        } catch (RuntimeException $e) {
            if (str_contains($e->getMessage(), 'Lengkapi profil')) {
                return redirect()->route('akun.keamanan')->with('galat', $e->getMessage());
            }

            return back()->with('galat', $e->getMessage());
        }

        return redirect()->route('ujian.tampil', $sesi);
    }

    public function tampil(SesiUjian $sesi): View|RedirectResponse
    {
        $this->authorize('view', $sesi);

        if ($sesi->status === StatusSesiUjian::Selesai) {
            return redirect()->route('rapor.tampil', $sesi);
        }

        if ($sesi->batas_akhir_pada->isPast()) {
            $sesiSelesai = $this->ujianCatService->selesaikanSesi($sesi, 'waktu_habis');
            KirimNotifikasiSesiSelesaiJob::dispatch($sesiSelesai->id);

            return redirect()->route('rapor.tampil', $sesiSelesai);
        }

        $sesi->load(['user:id,name', 'paketTryout.jalurUjian', 'formasiSeleksi:id,nama_instansi,nama_jabatan']);
        $daftarSoal = $this->ujianCatService->ambilPayloadSoalTanpaKunci($sesi);
        $sisaDetik = max(0, (int) now()->diffInSeconds($sesi->batas_akhir_pada, false));

        return view('peserta.ujian-cat', [
            'sesi' => $sesi,
            'jalur' => $sesi->paketTryout->jalurUjian,
            'daftarSoal' => $daftarSoal,
            'sisaDetik' => $sisaDetik,
        ]);
    }

    public function simpanJawaban(SimpanJawabanRequest $request, SesiUjian $sesi): JsonResponse
    {
        $this->authorize('update', $sesi);

        $validated = $request->validated();

        $this->ujianCatService->simpanJawabanSementara(
            sesi: $sesi,
            soalId: (int) $validated['soal_id'],
            opsiId: isset($validated['opsi_id']) ? (int) $validated['opsi_id'] : null,
            ditandaiRagu: (bool) ($validated['ditandai_ragu'] ?? false),
            opsiDicoret: $validated['opsi_dicoret'] ?? [],
            durasiDetik: (int) ($validated['durasi_detik'] ?? 0)
        );

        return response()->json([
            'success' => true,
            'message' => 'Jawaban tersimpan.',
            'sisa_detik' => max(0, (int) now()->diffInSeconds($sesi->batas_akhir_pada, false)),
        ]);
    }

    public function catatPelanggaran(Request $request, SesiUjian $sesi): JsonResponse
    {
        $this->authorize('update', $sesi);

        $validated = $request->validate([
            'jenis' => ['required', 'string', 'in:pindah_tab,keluar_fullscreen,kehilangan_fokus'],
            'keterangan' => ['nullable', 'string', 'max:180'],
        ]);

        $hasil = $this->ujianCatService->catatPelanggaran(
            sesi: $sesi,
            jenis: $validated['jenis'],
            keterangan: $validated['keterangan'] ?? 'Terdeteksi keluar dari area ujian.'
        );

        if ($hasil['auto_selesai']) {
            KirimNotifikasiSesiSelesaiJob::dispatch($sesi->id);
        }

        return response()->json([
            'success' => true,
            'message' => $hasil['auto_selesai']
                ? 'Batas pelanggaran tercapai. Ujian otomatis dikumpulkan.'
                : "Peringatan {$hasil['jumlah_pelanggaran']}/{$hasil['maks_pelanggaran']}: tetap berada di layar ujian.",
            ...$hasil,
        ]);
    }

    public function selesai(SesiUjian $sesi): RedirectResponse
    {
        $this->authorize('update', $sesi);

        $sesiSelesai = $this->ujianCatService->selesaikanSesi($sesi, 'manual');
        KirimNotifikasiSesiSelesaiJob::dispatch($sesiSelesai->id);

        return redirect()->route('rapor.tampil', $sesiSelesai);
    }

    public function rapor(SesiUjian $sesi): View
    {
        $this->authorize('view', $sesi);

        if ($sesi->status === StatusSesiUjian::Berjalan) {
            $sesi = $this->ujianCatService->selesaikanSesi($sesi, 'manual');
        }

        $sesi->load([
            'user',
            'paketTryout.jalurUjian',
            'formasiSeleksi',
            'jawabanPeserta.soal.topikMateri.subtesUjian',
            'jawabanPeserta.soal.statistikGlobal',
            'jawabanPeserta.soal.opsiJawaban',
            'jawabanPeserta.opsiTerpilih',
        ]);

        $jumlahBukuKesalahan = BukuKesalahan::query()
            ->where('user_id', $sesi->user_id)
            ->where('sudah_dikuasai', false)
            ->count();

        $laporanUserSoalIds = LaporanSoal::query()
            ->where('user_id', $sesi->user_id)
            ->where('sesi_ujian_id', $sesi->id)
            ->pluck('soal_id')
            ->all();

        if (! $sesi->kode_verifikasi) {
            $sesi->update(['kode_verifikasi' => 'JBL-'.strtoupper(Str::random(10))]);
        }

        $petaVideo = config('jebolin.mr_bayu_edutech.peta_video', []);
        $jumlahGantiSalah = $sesi->jawabanPeserta->where('ganti_benar_ke_salah', true)->count();
        $jumlahKosong = $sesi->jawabanPeserta->whereNull('opsi_terpilih_id')->count();
        $jumlahTerburu = $sesi->jawabanPeserta
            ->filter(fn ($j): bool => $j->opsi_terpilih_id !== null && ! $j->is_benar && (int) $j->durasi_detik > 0 && (int) $j->durasi_detik < 10)
            ->count();

        $poinHilangCeroboh = $jumlahGantiSalah * 5;
        $poinHilangKosong = $jumlahKosong * 5;
        $poinHilangTerburu = $jumlahTerburu * 5;
        $autopsiPoin = [
            'ganti_salah_soal' => $jumlahGantiSalah,
            'ganti_salah_poin' => $poinHilangCeroboh,
            'kosong_soal' => $jumlahKosong,
            'kosong_poin' => $poinHilangKosong,
            'terburu_soal' => $jumlahTerburu,
            'terburu_poin' => $poinHilangTerburu,
            'total_hilang' => $poinHilangCeroboh + $poinHilangKosong + $poinHilangTerburu,
            'potensi_skor' => min((float) $sesi->skor_maksimal, (float) $sesi->total_skor + $poinHilangCeroboh + $poinHilangKosong + $poinHilangTerburu),
        ];

        $barisAnalitik = $sesi->jawabanPeserta
            ->sortBy('soal_id')
            ->values()
            ->map(function ($jawaban, int $idx) use ($petaVideo, $laporanUserSoalIds): array {
                $soal = $jawaban->soal;
                $stat = $soal?->statistikGlobal;
                $kodeSubtes = (string) ($soal?->topikMateri?->subtesUjian?->kode ?? 'UMUM');
                $namaTopik = (string) ($soal?->topikMateri?->nama ?? '-');
                $rekomendasiVideo = $this->cocokkanVideoMrBayu($kodeSubtes, $namaTopik, $petaVideo);

                return [
                    'no' => $idx + 1,
                    'soal_id' => $soal?->id,
                    'subtes' => $kodeSubtes,
                    'topik' => $namaTopik,
                    'pertanyaan' => $soal?->pertanyaan_html ?? '',
                    'pembahasan' => $soal?->pembahasan_html ?? '',
                    'jawaban_label' => $jawaban->opsiTerpilih?->label ?? '-',
                    'kunci_label' => $soal?->opsiJawaban?->firstWhere('is_benar', true)?->label ?? '-',
                    'opsi_detail' => $soal?->opsiJawaban?->map(fn ($opsi): array => [
                        'label' => $opsi->label,
                        'isi' => $opsi->isi_html,
                        'is_benar' => (bool) $opsi->is_benar,
                        'poin' => (int) $opsi->poin_opsi,
                        'penjelasan' => $opsi->penjelasan_opsi,
                        'dipilih' => $jawaban->opsi_terpilih_id === $opsi->id,
                    ])->values()->all() ?? [],
                    'skor' => $jawaban->skor_diperoleh,
                    'waktu_anda' => $jawaban->durasi_detik,
                    'waktu_topper' => (int) ($stat?->rata_waktu_topper_detik ?? 30),
                    'persen_benar' => (float) ($stat?->persen_benar ?? 60),
                    'persen_lewati' => (float) ($stat?->persen_lewati ?? 10),
                    'evaluasi' => $jawaban->status_evaluasi ?? 'Dilewati',
                    'ganti_benar_ke_salah' => (bool) $jawaban->ganti_benar_ke_salah,
                    'sudah_dilaporkan' => in_array($soal?->id, $laporanUserSoalIds, true),
                    'video_mr_bayu' => $rekomendasiVideo,
                ];
            });

        $topikLemah = $barisAnalitik
            ->whereNotIn('evaluasi', ['Tepat'])
            ->first()['topik'] ?? 'Semua topik terjawab tepat';

        $peringkatTigaLapis = $this->papanPeringkatService->ambilPeringkatSesi($sesi);
        $simulasiFormasi = $sesi->user
            ? $this->papanPeringkatService->simulasiPindahFormasi($sesi->user, (float) $sesi->total_skor, 6)
            : [];

        // Prediktor Skor Realistis Hari H (faktor grogi CAT & stabilitas subtes)
        $skorTo = (float) $sesi->total_skor;
        $skorMaks = max(1.0, (float) $sesi->skor_maksimal);
        $subtesList = is_array($sesi->rincian_subtes_json) ? array_values($sesi->rincian_subtes_json) : [];
        $twkRasio = 1.0;
        $tiuRasio = 1.0;
        foreach ($subtesList as $sub) {
            $kode = strtoupper((string) ($sub['kode'] ?? ''));
            $maksSub = max(1.0, (float) ($sub['maks'] ?? 100));
            $rasioSub = (float) ($sub['skor'] ?? 0) / $maksSub;
            if ($kode === 'TWK') {
                $twkRasio = $rasioSub;
            } elseif ($kode === 'TIU') {
                $tiuRasio = $rasioSub;
            }
        }
        $penaltiDasar = $skorMaks >= 500 ? 22 : (int) round($skorMaks * 0.04);
        $penaltiTambahan = ($twkRasio < 0.55 || $tiuRasio < 0.55) ? ($skorMaks >= 500 ? 8 : (int) round($skorMaks * 0.015)) : 0;
        $bonusAtas = $skorMaks >= 500 ? 8 : (int) round($skorMaks * 0.015);
        $bawahHariH = max(0, (int) round($skorTo - ($penaltiDasar + $penaltiTambahan)));
        $atasHariH = min((int) $skorMaks, (int) round($skorTo + $bonusAtas));

        $ambangAcuan = null;
        $saranHariH = 'Pertahankan ritme pengerjaan 100 menit dan hindari mengganti jawaban yang sudah yakin.';
        if ($sesi->formasiSeleksi) {
            $infoAmbang = app(AmbangAmanFormasiService::class)->hitung($sesi->formasiSeleksi, $sesi->user);
            $ambangAcuan = (int) ($infoAmbang['proyeksi_2027']['skor_target'] ?? $infoAmbang['ambang_aman'] ?? 0);
            if ($bawahHariH >= $ambangAcuan) {
                $saranHariH = "Batas bawah hari H Anda ({$bawahHariH}) sudah berada di atas target aman formasi ({$ambangAcuan}). Fokus jaga konsistensi & kesiapan SKB.";
            } else {
                $kurang = max(1, $ambangAcuan - $bawahHariH);
                $saranHariH = "Untuk aman dari efek grogi CAT terhadap target formasi ({$ambangAcuan}), naikkan skor TO minimal +{$kurang} poin (prioritaskan TIU yang paling stabil).";
            }
        }

        $prediksiHariH = [
            'skor_to' => round($skorTo, 1),
            'skor_maks' => (int) $skorMaks,
            'batas_bawah' => $bawahHariH,
            'batas_atas' => $atasHariH,
            'penalti_grogi' => $penaltiDasar + $penaltiTambahan,
            'ambang_formasi' => $ambangAcuan,
            'saran' => $saranHariH,
            'catatan_stabilitas' => $tiuRasio < 0.65
                ? 'Stabilitas TIU perlu diperkuat — subtes numerik/logika paling konsisten menyumbang poin saat hari H.'
                : 'Fondasi TIU sudah cukup stabil; waspadai varians tinggi pada soal penalaran panjang TWK.',
        ];

        $totalSoalEvaluasi = $barisAnalitik->count();
        $jumlahBenar = $barisAnalitik->where('evaluasi', 'Tepat')->count();
        $jumlahLambat = $barisAnalitik->filter(fn (array $b): bool => (int) $b['waktu_anda'] > (int) $b['waktu_topper'])->count();
        $jumlahSalah = max(0, $totalSoalEvaluasi - $jumlahBenar - $jumlahKosong);
        $jumlahTerjawab = max(0, $totalSoalEvaluasi - $jumlahKosong);
        $totalPaket = max($totalSoalEvaluasi, (int) ($sesi->paketTryout?->jumlah_soal ?? 0));
        $rataWaktuAnda = $totalSoalEvaluasi > 0 ? (int) round($barisAnalitik->avg('waktu_anda')) : 0;
        $rataWaktuTopper = $totalSoalEvaluasi > 0 ? (int) round($barisAnalitik->avg('waktu_topper')) : 30;
        $ringkasanEvaluasi = [
            'total_soal' => $totalSoalEvaluasi,
            'total_paket' => $totalPaket,
            'terjawab' => $jumlahTerjawab,
            'benar' => $jumlahBenar,
            'salah' => $jumlahSalah,
            'kosong' => $jumlahKosong,
            'rata_waktu_anda' => $rataWaktuAnda,
            'rata_waktu_topper' => $rataWaktuTopper,
            'jumlah_lambat' => $jumlahLambat,
        ];

        // Rincian Benar / Salah / Kosong per Subtes (TWK, TIU, TKP, dst.)
        $petaMetaSubtes = collect(is_array($sesi->rincian_subtes_json) ? $sesi->rincian_subtes_json : [])
            ->keyBy(fn (array $s): string => strtoupper((string) ($s['kode'] ?? 'UMUM')));

        $semuaKodeSubtes = $petaMetaSubtes->keys()
            ->merge($barisAnalitik->pluck('subtes')->map(fn ($k): string => strtoupper((string) $k)))
            ->unique()
            ->values();

        $urutanUtama = ['TWK' => 1, 'TIU' => 2, 'TKP' => 3];
        $semuaKodeSubtes = $semuaKodeSubtes->sortBy(fn (string $k): int => $urutanUtama[$k] ?? 99)->values();

        $rekapSubtes = $semuaKodeSubtes->map(function (string $kode) use ($barisAnalitik, $petaMetaSubtes): array {
            $itemSoal = $barisAnalitik->filter(fn (array $b): bool => strtoupper((string) $b['subtes']) === $kode);
            $meta = $petaMetaSubtes->get($kode, []);
            $totalSub = $itemSoal->count();
            $benarSub = $itemSoal->where('evaluasi', 'Tepat')->count();
            $kosongSub = $itemSoal->filter(fn (array $b): bool => ($b['jawaban_label'] ?? '-') === '-')->count();
            $salahSub = max(0, $totalSub - $benarSub - $kosongSub);
            $terjawabSub = max(0, $totalSub - $kosongSub);
            $skorSub = (float) ($meta['skor'] ?? $itemSoal->sum('skor'));
            $maksSub = (float) ($meta['maks'] ?? max(1, $totalSub * 5));
            $pgSub = (float) ($meta['pg'] ?? 0);
            $namaSub = (string) ($meta['nama'] ?? match ($kode) {
                'TWK' => 'Tes Wawasan Kebangsaan',
                'TIU' => 'Tes Inteligensi Umum',
                'TKP' => 'Tes Karakteristik Pribadi',
                default => $kode,
            });

            return [
                'kode' => $kode,
                'nama' => $namaSub,
                'total_soal' => $totalSub,
                'terjawab' => $terjawabSub,
                'benar' => $benarSub,
                'salah' => $salahSub,
                'kosong' => $kosongSub,
                'skor' => round($skorSub, 1),
                'maks' => round($maksSub, 1),
                'pg' => round($pgSub, 1),
                'akurasi_persen' => $totalSub > 0 ? (int) round(($benarSub / $totalSub) * 100) : 0,
                'lulus_pg' => $pgSub > 0 ? $skorSub >= $pgSub : null,
            ];
        })->all();

        $jamWib = (int) now('Asia/Jakarta')->format('G');
        $salamWaktu = match (true) {
            $jamWib >= 4 && $jamWib < 11 => 'Selamat Pagi',
            $jamWib >= 11 && $jamWib < 15 => 'Selamat Siang',
            $jamWib >= 15 && $jamWib < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
        $namaPanggilan = trim(explode(' ', trim((string) ($sesi->user?->name ?? 'Peserta')))[0] ?? 'Peserta');

        return view('peserta.rapor', [
            'sesi' => $sesi,
            'jalur' => $sesi->paketTryout->jalurUjian,
            'salamWaktu' => $salamWaktu,
            'namaPanggilan' => $namaPanggilan,
            'ringkasanEvaluasi' => $ringkasanEvaluasi,
            'rekapSubtes' => $rekapSubtes,
            'barisAnalitik' => $barisAnalitik,
            'topikLemah' => $topikLemah,
            'jumlahBukuKesalahan' => $jumlahBukuKesalahan,
            'jumlahGantiSalah' => $jumlahGantiSalah,
            'poinHilangCeroboh' => $poinHilangCeroboh,
            'autopsiPoin' => $autopsiPoin,
            'prediksiHariH' => $prediksiHariH,
            'peringkatTigaLapis' => $peringkatTigaLapis,
            'simulasiFormasi' => $simulasiFormasi,
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $petaVideo
     * @return array<string, mixed>|null
     */
    private function cocokkanVideoMrBayu(string $subtes, string $topik, array $petaVideo): ?array
    {
        $topikLower = strtolower($topik);
        foreach ($petaVideo as $video) {
            foreach ($video['kata_kunci'] ?? [] as $kata) {
                if (str_contains($topikLower, strtolower((string) $kata))) {
                    return $video;
                }
            }
        }

        foreach ($petaVideo as $video) {
            if (strtoupper((string) ($video['subtes'] ?? '')) === strtoupper($subtes)) {
                return $video;
            }
        }

        return $petaVideo[count($petaVideo) - 1] ?? null;
    }
}
