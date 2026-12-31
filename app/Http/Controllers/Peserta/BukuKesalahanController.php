<?php

namespace App\Http\Controllers\Peserta;

use App\Http\Controllers\Controller;
use App\Services\Analitik\BukuKesalahanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class BukuKesalahanController extends Controller
{
    public function __construct(
        private readonly BukuKesalahanService $bukuKesalahanService,
    ) {}

    public function index(Request $request): View
    {
        $ringkasan = $this->bukuKesalahanService->ringkasanUntukUser($request->user());

        return view('peserta.buku-kesalahan', [
            'ringkasan' => $ringkasan,
        ]);
    }

    public function mulaiRombak(Request $request): RedirectResponse
    {
        try {
            $sesi = $this->bukuKesalahanService->mulaiSesiAutoDrill($request->user());
        } catch (RuntimeException $e) {
            return back()->with('galat', $e->getMessage());
        }

        return redirect()->route('ujian.tampil', $sesi);
    }
}
