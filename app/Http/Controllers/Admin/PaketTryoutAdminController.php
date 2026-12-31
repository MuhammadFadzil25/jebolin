<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\JalurUjian;
use App\Models\LogAktivitas;
use App\Models\PaketTryout;
use App\Models\Soal;
use App\Models\SubtesUjian;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PaketTryoutAdminController extends Controller
{
    public function index(Request $request): View
    {
        $jalurId = $request->query('jalur_id');
        $kategori = $request->query('kategori');

        $daftarPaket = PaketTryout::query()
            ->with('jalurUjian:id,slug,label,nama_sub_brand')
            ->withCount('daftarSoal')
            ->where('status', '!=', 'auto_drill')
            ->when($jalurId, fn ($q) => $q->where('jalur_ujian_id', $jalurId))
            ->when($kategori, fn ($q) => $q->where('kategori_produk', $kategori))
            ->orderBy('jalur_ujian_id')
            ->orderByDesc('is_gratis')
            ->orderBy('id')
            ->get();

        $daftarJalur = JalurUjian::where('is_aktif', true)->orderBy('urutan')->get();

        $jumlahPerJalur = PaketTryout::query()
            ->selectRaw('jalur_ujian_id, COUNT(*) as jml')
            ->where('status', '!=', 'auto_drill')
            ->groupBy('jalur_ujian_id')
            ->pluck('jml', 'jalur_ujian_id')
            ->all();

        $totalSemuaPaket = array_sum($jumlahPerJalur);

        return view('admin.paket.index', [
            'daftarPaket' => $daftarPaket,
            'daftarJalur' => $daftarJalur,
            'jalurIdFilter' => $jalurId,
            'kategoriFilter' => $kategori,
            'jumlahPerJalur' => $jumlahPerJalur,
            'totalSemuaPaket' => $totalSemuaPaket,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasiPaket($request);
        $slugDasar = Str::slug($data['judul']);
        $slug = $slugDasar !== '' ? $slugDasar : 'paket-tryout';
        if (PaketTryout::where('slug', $slug)->exists()) {
            $slug .= '-'.strtolower(Str::random(4));
        }

        $isGratis = (bool) ($data['is_gratis'] ?? false);
        $isAkbar = $data['kategori_produk'] === 'tryout_akbar';

        $paket = PaketTryout::create([
            'jalur_ujian_id' => $data['jalur_ujian_id'],
            'slug' => $slug,
            'judul' => $data['judul'],
            'tipe' => $isGratis ? 'gratis' : 'reguler',
            'kategori_produk' => $data['kategori_produk'],
            'is_tryout_akbar' => $isAkbar,
            'event_mulai_pada' => $isAkbar ? ($data['event_mulai_pada'] ?? null) : null,
            'event_selesai_pada' => $isAkbar ? ($data['event_selesai_pada'] ?? null) : null,
            'ringkasan' => $data['ringkasan'] ?? '',
            'komposisi_json' => [],
            'durasi_menit' => $data['durasi_menit'],
            'jumlah_soal' => 0,
            'biaya_kredit' => 0,
            'is_gratis' => $isGratis,
            'batas_gratis_per_user' => $data['batas_gratis_per_user'],
            'harga_rupiah' => $isGratis ? 0 : $data['harga_rupiah'],
            'status' => $data['status'],
        ]);

        $this->catatLog($request, 'admin_buat_paket', $paket->id, [
            'judul' => $paket->judul,
            'harga' => $paket->harga_rupiah,
            'is_gratis' => $paket->is_gratis,
        ]);

        return redirect()
            ->route('admin.paket.soal', $paket)
            ->with('sukses', "Paket \"{$paket->judul}\" dibuat. Silakan pilih atau input soal.");
    }

    public function edit(PaketTryout $paket): View
    {
        $daftarJalur = JalurUjian::where('is_aktif', true)->orderBy('urutan')->get();

        return view('admin.paket.edit', [
            'paket' => $paket,
            'daftarJalur' => $daftarJalur,
        ]);
    }

    public function update(Request $request, PaketTryout $paket): RedirectResponse
    {
        $data = $this->validasiPaket($request);
        $isGratis = (bool) ($data['is_gratis'] ?? false);
        $isAkbar = $data['kategori_produk'] === 'tryout_akbar';

        $paket->update([
            'jalur_ujian_id' => $data['jalur_ujian_id'],
            'judul' => $data['judul'],
            'tipe' => $isGratis ? 'gratis' : 'reguler',
            'kategori_produk' => $data['kategori_produk'],
            'is_tryout_akbar' => $isAkbar,
            'event_mulai_pada' => $isAkbar ? ($data['event_mulai_pada'] ?? null) : null,
            'event_selesai_pada' => $isAkbar ? ($data['event_selesai_pada'] ?? null) : null,
            'ringkasan' => $data['ringkasan'] ?? '',
            'durasi_menit' => $data['durasi_menit'],
            'is_gratis' => $isGratis,
            'batas_gratis_per_user' => $data['batas_gratis_per_user'],
            'harga_rupiah' => $isGratis ? 0 : $data['harga_rupiah'],
            'status' => $data['status'],
        ]);

        $this->catatLog($request, 'admin_ubah_paket', $paket->id, [
            'judul' => $paket->judul,
            'harga' => $paket->harga_rupiah,
            'is_gratis' => $paket->is_gratis,
            'status_paket' => $paket->status,
        ]);

        return redirect()
            ->route('admin.paket.index')
            ->with('sukses', "Pengaturan paket \"{$paket->judul}\" berhasil diperbarui.");
    }

    public function destroy(Request $request, PaketTryout $paket): RedirectResponse
    {
        $judul = $paket->judul;
        $id = $paket->id;
        $paket->update(['status' => 'draft']);

        $this->catatLog($request, 'admin_nonaktifkan_paket', $id, ['judul' => $judul]);

        return back()->with('sukses', "Paket \"{$judul}\" disembunyikan (status Draft) agar riwayat ujian lama tetap aman.");
    }

    public function kelolaSoal(Request $request, PaketTryout $paket): View
    {
        $paket->load([
            'jalurUjian',
            'daftarSoal.topikMateri.subtesUjian',
        ]);

        $soalTerpasangIds = $paket->daftarSoal->pluck('id')->all();

        $rekapSubtes = [];
        foreach ($paket->daftarSoal as $soal) {
            $kode = strtoupper((string) ($soal->topikMateri?->subtesUjian?->kode ?? 'UMUM'));
            $rekapSubtes[$kode] = ($rekapSubtes[$kode] ?? 0) + 1;
        }

        $subtesId = $request->query('subtes_id');
        $q = trim((string) $request->query('q', ''));

        $kandidatSoal = Soal::query()
            ->with('topikMateri.subtesUjian')
            ->where('is_aktif', true)
            ->when($soalTerpasangIds !== [], fn ($query) => $query->whereNotIn('id', $soalTerpasangIds))
            ->when($subtesId, fn ($query) => $query->whereHas('topikMateri', fn ($t) => $t->where('subtes_ujian_id', $subtesId)))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q): void {
                $sub->where('pertanyaan_html', 'like', '%'.$q.'%')
                    ->orWhere('kode_internal', 'like', '%'.$q.'%');
            }))
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $daftarSubtes = SubtesUjian::query()
            ->where('jalur_ujian_id', $paket->jalur_ujian_id)
            ->orderBy('urutan')
            ->get();

        return view('admin.paket.soal', [
            'paket' => $paket,
            'rekapSubtes' => $rekapSubtes,
            'kandidatSoal' => $kandidatSoal,
            'daftarSubtes' => $daftarSubtes,
            'subtesFilter' => $subtesId,
            'q' => $q,
        ]);
    }

    public function pasangSoal(Request $request, PaketTryout $paket): RedirectResponse
    {
        $data = $request->validate([
            'soal_ids' => ['required', 'array', 'min:1'],
            'soal_ids.*' => ['integer', 'exists:soal,id'],
        ], [
            'soal_ids.required' => 'Pilih minimal 1 soal untuk dipasang ke paket.',
        ]);

        $urutanAkhir = (int) ($paket->daftarSoal()->max('paket_soal.nomor_urut') ?? 0);
        $sudahAda = $paket->daftarSoal()->pluck('soal.id')->all();

        $pasang = [];
        foreach ($data['soal_ids'] as $soalId) {
            if (in_array((int) $soalId, $sudahAda, true)) {
                continue;
            }
            $urutanAkhir++;
            $pasang[(int) $soalId] = ['nomor_urut' => $urutanAkhir];
        }

        if ($pasang !== []) {
            $paket->daftarSoal()->attach($pasang);
            $this->sinkronkanRingkasanPaket($paket);
        }

        $this->catatLog($request, 'admin_pasang_soal_paket', $paket->id, [
            'jumlah_ditambah' => count($pasang),
        ]);

        return back()->with('sukses', count($pasang).' soal berhasil dipasang ke paket.');
    }

    public function lepasSoal(Request $request, PaketTryout $paket, Soal $soal): RedirectResponse
    {
        $paket->daftarSoal()->detach($soal->id);
        $this->sinkronkanRingkasanPaket($paket);

        $this->catatLog($request, 'admin_lepas_soal_paket', $paket->id, [
            'soal_id' => $soal->id,
        ]);

        return back()->with('sukses', 'Soal berhasil dilepas dari paket.');
    }

    public function sinkronkanRingkasanPaket(PaketTryout $paket): void
    {
        $soalList = $paket->daftarSoal()->with('topikMateri.subtesUjian')->get();
        $komposisi = [];

        foreach ($soalList as $soal) {
            $kode = strtoupper((string) ($soal->topikMateri?->subtesUjian?->kode ?? 'UMUM'));
            $komposisi[$kode] = ($komposisi[$kode] ?? 0) + 1;
        }

        $komposisiLabel = [];
        foreach ($komposisi as $kode => $jumlah) {
            $komposisiLabel[$kode] = "{$jumlah} soal";
        }

        $paket->update([
            'jumlah_soal' => $soalList->count(),
            'komposisi_json' => $komposisiLabel,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiPaket(Request $request): array
    {
        return $request->validate([
            'jalur_ujian_id' => ['required', 'integer', 'exists:jalur_ujian,id'],
            'judul' => ['required', 'string', 'min:3', 'max:160'],
            'kategori_produk' => ['required', 'string', 'in:tryout,bank_soal,tryout_akbar'],
            'is_gratis' => ['nullable', 'boolean'],
            'harga_rupiah' => ['required', 'integer', 'min:0', 'max:500000'],
            'batas_gratis_per_user' => ['required', 'integer', 'min:1', 'max:99'],
            'durasi_menit' => ['required', 'integer', 'min:5', 'max:300'],
            'event_mulai_pada' => ['nullable', 'date'],
            'event_selesai_pada' => ['nullable', 'date', 'after_or_equal:event_mulai_pada'],
            'ringkasan' => ['nullable', 'string', 'max:500'],
            'status' => ['required', 'string', 'in:aktif,draft'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $ringkasan
     */
    private function catatLog(Request $request, string $aksi, int $objekId, array $ringkasan): void
    {
        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => $aksi,
            'objek_tipe' => 'paket_tryout',
            'objek_id' => $objekId,
            'ringkasan_json' => [...$ringkasan, 'status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);
    }
}
