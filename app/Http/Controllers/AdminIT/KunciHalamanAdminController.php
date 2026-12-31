<?php

namespace App\Http\Controllers\AdminIT;

use App\Http\Controllers\Controller;
use App\Services\Keamanan\KunciHalamanService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KunciHalamanAdminController extends Controller
{
    public function __construct(
        private readonly KunciHalamanService $kunciHalamanService,
    ) {}

    public function index(): View
    {
        $semua = collect($this->kunciHalamanService->daftarSemua());

        return view('admin-it.kunci-halaman', [
            'secondNavbar' => $semua->where('grup', 'second_navbar')->values(),
            'firstNavbar' => $semua->where('grup', 'first_navbar')->values(),
            'ringkasan' => [
                'total' => $semua->count(),
                'terkunci' => $semua->where('terkunci', true)->count(),
                'terbuka' => $semua->where('terkunci', false)->count(),
                'jalur_terkunci' => $semua->where('grup', 'second_navbar')->where('terkunci', true)->count(),
            ],
        ]);
    }

    public function toggle(Request $request, string $kunci): RedirectResponse
    {
        $data = $request->validate([
            'terkunci' => ['required', 'boolean'],
            'pesan_kunci' => ['nullable', 'string', 'max:255'],
        ]);

        $item = $this->kunciHalamanService->ubahStatus(
            kunci: $kunci,
            terkunci: (bool) $data['terkunci'],
            pesan: $data['pesan_kunci'] ?? null,
            actor: $request->user(),
            ip: (string) $request->ip(),
        );

        $statusTeks = $item->terkunci ? 'dikunci' : 'dibuka';

        return back()->with('sukses', "Akses halaman {$item->nama_halaman} berhasil {$statusTeks}.");
    }

    public function ubahGrup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'grup' => ['required', 'in:first_navbar,second_navbar'],
            'terkunci' => ['required', 'boolean'],
        ]);

        $this->kunciHalamanService->ubahStatusGrup(
            grup: $data['grup'],
            terkunci: (bool) $data['terkunci'],
            actor: $request->user(),
            ip: (string) $request->ip(),
        );

        $labelGrup = $data['grup'] === 'second_navbar' ? 'Second Navbar (Ekosistem Jalur)' : 'First Navbar (Halaman Publik)';
        $statusTeks = $data['terkunci'] ? 'dikunci' : 'dibuka';

        return back()->with('sukses', "Seluruh halaman {$labelGrup} berhasil {$statusTeks}.");
    }
}
