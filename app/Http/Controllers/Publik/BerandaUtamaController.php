<?php

namespace App\Http\Controllers\Publik;

use App\Enums\RoleSlug;
use App\Enums\StatusSesiUjian;
use App\Http\Controllers\Controller;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Models\MitraLulusan;
use App\Models\PerbandinganMateri;
use App\Models\SesiUjian;
use App\Models\UlasanAlumni;
use App\Models\User;
use App\Services\Peringkat\PapanPeringkatService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class BerandaUtamaController extends Controller
{
    public function __construct(
        private readonly PapanPeringkatService $papanPeringkatService,
    ) {}

    public function beranda(): View
    {
        $daftarJalur = JalurUjian::query()
            ->withCount(['paketTryout' => fn ($q) => $q->where('status', 'aktif')])
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->get();

        $ulasanTerbaru = UlasanAlumni::query()
            ->with('jalurUjian:id,slug,label,nama_sub_brand,warna_primer')
            ->where('is_tampil', true)
            ->whereNotNull('foto_cutout_path')
            ->orderBy('id')
            ->limit(6)
            ->get();

        $ringkasanRating = [
            'rata' => round((float) (UlasanAlumni::query()->where('is_tampil', true)->avg('rating') ?? 0), 1),
            'total' => UlasanAlumni::query()->where('is_tampil', true)->count(),
        ];

        $sesiSelesaiCount = SesiUjian::query()->where('status', StatusSesiUjian::Selesai)->count();
        $sesiBersihCount = SesiUjian::query()
            ->where('status', StatusSesiUjian::Selesai)
            ->where('integritas_bersih', true)
            ->count();

        /** @var array{total_instansi: int, total_formasi: int, total_kuota: int, contoh_formasi_id: int|null} $formasiStat */
        $formasiStat = Cache::remember('jebolin:beranda_formasi_stat:v1', now()->addHours(12), function (): array {
            $contoh = FormasiSeleksi::query()
                ->where('is_aktif', true)
                ->where('sumber_data', 'sscasn_2026')
                ->orderByDesc('kuota')
                ->first(['id'])
                ?? FormasiSeleksi::query()->where('is_aktif', true)->orderByDesc('kuota')->first(['id']);

            return [
                'total_instansi' => FormasiSeleksi::query()->where('is_aktif', true)->distinct('nama_instansi')->count('nama_instansi'),
                'total_formasi' => FormasiSeleksi::query()->where('is_aktif', true)->count(),
                'total_kuota' => (int) FormasiSeleksi::query()->where('is_aktif', true)->sum('kuota'),
                'contoh_formasi_id' => $contoh?->id,
            ];
        });

        $statistik = [
            'sesi_selesai' => $sesiSelesaiCount,
            'sesi_bersih' => $sesiBersihCount,
            'persen_integritas' => $sesiSelesaiCount > 0 ? round(($sesiBersihCount / $sesiSelesaiCount) * 100, 1) : 100.0,
            'total_peserta' => User::query()->where('role_slug', RoleSlug::Peserta)->count(),
            'total_instansi' => $formasiStat['total_instansi'],
            'total_formasi' => $formasiStat['total_formasi'],
            'total_kuota' => $formasiStat['total_kuota'],
            'rating_rata' => $ringkasanRating['rata'],
            'total_ulasan' => $ringkasanRating['total'],
        ];

        $contohFormasi = $formasiStat['contoh_formasi_id']
            ? FormasiSeleksi::find($formasiStat['contoh_formasi_id'])
            : null;

        $contohLeaderboard = $contohFormasi
            ? $this->papanPeringkatService->ambilPeringkatFormasi($contohFormasi, null, 5)
            : ['baris' => [], 'total_pesaing' => 0, 'posisi_user' => null, 'status_zona' => '-', 'batas_skb' => 0];

        $perbandinganMateri = PerbandinganMateri::query()
            ->whereHas('jalurUjian', fn ($q) => $q->where('slug', 'cpns'))
            ->orderBy('urutan')
            ->get();

        $mitraDb = MitraLulusan::query()
            ->with('jalurUjian:id,slug,nama_sub_brand,warna_primer')
            ->where('is_tampil', true)
            ->orderBy('urutan')
            ->get();

        $isMitraReal = $mitraDb->isNotEmpty();
        if ($isMitraReal) {
            $daftarMitraSlider = $mitraDb->map(fn (MitraLulusan $m): array => [
                'nama' => $m->nama_instansi,
                'kategori' => $m->kategori,
                'logo' => $m->logo_path,
                'jumlah_lulusan' => $m->jumlah_lulusan,
            ])->all();
        } else {
            $daftarMitraSlider = collect(config('jebolin.instansi_logos', []))
                ->take(18)
                ->map(fn (string $logo, string $nama): array => [
                    'nama' => $nama,
                    'kategori' => match (true) {
                        str_contains($nama, 'Universitas') || str_contains($nama, 'Institut') => 'PTN',
                        str_contains($nama, 'STAN') || str_contains($nama, 'STIS') || str_contains($nama, 'IPDN') => 'Kedinasan',
                        str_contains($nama, 'Bank') || str_contains($nama, 'Pertamina') || str_contains($nama, 'Telkom') || str_contains($nama, 'PLN') => 'BUMN',
                        default => 'Instansi',
                    },
                    'logo' => $logo,
                    'jumlah_lulusan' => 0,
                ])
                ->values()
                ->all();
        }

        return view('publik.beranda-utama', [
            'daftarJalur' => $daftarJalur,
            'ulasanTerbaru' => $ulasanTerbaru,
            'daftarMitraSlider' => $daftarMitraSlider,
            'isMitraReal' => $isMitraReal,
            'statistik' => $statistik,
            'contohFormasi' => $contohFormasi,
            'contohLeaderboard' => $contohLeaderboard,
            'passingGradeCpns' => config('jebolin.passing_grade.cpns'),
            'kurikulumRingkas' => config('kurikulum_materi', []),
            'perbandinganMateri' => $perbandinganMateri,
            'legalitas' => config('jebolin.legalitas'),
        ]);
    }

    public function alumni(Request $request): View
    {
        $slug = $request->query('jalur');

        $daftarJalur = JalurUjian::query()
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->get();

        $query = UlasanAlumni::query()
            ->with('jalurUjian:id,slug,label,nama_sub_brand,warna_primer')
            ->where('is_tampil', true)
            ->latest();

        if ($slug && in_array($slug, ['cpns', 'bumn', 'pppk', 'kedinasan', 'utbk'], true)) {
            $query->whereHas('jalurUjian', fn ($q) => $q->where('slug', $slug));
        }

        $daftarUlasan = $query->get();

        $distribusi = [];
        $totalSemua = max(1, UlasanAlumni::query()->where('is_tampil', true)->count());
        for ($bintang = 5; $bintang >= 1; $bintang--) {
            $jumlah = UlasanAlumni::query()->where('is_tampil', true)->where('rating', $bintang)->count();
            $distribusi[$bintang] = [
                'jumlah' => $jumlah,
                'persen' => (int) round(($jumlah / $totalSemua) * 100),
            ];
        }

        $rataRating = round((float) (UlasanAlumni::query()->where('is_tampil', true)->avg('rating') ?? 0), 1);

        return view('publik.alumni', [
            'daftarJalur' => $daftarJalur,
            'jalurFilter' => $slug,
            'daftarUlasan' => $daftarUlasan,
            'distribusi' => $distribusi,
            'rataRating' => $rataRating,
            'totalUlasan' => UlasanAlumni::query()->where('is_tampil', true)->count(),
        ]);
    }

    public function produk(): View
    {
        $daftarJalur = JalurUjian::query()
            ->with([
                'paketTryout' => fn ($q) => $q->where('status', 'aktif')->orderByDesc('is_gratis')->orderBy('id'),
            ])
            ->withCount(['formasiSeleksi' => fn ($q) => $q->where('is_aktif', true)])
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->get();

        return view('publik.produk', [
            'daftarJalur' => $daftarJalur,
        ]);
    }

    public function legalPrivasi(): View
    {
        return view('publik.legal', [
            'tipe' => 'privasi',
            'judul' => 'Kebijakan Privasi',
            'legalitas' => config('jebolin.legalitas'),
        ]);
    }

    public function legalSyarat(): View
    {
        return view('publik.legal', [
            'tipe' => 'syarat',
            'judul' => 'Syarat & Ketentuan Layanan',
            'legalitas' => config('jebolin.legalitas'),
        ]);
    }

    public function verifikasiRapor(string $kode): View
    {
        $sesi = SesiUjian::query()
            ->with(['user:id,name', 'paketTryout:id,judul', 'formasiSeleksi:id,nama_instansi,nama_jabatan'])
            ->where('kode_verifikasi', strtoupper(trim($kode)))
            ->where('status', StatusSesiUjian::Selesai)
            ->first();

        $namaDisensor = $sesi && $sesi->user
            ? $this->papanPeringkatService->sensorNama($sesi->user->name)
            : null;

        return view('publik.verifikasi-rapor', [
            'kode' => strtoupper(trim($kode)),
            'sesi' => $sesi,
            'namaDisensor' => $namaDisensor,
        ]);
    }
}
