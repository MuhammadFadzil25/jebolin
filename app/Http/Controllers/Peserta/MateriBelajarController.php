<?php

namespace App\Http\Controllers\Peserta;

use App\Enums\StatusSesiUjian;
use App\Http\Controllers\Controller;
use App\Models\AksesPaketUser;
use App\Models\BukuKesalahan;
use App\Models\JalurUjian;
use App\Models\JawabanPeserta;
use App\Models\LaporanSoal;
use App\Models\PaketTryout;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\SubtesUjian;
use App\Models\TopikMateri;
use App\Services\Ujian\UjianCatService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MateriBelajarController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly UjianCatService $ujianCatService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $user->load('jalurFokus');

        $jalurAktif = $user->jalurFokus ?? JalurUjian::where('slug', 'cpns')->first();
        $petaVideo = config('jebolin.mr_bayu_edutech.peta_video', []);
        $mrBayuMeta = config('jebolin.mr_bayu_edutech', []);

        // Hitung akurasi riil user per topik materi dari seluruh jawaban
        $statistikTopik = JawabanPeserta::query()
            ->join('sesi_ujian', 'sesi_ujian.id', '=', 'jawaban_peserta.sesi_ujian_id')
            ->join('soal', 'soal.id', '=', 'jawaban_peserta.soal_id')
            ->where('sesi_ujian.user_id', $user->id)
            ->where('sesi_ujian.status', StatusSesiUjian::Selesai->value)
            ->selectRaw('soal.topik_materi_id, COUNT(*) as total_dijawab, SUM(CASE WHEN jawaban_peserta.is_benar = 1 THEN 1 ELSE 0 END) as total_benar')
            ->groupBy('soal.topik_materi_id')
            ->get()
            ->keyBy('topik_materi_id');

        $modulSubtes = [];
        if ($jalurAktif) {
            $subtesList = SubtesUjian::query()
                ->with(['topikMateri' => fn ($q) => $q->orderBy('id')])
                ->where('jalur_ujian_id', $jalurAktif->id)
                ->orderBy('id')
                ->get();

            $jumlahSoalPerTopik = Soal::query()
                ->selectRaw('topik_materi_id, COUNT(*) as jumlah')
                ->groupBy('topik_materi_id')
                ->pluck('jumlah', 'topik_materi_id');

            foreach ($subtesList as $sub) {
                $targetPgPersen = $sub->skor_maksimal > 0 && $sub->passing_grade > 0
                    ? (int) round(($sub->passing_grade / $sub->skor_maksimal) * 100)
                    : 60;
                $topikItems = [];
                $sumDijawab = 0;
                $sumBenar = 0;

                foreach ($sub->topikMateri as $topik) {
                    $stat = $statistikTopik->get($topik->id);
                    $dijawab = (int) ($stat->total_dijawab ?? 0);
                    $benar = (int) ($stat->total_benar ?? 0);
                    $akurasi = $dijawab > 0 ? (int) round(($benar / $dijawab) * 100) : null;
                    $sumDijawab += $dijawab;
                    $sumBenar += $benar;

                    $statusPenguasaan = match (true) {
                        $akurasi === null => 'belum_diuji',
                        $akurasi >= $targetPgPersen => 'lulus_pg',
                        default => 'perlu_penguatan',
                    };

                    $topikItems[] = [
                        'id' => $topik->id,
                        'nama' => $topik->nama,
                        'jumlah_soal_bank' => (int) ($jumlahSoalPerTopik[$topik->id] ?? 0),
                        'dijawab' => $dijawab,
                        'benar' => $benar,
                        'akurasi' => $akurasi,
                        'target_pg_persen' => $targetPgPersen,
                        'status' => $statusPenguasaan,
                        'video' => $this->cariVideoUntukTopik($petaVideo, (string) $sub->kode, $topik->nama),
                    ];
                }

                $modulSubtes[] = [
                    'id' => $sub->id,
                    'kode' => $sub->kode,
                    'nama' => $sub->nama,
                    'passing_grade' => (int) $sub->passing_grade,
                    'skor_maksimal' => (int) $sub->skor_maksimal,
                    'target_pg_persen' => $targetPgPersen,
                    'total_dijawab' => $sumDijawab,
                    'total_benar' => $sumBenar,
                    'akurasi_subtes' => $sumDijawab > 0 ? (int) round(($sumBenar / $sumDijawab) * 100) : null,
                    'topik' => $topikItems,
                ];
            }
        }

        $topikLemahUser = BukuKesalahan::query()
            ->with('topikMateri.subtesUjian')
            ->where('user_id', $user->id)
            ->where('sudah_dikuasai', false)
            ->orderByDesc('jumlah_salah')
            ->get()
            ->groupBy('topik_materi_id')
            ->map(function ($items): array {
                $first = $items->first();

                return [
                    'subtes' => (string) ($first->topikMateri?->subtesUjian?->kode ?? 'UMUM'),
                    'topik' => (string) ($first->topikMateri?->nama ?? 'Umum'),
                    'jumlah_salah' => (int) $items->sum('jumlah_salah'),
                ];
            })
            ->values();

        $rekomendasiIds = [];
        $videoRekomendasi = [];
        foreach ($topikLemahUser as $lemah) {
            $cocok = $this->cariVideoUntukTopik($petaVideo, $lemah['subtes'], $lemah['topik']);
            if ($cocok && ! in_array($cocok['id'], $rekomendasiIds, true)) {
                $rekomendasiIds[] = $cocok['id'];
                $videoRekomendasi[] = [
                    ...$cocok,
                    'alasan' => "Direkomendasikan karena {$lemah['jumlah_salah']}× evaluasi pada {$lemah['subtes']} · {$lemah['topik']}",
                ];
            }
        }

        $paketBankSoal = PaketTryout::query()
            ->where('status', 'aktif')
            ->where('kategori_produk', 'bank_soal')
            ->when($jalurAktif, fn ($q) => $q->where('jalur_ujian_id', $jalurAktif->id))
            ->orderBy('id')
            ->get();

        $aksesPaketIds = AksesPaketUser::query()
            ->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('aktif_sampai')->orWhere('aktif_sampai', '>', now()))
            ->pluck('paket_tryout_id')
            ->all();

        $tryoutSelesai = SesiUjian::query()
            ->with(['paketTryout:id,judul,jalur_ujian_id,jumlah_soal,tipe', 'formasiSeleksi:id,nama_instansi,nama_jabatan'])
            ->withCount([
                'jawabanPeserta as total_jawaban_count',
                'jawabanPeserta as jawaban_benar_count' => fn ($q) => $q->where('is_benar', true),
                'jawabanPeserta as jawaban_kosong_count' => fn ($q) => $q->whereNull('opsi_terpilih_id'),
            ])
            ->where('user_id', $user->id)
            ->where('status', StatusSesiUjian::Selesai)
            ->latest('selesai_pada')
            ->latest('id')
            ->get()
            ->filter(fn (SesiUjian $s): bool => ($s->paketTryout?->tipe ?? '') !== 'auto_drill')
            ->values();

        $jamWib = (int) now('Asia/Jakarta')->format('G');
        $salamWaktu = match (true) {
            $jamWib >= 4 && $jamWib < 11 => 'Selamat Pagi',
            $jamWib >= 11 && $jamWib < 15 => 'Selamat Siang',
            $jamWib >= 15 && $jamWib < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
        $namaPanggilan = trim(explode(' ', trim((string) $user->name))[0] ?? $user->name);

        return view('peserta.materi', [
            'user' => $user,
            'salamWaktu' => $salamWaktu,
            'namaPanggilan' => $namaPanggilan,
            'jalurAktif' => $jalurAktif,
            'mrBayuMeta' => $mrBayuMeta,
            'modulSubtes' => $modulSubtes,
            'tryoutSelesai' => $tryoutSelesai,
            'videoRekomendasi' => $videoRekomendasi,
            'semuaVideo' => $petaVideo,
            'topikLemahUser' => $topikLemahUser,
            'paketBankSoal' => $paketBankSoal,
            'aksesPaketIds' => $aksesPaketIds,
        ]);
    }

    public function pembahasan(Request $request, SesiUjian $sesi): View|RedirectResponse
    {
        $this->authorize('view', $sesi);

        if ($sesi->status !== StatusSesiUjian::Selesai) {
            return redirect()->route('ujian.tampil', $sesi);
        }

        $sesi->load([
            'user:id,name',
            'paketTryout.jalurUjian',
            'formasiSeleksi:id,nama_instansi,nama_jabatan',
            'jawabanPeserta.soal.topikMateri.subtesUjian',
            'jawabanPeserta.soal.statistikGlobal',
            'jawabanPeserta.soal.opsiJawaban',
            'jawabanPeserta.opsiTerpilih',
        ]);

        $laporanUserSoalIds = LaporanSoal::query()
            ->where('user_id', $sesi->user_id)
            ->where('sesi_ujian_id', $sesi->id)
            ->pluck('soal_id')
            ->all();

        $petaVideo = config('jebolin.mr_bayu_edutech.peta_video', []);
        $urutanUtama = ['TWK' => 1, 'TIU' => 2, 'TKP' => 3];

        $barisSoal = $sesi->jawabanPeserta
            ->sortBy('soal_id')
            ->values()
            ->map(function ($jawaban, int $idx) use ($petaVideo, $laporanUserSoalIds): array {
                $soal = $jawaban->soal;
                $stat = $soal?->statistikGlobal;
                $kodeSubtes = strtoupper((string) ($soal?->topikMateri?->subtesUjian?->kode ?? 'UMUM'));
                $namaTopik = (string) ($soal?->topikMateri?->nama ?? '-');
                $statusKosong = $jawaban->opsi_terpilih_id === null;

                return [
                    'no' => $idx + 1,
                    'soal_id' => $soal?->id,
                    'subtes' => $kodeSubtes,
                    'topik' => $namaTopik,
                    'level_kesulitan' => $soal?->level_kesulitan?->value ?? 'menengah',
                    'level_label' => $soal?->level_kesulitan?->label() ?? 'Menengah',
                    'tahun_referensi' => $soal?->tahun_referensi,
                    'sumber_referensi' => $soal?->sumber_referensi,
                    'pertanyaan' => (string) ($soal?->pertanyaan_html ?? ''),
                    'pembahasan' => (string) ($soal?->pembahasan_html ?? ''),
                    'jawaban_label' => $jawaban->opsiTerpilih?->label ?? '-',
                    'kunci_label' => $soal?->opsiJawaban?->firstWhere('is_benar', true)?->label ?? '-',
                    'opsi_detail' => $soal?->opsiJawaban?->map(fn ($opsi): array => [
                        'label' => $opsi->label,
                        'isi' => (string) $opsi->isi_html,
                        'is_benar' => (bool) $opsi->is_benar,
                        'poin' => (int) $opsi->poin_opsi,
                        'penjelasan' => $opsi->penjelasan_opsi,
                        'dipilih' => $jawaban->opsi_terpilih_id === $opsi->id,
                    ])->values()->all() ?? [],
                    'skor' => (float) $jawaban->skor_diperoleh,
                    'waktu_anda' => (int) $jawaban->durasi_detik,
                    'waktu_topper' => (int) ($stat?->rata_waktu_topper_detik ?? 30),
                    'evaluasi' => $jawaban->status_evaluasi ?? ($statusKosong ? 'Dilewati' : 'Salah'),
                    'is_benar' => (bool) $jawaban->is_benar,
                    'is_kosong' => $statusKosong,
                    'ganti_benar_ke_salah' => (bool) $jawaban->ganti_benar_ke_salah,
                    'sudah_dilaporkan' => in_array($soal?->id, $laporanUserSoalIds, true),
                    'video_mr_bayu' => $this->cariVideoUntukTopik($petaVideo, $kodeSubtes, $namaTopik),
                ];
            })
            ->values()
            ->all();

        $totalSoal = count($barisSoal);
        $jumlahBenar = collect($barisSoal)->where('is_benar', true)->count();
        $jumlahKosong = collect($barisSoal)->where('is_kosong', true)->count();
        $jumlahSalah = max(0, $totalSoal - $jumlahBenar - $jumlahKosong);
        $totalPaket = max($totalSoal, (int) ($sesi->paketTryout?->jumlah_soal ?? 0));

        $daftarSubtes = collect($barisSoal)
            ->pluck('subtes')
            ->unique()
            ->sortBy(fn (string $k): int => $urutanUtama[$k] ?? 99)
            ->values()
            ->all();

        $subtesAwal = strtoupper(trim((string) $request->query('subtes', 'SEMUA')));
        if ($subtesAwal !== 'SEMUA' && ! in_array($subtesAwal, $daftarSubtes, true)) {
            $subtesAwal = 'SEMUA';
        }

        $namaPartner = (string) config('jebolin.mr_bayu_edutech.nama', 'Mr. Bayu Edutech');

        return view('peserta.materi-pembahasan', [
            'sesi' => $sesi,
            'jalur' => $sesi->paketTryout->jalurUjian,
            'barisSoal' => $barisSoal,
            'daftarSubtes' => $daftarSubtes,
            'subtesAwal' => $subtesAwal,
            'namaPartner' => $namaPartner,
            'ringkasan' => [
                'terjawab' => max(0, $totalSoal - $jumlahKosong),
                'total_paket' => $totalPaket,
                'benar' => $jumlahBenar,
                'salah' => $jumlahSalah,
                'kosong' => $jumlahKosong,
                'skor' => rtrim(rtrim(number_format((float) $sesi->total_skor, 1, '.', ''), '0'), '.'),
                'maks' => rtrim(rtrim(number_format((float) $sesi->skor_maksimal, 1, '.', ''), '0'), '.'),
            ],
        ]);
    }

    public function mulaiLatihanTopik(Request $request, TopikMateri $topik): RedirectResponse
    {
        $user = $request->user();
        $topik->loadMissing('subtesUjian.jalurUjian');

        $soalIds = Soal::query()
            ->where('topik_materi_id', $topik->id)
            ->limit(10)
            ->pluck('id')
            ->all();

        if ($soalIds === []) {
            return back()->with('galat', "Bank soal khusus untuk sub-materi {$topik->nama} sedang disiapkan.");
        }

        $jalurId = (int) ($topik->subtesUjian?->jalur_ujian_id ?? $user->jalur_fokus_id ?? JalurUjian::value('id'));

        $paket = PaketTryout::create([
            'jalur_ujian_id' => $jalurId,
            'slug' => 'latihan-topik-'.Str::lower(Str::random(10)),
            'judul' => 'Latihan Sub-Materi: '.$topik->nama,
            'tipe' => 'auto_drill',
            'kategori_produk' => 'tryout',
            'ringkasan' => count($soalIds).' soal latihan fokus sub-materi '.$topik->nama,
            'komposisi_json' => [$topik->subtesUjian?->kode ?? 'MATERI' => count($soalIds).' soal'],
            'jumlah_soal' => count($soalIds),
            'durasi_menit' => max(8, count($soalIds) * 2),
            'is_gratis' => true,
            'harga_rupiah' => 0,
            'batas_gratis_per_user' => 1,
            'status' => 'aktif',
        ]);

        $sync = [];
        foreach ($soalIds as $idx => $sId) {
            $sync[$sId] = ['nomor_urut' => $idx + 1];
        }
        $paket->daftarSoal()->sync($sync);

        $sesi = $this->ujianCatService->mulaiSesi($user, $paket);

        return redirect()->route('ujian.tampil', $sesi);
    }

    /**
     * @param  list<array<string, mixed>>  $petaVideo
     * @return array<string, mixed>|null
     */
    private function cariVideoUntukTopik(array $petaVideo, string $subtesKode, string $namaTopik): ?array
    {
        $topikLower = strtolower($namaTopik);
        foreach ($petaVideo as $video) {
            foreach ($video['kata_kunci'] ?? [] as $k) {
                if (str_contains($topikLower, strtolower((string) $k))) {
                    return $video;
                }
            }
        }
        foreach ($petaVideo as $video) {
            if (strtoupper((string) ($video['subtes'] ?? '')) === strtoupper($subtesKode)) {
                return $video;
            }
        }

        return null;
    }
}
