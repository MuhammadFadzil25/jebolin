<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\FormasiSeleksi;
use App\Services\Formasi\ReferensiDataCasnService;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class CekFormasiPublikController extends Controller
{
    public function index(ReferensiDataCasnService $referensiService): View
    {
        $stat = Cache::remember('jebolin:cek_formasi_publik_stat:v1', now()->addHours(12), fn (): array => [
            'total_formasi' => FormasiSeleksi::query()->where('is_aktif', true)->count(),
            'total_kuota' => (int) FormasiSeleksi::query()->where('is_aktif', true)->sum('kuota'),
            'total_instansi' => FormasiSeleksi::query()->where('is_aktif', true)->distinct('nama_instansi')->count('nama_instansi'),
        ]);

        return view('publik.cek-formasi', [
            'stat' => $stat,
            'riset2024' => config('jebolin.riset_bkn_2024', []),
            'provinsiList' => config('jebolin.provinsi_indonesia', []),
            'segmenRaksasa' => config('jebolin.segmen_raksasa_2026', []),
            'aturanTerbaru' => config('jebolin.aturan_casn_2026_2027', []),
            'ringkasanReferensi' => $referensiService->ringkasanJumlahData(),
        ]);
    }
}
