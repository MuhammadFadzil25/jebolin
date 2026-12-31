<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\AksiNyata;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Models\MitraLulusan;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\UlasanAlumni;
use App\Services\Peringkat\PapanPeringkatService;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class BerandaHeroController extends Controller
{
    public function __construct(
        private readonly PapanPeringkatService $papanPeringkatService,
    ) {}

    public function index(string $slug = 'cpns'): View
    {
        $daftarJalur = JalurUjian::query()
            ->where('is_aktif', true)
            ->orderBy('urutan')
            ->get();

        $jalurAktif = $daftarJalur->firstWhere('slug', $slug) ?? $daftarJalur->firstOrFail();

        $jalurAktif->load([
            'paketTryout' => fn ($q) => $q->where('status', 'aktif')->orderByDesc('is_gratis')->orderBy('id'),
            'jadwalSeleksi' => fn ($q) => $q->where('is_aktif', true)->orderBy('mulai_pada')->limit(1),
            'perbandinganMateri' => fn ($q) => $q->orderBy('urutan'),
        ]);

        $jadwalBerikutnya = $jalurAktif->jadwalSeleksi->first();
        $skorTeratas = $this->papanPeringkatService->ambilSkorTeratas($jalurAktif, 5);

        $materiPerSubtes = $jalurAktif->perbandinganMateri->groupBy('subtes_kode');

        $ulasanCutout = UlasanAlumni::query()
            ->with('jalurUjian:id,slug,nama_sub_brand,warna_primer')
            ->where('is_tampil', true)
            ->whereNotNull('foto_cutout_path')
            ->orderBy('id')
            ->limit(6)
            ->get();

        $aksiNyata = AksiNyata::query()
            ->where('is_tampil', true)
            ->orderBy('urutan')
            ->limit(4)
            ->get();

        $totalFormasiJalur = (int) Cache::remember(
            "jebolin:jalur_total_formasi:v1:{$jalurAktif->id}",
            now()->addHours(12),
            fn (): int => FormasiSeleksi::query()->where('is_aktif', true)->where('jalur_ujian_id', $jalurAktif->id)->count()
        );

        $statistik = [
            'sesi_selesai' => SesiUjian::query()->where('status', 'selesai')->count(),
            'total_formasi' => $totalFormasiJalur,
            'bank_soal' => Soal::query()->where('is_aktif', true)->count(),
            'harga_paket' => 5000,
        ];

        $heroFoto = $jalurAktif->slug === 'bumn'
            ? '/images/hero-bumn.png'
            : '/images/hero-asn.png';

        $judulRingkas = match ($jalurAktif->slug) {
            'cpns' => 'Lulus SKD sesuai formasimu.',
            'bumn' => 'Tembus TKD & AKHLAK BUMN.',
            'pppk' => 'Siap CAT PPPK tanpa ragu.',
            'kedinasan' => 'Kejar skor aman kedinasan.',
            'utbk' => 'Tembus prodi PTN impianmu.',
            default => $jalurAktif->judul_hero,
        };

        $mitraJalur = MitraLulusan::query()
            ->where('jalur_ujian_id', $jalurAktif->id)
            ->where('is_tampil', true)
            ->orderBy('urutan')
            ->pluck('nama_instansi')
            ->all();

        $daftarInstansi = $mitraJalur !== []
            ? $mitraJalur
            : match ($jalurAktif->slug) {
                'bumn' => ['Bank Mandiri', 'PT Pertamina', 'Telkom Indonesia', 'PT PLN', 'Bank BRI', 'PT KAI', 'Bank BNI', 'PT Garuda Indonesia'],
                'pppk' => ['Kemendikdasmen', 'Kementerian Kesehatan', 'Arsip Nasional RI', 'Pemprov DKI Jakarta', 'Pemprov Jawa Barat', 'Pemkot Surabaya'],
                'kedinasan' => ['PKN STAN', 'Politeknik Statistika STIS', 'IPDN', 'STIN', 'Poltek SSN', 'Poltekip'],
                'utbk' => ['Universitas Indonesia', 'ITB', 'UGM', 'ITS', 'Universitas Airlangga', 'Unpad', 'Undip', 'IPB University'],
                default => ['Kementerian Keuangan', 'Mahkamah Agung RI', 'Kemenkumham', 'Kementerian Kesehatan', 'BPK RI', 'Pemprov DKI Jakarta', 'Kemenkomdigi', 'BPS RI'],
            };

        $suffixLogo = match ($jalurAktif->slug) {
            'cpns' => 'ASN',
            'bumn' => 'BUMN',
            'pppk' => 'PPPK',
            'kedinasan' => 'Kedinasan',
            'utbk' => 'PTN',
            default => 'ASN',
        };

        return view('publik.beranda', [
            'daftarJalur' => $daftarJalur,
            'jalurAktif' => $jalurAktif,
            'jadwalBerikutnya' => $jadwalBerikutnya,
            'skorTeratas' => $skorTeratas,
            'materiPerSubtes' => $materiPerSubtes,
            'ulasanCutout' => $ulasanCutout,
            'aksiNyata' => $aksiNyata,
            'statistik' => $statistik,
            'heroFoto' => $heroFoto,
            'judulRingkas' => $judulRingkas,
            'daftarInstansi' => $daftarInstansi,
            'suffixLogo' => $suffixLogo,
        ]);
    }
}
