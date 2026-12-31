<?php

namespace App\Http\Controllers\Peserta;

use App\Enums\StatusSesiUjian;
use App\Http\Controllers\Api\FormasiApiController;
use App\Http\Controllers\Controller;
use App\Models\AksesPaketUser;
use App\Models\BukuKesalahan;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Models\JawabanPeserta;
use App\Models\PaketTryout;
use App\Models\PengumumanDashboard;
use App\Models\SesiUjian;
use App\Models\TransaksiPembayaran;
use App\Models\UlasanAlumni;
use App\Models\User;
use App\Services\Formasi\AmbangAmanFormasiService;
use App\Services\Formasi\DetailPersainganFormasiService;
use App\Services\Peringkat\PapanPeringkatService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class DashboardPesertaController extends Controller
{
    public function __construct(
        private readonly PapanPeringkatService $papanPeringkatService,
        private readonly DetailPersainganFormasiService $detailPersainganService,
        private readonly AmbangAmanFormasiService $ambangAmanService,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $data = $this->muatDataPaketUntukUser($user);

        // Hitung salam hangat berbasis waktu WIB & nama panggilan
        $jamWib = (int) now('Asia/Jakarta')->format('G');
        $salamWaktu = match (true) {
            $jamWib >= 4 && $jamWib < 11 => 'Selamat Pagi',
            $jamWib >= 11 && $jamWib < 15 => 'Selamat Siang',
            $jamWib >= 15 && $jamWib < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
        $namaPanggilan = trim(explode(' ', trim((string) $user->name))[0] ?? $user->name);

        // Perkaya rapor peserta untuk kartu swap di atas 3 paket gratis
        $urutanKronologis = $data['semuaSesiSelesai']->sortBy('selesai_pada')->values();
        $rankSebelumnya = null;
        $mapDelta = [];
        foreach ($urutanKronologis as $sKrono) {
            $pKrono = $this->papanPeringkatService->ambilPeringkatSesi($sKrono);
            $rankNow = $pKrono['peringkat_indonesia'];
            $delta = null;
            if ($rankSebelumnya !== null && $rankNow !== null) {
                $delta = $rankSebelumnya - $rankNow; // positif = peringkat naik
            }
            $mapDelta[$sKrono->id] = $delta;
            if ($rankNow !== null) {
                $rankSebelumnya = $rankNow;
            }
        }

        $tryoutSelesai = $data['semuaSesiSelesai']->take(4)->map(function (SesiUjian $sesi) use ($mapDelta): array {
            $jawabanSalah = JawabanPeserta::query()
                ->with('soal.topikMateri:id,nama')
                ->where('sesi_ujian_id', $sesi->id)
                ->where('is_benar', false)
                ->get();

            $topikLemah = $jawabanSalah
                ->map(fn (JawabanPeserta $j): string => (string) ($j->soal?->topikMateri?->nama ?? ''))
                ->filter()
                ->countBy()
                ->sortDesc()
                ->keys()
                ->take(3)
                ->values()
                ->all();

            $rincianSubtes = is_array($sesi->rincian_subtes_json) ? $sesi->rincian_subtes_json : [];

            return [
                'sesi' => $sesi,
                'peringkat' => $this->papanPeringkatService->ambilPeringkatSesi($sesi),
                'rincian_subtes' => $rincianSubtes,
                'delta_rank_nasional' => $mapDelta[$sesi->id] ?? null,
                'jumlah_salah' => $jawabanSalah->count(),
                'topik_lemah' => $topikLemah,
            ];
        });

        $leaderboardFormasi = $data['formasiPilihan']
            ? $this->papanPeringkatService->ambilPeringkatFormasi($data['formasiPilihan'], $user, 5)
            : null;

        $passingGradeAktif = $this->sesuaikanPassingGrade(
            config('jebolin.passing_grade.'.$data['jalurAktif']->slug, config('jebolin.passing_grade.cpns')),
            $data['jalurAktif']->slug,
            $data['formasiPilihan']
        );

        $skorTerbaikUser = (float) ($data['semuaSesiSelesai']->max('total_skor') ?? 0);
        $simulasiFormasi = $data['semuaSesiSelesai']->isNotEmpty()
            ? $this->papanPeringkatService->simulasiPindahFormasi($user, $skorTerbaikUser, 5)
            : [];

        $pengumumanAktif = PengumumanDashboard::query()
            ->where('is_aktif', true)
            ->whereIn('jalur_slug', ['semua', $data['jalurAktif']->slug])
            ->orderBy('urutan')
            ->latest('id')
            ->limit(3)
            ->get();

        $detailFormasiAktif = $data['formasiPilihan']
            ? $this->detailPersainganService->ambilUntukFormasi($data['formasiPilihan'], $user)
            : null;

        $ambangAmanAktif = $detailFormasiAktif['ambang_aman_2024']
            ?? ($data['formasiPilihan'] ? $this->ambangAmanService->hitung($data['formasiPilihan'], $user) : null);

        $syaratUjianGratis = [
            'lengkap' => $user->sudahLengkapiProfilUjianGratis(),
            'persen' => $user->persentaseKelengkapanProfil(),
            'kurang' => $user->daftarSyaratProfilBelumLengkap(),
            'referral_valid' => $user->jumlahReferralValid(),
        ];

        return view('peserta.dashboard', [
            'user' => $user,
            'salamWaktu' => $salamWaktu,
            'namaPanggilan' => $namaPanggilan,
            'syaratUjianGratis' => $syaratUjianGratis,
            'daftarJalur' => $data['daftarJalur'],
            'sudahPilihKarier' => $data['sudahPilihKarier'],
            'jalurAktif' => $data['jalurAktif'],
            'formasiPilihan' => $data['formasiPilihan'],
            'detailFormasiAktif' => $detailFormasiAktif,
            'ambangAmanAktif' => $ambangAmanAktif,
            'pengumumanAktif' => $pengumumanAktif,
            'paketGratis' => $data['paketGratis'],
            'paketBerbayar' => $data['paketBerbayar'],
            'paketBankSoal' => $data['paketBankSoal'],
            'paketTryoutAkbar' => $data['paketTryoutAkbar'],
            'aksesPaketIds' => $data['aksesPaketIds'],
            'sesiTerbaruPerPaket' => $data['sesiTerbaruPerPaket'],
            'tryoutSelesai' => $tryoutSelesai,
            'sesiBerjalan' => $data['sesiBerjalan'],
            'leaderboardFormasi' => $leaderboardFormasi,
            'simulasiFormasi' => $simulasiFormasi,
            'jumlahBukuKesalahan' => $data['jumlahBukuKesalahan'],
            'sudahBeriUlasan' => $data['sudahBeriUlasan'],
            'passingGradeAktif' => $passingGradeAktif,
            'riset2024' => config('jebolin.riset_bkn_2024', []),
            'statusKesiapanJalur' => config('jebolin.status_kesiapan_jalur', []),
        ]);
    }

    public function formasi(Request $request): View
    {
        $user = $request->user();
        $user->load(['jalurFokus', 'formasiPilihan.jalurUjian']);

        $daftarJalur = JalurUjian::query()
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->get();

        $jalurAktif = $user->jalurFokus
            ?? $daftarJalur->firstWhere('slug', 'cpns')
            ?? $daftarJalur->firstOrFail();

        $skorTerbaik = (float) (SesiUjian::query()
            ->where('user_id', $user->id)
            ->where('status', StatusSesiUjian::Selesai)
            ->max('total_skor') ?? 0);

        $geoPath = public_path('data/indonesia-38-provinsi.json');
        $geoIndonesia = is_file($geoPath)
            ? (json_decode((string) file_get_contents($geoPath), true) ?: ['viewBox' => '0 0 1200 460', 'provinsi' => []])
            : ['viewBox' => '0 0 1200 460', 'provinsi' => []];

        $detailFormasiAktif = $user->formasiPilihan
            ? $this->detailPersainganService->ambilUntukFormasi($user->formasiPilihan, $user)
            : null;
        $ambangAmanAktif = $detailFormasiAktif['ambang_aman_2024'] ?? null;
        $passingGradeAktif = config('jebolin.passing_grade.'.$jalurAktif->slug, config('jebolin.passing_grade.cpns'));
        $sebaranAwal = app(FormasiApiController::class)->ambilSebaranRingkas(
            $jalurAktif->slug,
            $user->formasi_pilihan_id ? (int) $user->formasi_pilihan_id : null,
        );

        $jamWib = (int) now('Asia/Jakarta')->format('G');
        $salamWaktu = match (true) {
            $jamWib >= 4 && $jamWib < 11 => 'Selamat Pagi',
            $jamWib >= 11 && $jamWib < 15 => 'Selamat Siang',
            $jamWib >= 15 && $jamWib < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
        $namaPanggilan = trim(explode(' ', trim((string) $user->name))[0] ?? $user->name);

        return view('peserta.formasi', [
            'user' => $user,
            'daftarJalur' => $daftarJalur,
            'jalurAktif' => $jalurAktif,
            'formasiPilihan' => $user->formasiPilihan,
            'detailFormasiAktif' => $detailFormasiAktif,
            'ambangAmanAktif' => $ambangAmanAktif,
            'passingGradeAktif' => $passingGradeAktif,
            'sebaranAwal' => $sebaranAwal,
            'salamWaktu' => $salamWaktu,
            'namaPanggilan' => $namaPanggilan,
            'skorTerbaik' => $skorTerbaik > 0 ? round($skorTerbaik, 1) : 390,
            'skorTerbaikAsli' => round($skorTerbaik, 1),
            'skorAsliTersedia' => $skorTerbaik > 0,
            'geoIndonesia' => $geoIndonesia,
        ]);
    }

    public function paket(Request $request): View
    {
        $user = $request->user();
        $data = $this->muatDataPaketUntukUser($user);

        return view('peserta.paket', [
            'user' => $user,
            'jalurAktif' => $data['jalurAktif'],
            'formasiPilihan' => $data['formasiPilihan'],
            'paketGratis' => $data['paketGratis'],
            'paketBerbayar' => $data['paketBerbayar'],
            'paketBankSoal' => $data['paketBankSoal'],
            'paketTryoutAkbar' => $data['paketTryoutAkbar'],
            'aksesPaketIds' => $data['aksesPaketIds'],
            'sesiTerbaruPerPaket' => $data['sesiTerbaruPerPaket'],
            'sesiBerjalan' => $data['sesiBerjalan'],
            'passingGradeAktif' => config('jebolin.passing_grade.'.$data['jalurAktif']->slug, config('jebolin.passing_grade.cpns')),
            'riwayatTransaksi' => TransaksiPembayaran::query()
                ->with('paketTryout:id,judul')
                ->where('user_id', $user->id)
                ->latest('id')
                ->limit(15)
                ->get(),
            'syaratUjianGratis' => [
                'lengkap' => $user->sudahLengkapiProfilUjianGratis(),
                'persen' => $user->persentaseKelengkapanProfil(),
                'kurang' => $user->daftarSyaratProfilBelumLengkap(),
            ],
        ]);
    }

    public function riwayat(Request $request): View
    {
        $user = $request->user();
        $user->load(['jalurFokus', 'formasiPilihan.jalurUjian']);

        $jalurAktif = $user->jalurFokus
            ?? JalurUjian::where('slug', 'cpns')->first();

        $semuaSesiAll = SesiUjian::query()
            ->with(['paketTryout:id,judul,jalur_ujian_id,is_gratis,tipe', 'formasiSeleksi:id,nama_instansi,nama_jabatan,kuota'])
            ->withCount([
                'jawabanPeserta as total_jawaban_count',
                'jawabanPeserta as jawaban_benar_count' => fn ($q) => $q->where('is_benar', true),
                'jawabanPeserta as jawaban_kosong_count' => fn ($q) => $q->whereNull('opsi_terpilih_id'),
            ])
            ->where('user_id', $user->id)
            ->where('status', StatusSesiUjian::Selesai)
            ->latest('selesai_pada')
            ->latest('id')
            ->get();

        // Pisahkan Auto-Drill agar tidak mencemari grafik tren & KPI Tryout reguler
        $semuaSesiSelesai = $semuaSesiAll->filter(fn (SesiUjian $s): bool => ($s->paketTryout?->tipe ?? '') !== 'auto_drill')->values();
        $sesiAutoDrill = $semuaSesiAll->filter(fn (SesiUjian $s): bool => ($s->paketTryout?->tipe ?? '') === 'auto_drill')->values();

        $tryoutSelesai = $semuaSesiSelesai->map(fn (SesiUjian $sesi): array => [
            'sesi' => $sesi,
            'peringkat' => $this->papanPeringkatService->ambilPeringkatSesi($sesi),
        ]);

        $skorTerbaik = $semuaSesiSelesai->sortByDesc('total_skor')->first();
        $jumlahIntegritasBersih = $semuaSesiSelesai->where('integritas_bersih', true)->count();

        $jumlahBukuKesalahan = BukuKesalahan::query()
            ->where('user_id', $user->id)
            ->where('sudah_dikuasai', false)
            ->count();

        $sudahBeriUlasan = UlasanAlumni::query()
            ->where('user_id', $user->id)
            ->exists();

        $trenSkor = $semuaSesiSelesai
            ->sortBy('selesai_pada')
            ->values()
            ->map(function (SesiUjian $sesi, int $idx): array {
                $persen = $sesi->skor_maksimal > 0
                    ? min(100, (int) round(($sesi->total_skor / $sesi->skor_maksimal) * 100))
                    : 0;

                return [
                    'label' => 'TO '.($idx + 1),
                    'judul' => (string) ($sesi->paketTryout?->judul ?? 'Tryout'),
                    'skor' => (float) $sesi->total_skor,
                    'maks' => (float) $sesi->skor_maksimal,
                    'persen' => $persen,
                ];
            })
            ->all();

        $sesiTerbaru = $semuaSesiSelesai->first();
        $rincianSubtesTerbaru = is_array($sesiTerbaru?->rincian_subtes_json)
            ? $sesiTerbaru->rincian_subtes_json
            : [];

        $topInstansiKuota = Cache::remember('jebolin:top_instansi_kuota:v2', now()->addHours(12), fn (): array => FormasiSeleksi::query()
            ->selectRaw('nama_instansi, COUNT(*) as jumlah_formasi, SUM(kuota) as total_kuota')
            ->where('is_aktif', true)
            ->where('sumber_data', 'sscasn_2026')
            ->groupBy('nama_instansi')
            ->orderByDesc('total_kuota')
            ->limit(6)
            ->get()
            ->map(fn (FormasiSeleksi $r): array => [
                'nama_instansi' => (string) $r->nama_instansi,
                'jumlah_formasi' => (int) $r->jumlah_formasi,
                'total_kuota' => (int) $r->total_kuota,
            ])
            ->all());

        $maksKuotaTop = max(1, (int) collect($topInstansiKuota)->max('total_kuota'));

        $jamWib = (int) now('Asia/Jakarta')->format('G');
        $salamWaktu = match (true) {
            $jamWib >= 4 && $jamWib < 11 => 'Selamat Pagi',
            $jamWib >= 11 && $jamWib < 15 => 'Selamat Siang',
            $jamWib >= 15 && $jamWib < 18 => 'Selamat Sore',
            default => 'Selamat Malam',
        };
        $namaPanggilan = trim(explode(' ', trim((string) $user->name))[0] ?? $user->name);

        $ambangAmanAktif = $user->formasiPilihan
            ? app(AmbangAmanFormasiService::class)->hitung($user->formasiPilihan, $user)
            : null;

        return view('peserta.riwayat', [
            'user' => $user,
            'salamWaktu' => $salamWaktu,
            'namaPanggilan' => $namaPanggilan,
            'jalurAktif' => $jalurAktif,
            'formasiPilihan' => $user->formasiPilihan,
            'ambangAmanAktif' => $ambangAmanAktif,
            'tryoutSelesai' => $tryoutSelesai,
            'sesiAutoDrill' => $sesiAutoDrill,
            'trenSkor' => $trenSkor,
            'rincianSubtesTerbaru' => $rincianSubtesTerbaru,
            'topInstansiKuota' => $topInstansiKuota,
            'maksKuotaTop' => $maksKuotaTop,
            'statistik' => [
                'total_selesai' => $semuaSesiSelesai->count(),
                'skor_terbaik' => $skorTerbaik ? rtrim(rtrim(number_format($skorTerbaik->total_skor, 1, '.', ''), '0'), '.') : '-',
                'skor_maks' => $skorTerbaik ? rtrim(rtrim(number_format($skorTerbaik->skor_maksimal, 1, '.', ''), '0'), '.') : '',
                'integritas_bersih' => $jumlahIntegritasBersih,
                'buku_kesalahan' => $jumlahBukuKesalahan,
            ],
            'sudahBeriUlasan' => $sudahBeriUlasan,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function muatDataPaketUntukUser(User $user): array
    {
        $user->load(['jalurFokus', 'formasiPilihan.jalurUjian']);

        $daftarJalur = JalurUjian::query()
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->get();

        $sudahPilihKarier = $user->jalur_fokus_id !== null;
        $jalurAktif = $user->jalurFokus
            ?? $daftarJalur->firstWhere('slug', 'cpns')
            ?? $daftarJalur->firstOrFail();

        $formasiPilihan = $user->formasiPilihan;

        $daftarPaket = PaketTryout::query()
            ->where('jalur_ujian_id', $jalurAktif->id)
            ->where('status', 'aktif')
            ->orderByDesc('is_gratis')
            ->orderBy('id')
            ->get();

        $levelMeta = [
            0 => ['level' => 'Level 1', 'tier' => 'Dasar', 'deskripsi' => 'Pemetaan awal & adaptasi timer CAT.', 'warna' => 'emerald'],
            1 => ['level' => 'Level 2', 'tier' => 'Menengah', 'deskripsi' => 'Komposisi soal mendekati standar seleksi.', 'warna' => 'sky'],
            2 => ['level' => 'Level 3', 'tier' => 'HOTS', 'deskripsi' => 'Penalaran tingkat tinggi untuk skor aman.', 'warna' => 'purple'],
        ];

        $paketGratis = $daftarPaket->where('is_gratis', true)->take(3)->values()
            ->map(fn (PaketTryout $paket, int $idx): array => [
                'paket' => $paket,
                'meta' => $levelMeta[$idx] ?? $levelMeta[0],
            ]);

        $paketBerbayar = $daftarPaket
            ->where('is_gratis', false)
            ->where('kategori_produk', 'tryout')
            ->where('is_tryout_akbar', false)
            ->take(3)
            ->values();

        $paketBankSoal = $daftarPaket
            ->where('kategori_produk', 'bank_soal')
            ->values();

        $paketTryoutAkbar = $daftarPaket
            ->where('is_tryout_akbar', true)
            ->values();

        $aksesPaketIds = AksesPaketUser::query()
            ->where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('aktif_sampai')->orWhere('aktif_sampai', '>', now()))
            ->pluck('paket_tryout_id')
            ->all();

        $semuaSesiAll = SesiUjian::query()
            ->with(['paketTryout:id,judul,jalur_ujian_id,is_gratis,tipe', 'formasiSeleksi:id,nama_instansi,nama_jabatan,kuota'])
            ->where('user_id', $user->id)
            ->where('status', StatusSesiUjian::Selesai)
            ->latest('selesai_pada')
            ->latest('id')
            ->get();

        // Pisahkan Auto-Drill agar tidak mencemari grafik tren & KPI Tryout reguler
        $semuaSesiSelesai = $semuaSesiAll->filter(fn (SesiUjian $s): bool => ($s->paketTryout?->tipe ?? '') !== 'auto_drill')->values();
        $sesiAutoDrill = $semuaSesiAll->filter(fn (SesiUjian $s): bool => ($s->paketTryout?->tipe ?? '') === 'auto_drill')->values();

        $sesiTerbaruPerPaket = [];
        foreach ($semuaSesiSelesai as $sesi) {
            if (! isset($sesiTerbaruPerPaket[$sesi->paket_tryout_id])) {
                $sesiTerbaruPerPaket[$sesi->paket_tryout_id] = [
                    'sesi' => $sesi,
                    'peringkat' => $this->papanPeringkatService->ambilPeringkatSesi($sesi),
                ];
            }
        }

        $sesiBerjalan = SesiUjian::query()
            ->with('paketTryout:id,judul')
            ->where('user_id', $user->id)
            ->where('status', StatusSesiUjian::Berjalan)
            ->latest('id')
            ->first();

        $jumlahBukuKesalahan = BukuKesalahan::query()
            ->where('user_id', $user->id)
            ->where('sudah_dikuasai', false)
            ->count();

        $sudahBeriUlasan = UlasanAlumni::query()
            ->where('user_id', $user->id)
            ->exists();

        return [
            'daftarJalur' => $daftarJalur,
            'sudahPilihKarier' => $sudahPilihKarier,
            'jalurAktif' => $jalurAktif,
            'formasiPilihan' => $formasiPilihan,
            'paketGratis' => $paketGratis,
            'paketBerbayar' => $paketBerbayar,
            'paketBankSoal' => $paketBankSoal,
            'paketTryoutAkbar' => $paketTryoutAkbar,
            'aksesPaketIds' => $aksesPaketIds,
            'semuaSesiSelesai' => $semuaSesiSelesai,
            'sesiTerbaruPerPaket' => $sesiTerbaruPerPaket,
            'sesiBerjalan' => $sesiBerjalan,
            'jumlahBukuKesalahan' => $jumlahBukuKesalahan,
            'sudahBeriUlasan' => $sudahBeriUlasan,
        ];
    }

    public function simpanKarier(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jalur_slug' => ['required', 'string', 'in:cpns,bumn,pppk,kedinasan,utbk'],
        ], [
            'jalur_slug.required' => 'Pilih satu jalur karier terlebih dahulu.',
        ]);

        $jalur = JalurUjian::where('slug', $data['jalur_slug'])->firstOrFail();
        $user = $request->user();

        $updates = ['jalur_fokus_id' => $jalur->id];
        if ($user->formasiPilihan && $user->formasiPilihan->jalur_ujian_id !== $jalur->id) {
            $formasiLamaId = $user->formasi_pilihan_id;
            $updates['formasi_pilihan_id'] = null;
            $this->papanPeringkatService->invalidateCacheFormasi($formasiLamaId);
        }

        $user->update($updates);

        return redirect()
            ->route('dashboard')
            ->with('sukses', "Karier fokus diatur ke {$jalur->nama_sub_brand}. 3 paket gratis siap dikerjakan.");
    }

    public function simpanFormasi(Request $request): RedirectResponse
    {
        if (! $request->filled('formasi_pilihan_id') && $request->filled('formasi_id')) {
            $request->merge([
                'formasi_pilihan_id' => $request->input('formasi_id'),
            ]);
        }

        $data = $request->validate([
            'jalur_slug' => ['nullable', 'string', 'in:cpns,bumn,pppk,kedinasan,utbk'],
            'formasi_pilihan_id' => ['required', 'integer', 'exists:formasi_seleksi,id'],
            'kembali_ke' => ['nullable', 'string', 'in:dashboard,formasi'],
        ], [
            'formasi_pilihan_id.required' => 'Pilih satu formasi terlebih dahulu.',
        ]);

        $formasi = FormasiSeleksi::with('jalurUjian')->findOrFail($data['formasi_pilihan_id']);
        $slugFallback = $data['jalur_slug'] ?? $formasi->jalurUjian?->slug ?? 'cpns';
        $jalur = JalurUjian::where('slug', $slugFallback)->firstOrFail();

        $formasiLamaId = $request->user()->formasi_pilihan_id;

        $request->user()->update([
            'jalur_fokus_id' => $formasi->jalur_ujian_id ?: $jalur->id,
            'formasi_pilihan_id' => $formasi->id,
        ]);

        $this->papanPeringkatService->invalidateCacheFormasi($formasiLamaId);
        $this->papanPeringkatService->invalidateCacheFormasi($formasi->id);

        $tujuan = ($data['kembali_ke'] ?? 'dashboard') === 'formasi'
            ? 'peserta.formasi.index'
            : 'dashboard';

        return redirect()
            ->route($tujuan)
            ->with('sukses', "Formasi target diperbarui ke {$formasi->nama_instansi} — {$formasi->nama_jabatan}.");
    }

    public function simpanUlasan(Request $request): RedirectResponse
    {
        $user = $request->user();

        $pernahSelesai = SesiUjian::query()
            ->where('user_id', $user->id)
            ->where('status', StatusSesiUjian::Selesai)
            ->exists();

        if (! $pernahSelesai) {
            return back()->with('galat', 'Selesaikan minimal 1 paket tryout sebelum memberikan ulasan.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['required', 'string', 'min:12', 'max:500'],
        ], [
            'rating.required' => 'Pilih rating bintang 1 sampai 5.',
            'komentar.min' => 'Ulasan minimal 12 karakter agar bermanfaat bagi peserta lain.',
        ]);

        $jalurId = $user->jalur_fokus_id
            ?? JalurUjian::where('slug', 'cpns')->value('id');

        $instansi = $user->formasiPilihan?->nama_instansi ?? 'Peserta Tryout Jebolin';

        UlasanAlumni::updateOrCreate(
            ['user_id' => $user->id],
            [
                'jalur_ujian_id' => $jalurId,
                'nama_tampil' => $user->name,
                'instansi_tujuan' => $instansi,
                'tahun_lulus' => (int) now()->year,
                'rating' => (int) $data['rating'],
                'komentar' => $data['komentar'],
                'is_terverifikasi' => true,
                'is_tampil' => true,
            ]
        );

        return back()->with('sukses', 'Terima kasih! Ulasan Anda sudah tampil di halaman Alumni.');
    }

    /**
     * @param  array<string, mixed>  $pg
     * @return array<string, mixed>
     */
    private function sesuaikanPassingGrade(array $pg, string $jalurSlug, ?FormasiSeleksi $formasi): array
    {
        if ($jalurSlug !== 'cpns' || ! $formasi || ! $formasi->jenis_formasi) {
            return $pg;
        }

        $jenis = strtoupper($formasi->jenis_formasi);
        $pg['label_jenis_formasi'] = $formasi->jenis_formasi;

        if (str_contains($jenis, 'CUMLAUDE') || str_contains($jenis, 'TERBAIK') || str_contains($jenis, 'DIASPORA')) {
            $pg['skor_min_kumulatif'] = 311;
            $pg['catatan_formasi'] = 'Menyesuaikan jenis formasi '.$formasi->jenis_formasi.': Total ≥ 311 · TIU ≥ 85.';
            foreach ($pg['subtes'] as $i => $sub) {
                if (($sub['kode'] ?? '') === 'TIU') {
                    $pg['subtes'][$i]['pg'] = 85;
                }
            }
        } elseif (str_contains($jenis, 'DISABILITAS') || str_contains($jenis, 'PAPUA')) {
            $pg['skor_min_kumulatif'] = 286;
            $pg['catatan_formasi'] = 'Menyesuaikan jenis formasi '.$formasi->jenis_formasi.': Total ≥ 286 · TIU ≥ 60.';
            foreach ($pg['subtes'] as $i => $sub) {
                if (($sub['kode'] ?? '') === 'TIU') {
                    $pg['subtes'][$i]['pg'] = 60;
                }
            }
        }

        return $pg;
    }
}
