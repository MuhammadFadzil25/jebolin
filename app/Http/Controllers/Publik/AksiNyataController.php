<?php

namespace App\Http\Controllers\Publik;

use App\Http\Controllers\Controller;
use App\Models\AksiNyata;
use Illuminate\View\View;

class AksiNyataController extends Controller
{
    public function index(): View
    {
        $daftarAksi = AksiNyata::query()
            ->where('is_tampil', true)
            ->orderBy('urutan')
            ->get();

        return view('publik.aksi-nyata', [
            'daftarAksi' => $daftarAksi,
        ]);
    }
}
