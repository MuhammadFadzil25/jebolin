<?php

namespace App\Http\Controllers\Admin;

use App\DTO\FormasiItemData;
use App\Http\Controllers\Controller;
use App\Models\AksiNyata;
use App\Models\JadwalSeleksi;
use App\Models\JalurUjian;
use App\Models\LogAktivitas;
use App\Models\MitraLulusan;
use App\Models\PengumumanDashboard;
use App\Models\PerbandinganMateri;
use App\Models\UlasanAlumni;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\View\View;

class KontenAdminController extends Controller
{
    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'pengumuman');
        $jalurSlug = (string) $request->query('jalur', 'semua');

        $daftarJalur = JalurUjian::where('is_aktif', true)->orderBy('urutan')->get();
        $jalurTerpilih = $jalurSlug !== 'semua' ? $daftarJalur->firstWhere('slug', $jalurSlug) : null;
        $jalurId = $jalurTerpilih?->id;

        return view('admin.konten.index', [
            'tab' => $tab,
            'jalurSlugFilter' => $jalurSlug,
            'daftarJalur' => $daftarJalur,
            'daftarPengumuman' => PengumumanDashboard::query()
                ->when($jalurSlug !== 'semua', fn ($q) => $q->whereIn('jalur_slug', ['semua', $jalurSlug]))
                ->orderBy('urutan')
                ->latest('id')
                ->get(),
            'daftarJadwal' => JadwalSeleksi::with('jalurUjian:id,label')
                ->when($jalurId, fn ($q) => $q->where('jalur_ujian_id', $jalurId))
                ->orderBy('mulai_pada')
                ->get(),
            'daftarMateri' => PerbandinganMateri::with('jalurUjian:id,label')
                ->when($jalurId, fn ($q) => $q->where('jalur_ujian_id', $jalurId))
                ->orderBy('jalur_ujian_id')
                ->orderBy('urutan')
                ->get(),
            'daftarAksi' => AksiNyata::orderBy('urutan')->latest('id')->get(),
            'daftarUlasan' => UlasanAlumni::with('jalurUjian:id,slug,label,nama_sub_brand')
                ->when($jalurId, fn ($q) => $q->where('jalur_ujian_id', $jalurId))
                ->latest('id')
                ->limit(60)
                ->get(),
            'daftarMitra' => MitraLulusan::with('jalurUjian:id,slug,label,nama_sub_brand,warna_primer')
                ->when($jalurId, fn ($q) => $q->where('jalur_ujian_id', $jalurId))
                ->orderBy('urutan')
                ->latest('id')
                ->get(),
        ]);
    }

    public function simpanPengumuman(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jalur_slug' => ['required', 'string', 'in:semua,cpns,bumn,pppk,kedinasan,utbk'],
            'judul' => ['required', 'string', 'max:160'],
            'isi' => ['required', 'string', 'max:600'],
            'tipe' => ['required', 'string', 'in:info,penting,event'],
            'tautan_label' => ['nullable', 'string', 'max:80'],
            'tautan_url' => ['nullable', 'string', 'max:255'],
        ]);

        $item = PengumumanDashboard::create([
            ...$data,
            'is_aktif' => true,
            'urutan' => 1,
            'dibuat_oleh' => $request->user()->id,
        ]);

        $this->catat($request, 'admin_tambah_pengumuman', 'pengumuman_dashboard', $item->id, ['judul' => $item->judul]);

        return redirect()->route('admin.konten.index', ['tab' => 'pengumuman'])->with('sukses', 'Pengumuman dashboard berhasil diterbitkan.');
    }

    public function ubahPengumuman(Request $request, PengumumanDashboard $pengumuman): RedirectResponse
    {
        $pengumuman->update(['is_aktif' => ! $pengumuman->is_aktif]);
        $this->catat($request, 'admin_toggle_pengumuman', 'pengumuman_dashboard', $pengumuman->id, ['is_aktif' => $pengumuman->is_aktif]);

        return back()->with('sukses', 'Status pengumuman diperbarui.');
    }

    public function hapusPengumuman(Request $request, PengumumanDashboard $pengumuman): RedirectResponse
    {
        $pengumuman->delete();
        $this->catat($request, 'admin_hapus_pengumuman', 'pengumuman_dashboard', $pengumuman->id, ['judul' => $pengumuman->judul]);

        return back()->with('sukses', 'Pengumuman dihapus.');
    }

    public function simpanJadwal(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jalur_ujian_id' => ['required', 'integer', 'exists:jalur_ujian,id'],
            'judul_tahap' => ['required', 'string', 'max:160'],
            'keterangan' => ['nullable', 'string', 'max:300'],
            'mulai_pada' => ['required', 'date'],
        ]);

        $item = JadwalSeleksi::create([...$data, 'is_aktif' => true]);
        $this->catat($request, 'admin_tambah_jadwal', 'jadwal_seleksi', $item->id, ['judul' => $item->judul_tahap]);

        return redirect()->route('admin.konten.index', ['tab' => 'jadwal'])->with('sukses', 'Jadwal seleksi berhasil ditambahkan.');
    }

    public function hapusJadwal(Request $request, JadwalSeleksi $jadwal): RedirectResponse
    {
        $jadwal->delete();
        $this->catat($request, 'admin_hapus_jadwal', 'jadwal_seleksi', $jadwal->id, ['judul' => $jadwal->judul_tahap]);

        return back()->with('sukses', 'Jadwal seleksi dihapus.');
    }

    public function simpanMateri(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jalur_ujian_id' => ['required', 'integer', 'exists:jalur_ujian,id'],
            'subtes_kode' => ['required', 'string', 'max:20'],
            'nama_modul' => ['required', 'string', 'max:160'],
            'materi_lama' => ['required', 'string', 'max:255'],
            'materi_baru' => ['required', 'string', 'max:255'],
            'status_perubahan' => ['required', 'string', 'in:tetap,diperluas,baru,dihapus'],
            'catatan_analis' => ['nullable', 'string', 'max:255'],
        ]);

        $item = PerbandinganMateri::create([
            ...$data,
            'tahun_lama' => 2024,
            'tahun_baru' => 2026,
            'urutan' => 99,
        ]);
        $this->catat($request, 'admin_tambah_materi', 'perbandingan_materi', $item->id, ['modul' => $item->nama_modul]);

        return redirect()->route('admin.konten.index', ['tab' => 'materi'])->with('sukses', 'Baris perbandingan materi berhasil ditambahkan.');
    }

    public function hapusMateri(Request $request, PerbandinganMateri $materi): RedirectResponse
    {
        $materi->delete();
        $this->catat($request, 'admin_hapus_materi', 'perbandingan_materi', $materi->id, ['modul' => $materi->nama_modul]);

        return back()->with('sukses', 'Materi dihapus.');
    }

    public function simpanAksi(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:160'],
            'kategori' => ['required', 'string', 'max:60'],
            'ringkasan' => ['required', 'string', 'max:500'],
            'dampak_angka' => ['required', 'string', 'max:80'],
            'tanggal_kegiatan' => ['required', 'date'],
            'lokasi' => ['required', 'string', 'max:120'],
        ]);

        $item = AksiNyata::create([
            ...$data,
            'slug' => Str::slug($data['judul']).'-'.strtolower(Str::random(4)),
            'is_tampil' => true,
            'urutan' => 99,
        ]);
        $this->catat($request, 'admin_tambah_aksi_nyata', 'aksi_nyata', $item->id, ['judul' => $item->judul]);

        return redirect()->route('admin.konten.index', ['tab' => 'aksi'])->with('sukses', 'Kegiatan aksi nyata berhasil ditambahkan.');
    }

    public function hapusAksi(Request $request, AksiNyata $aksi): RedirectResponse
    {
        $aksi->delete();
        $this->catat($request, 'admin_hapus_aksi_nyata', 'aksi_nyata', $aksi->id, ['judul' => $aksi->judul]);

        return back()->with('sukses', 'Aksi nyata dihapus.');
    }

    public function toggleUlasan(Request $request, UlasanAlumni $ulasan): RedirectResponse
    {
        $ulasan->update(['is_tampil' => ! $ulasan->is_tampil]);
        $this->catat($request, 'admin_toggle_ulasan', 'ulasan_alumni', $ulasan->id, ['is_tampil' => $ulasan->is_tampil]);

        return back()->with('sukses', 'Status tampil ulasan alumni diperbarui.');
    }

    public function simpanUlasan(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jalur_ujian_id' => ['required', 'integer', 'exists:jalur_ujian,id'],
            'nama_tampil' => ['required', 'string', 'max:100'],
            'instansi_tujuan' => ['required', 'string', 'max:140'],
            'tahun_lulus' => ['nullable', 'integer', 'min:2020', 'max:2035'],
            'skor_awal' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'skor_akhir' => ['nullable', 'integer', 'min:0', 'max:1000'],
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'komentar' => ['required', 'string', 'min:12', 'max:500'],
            'is_tampil' => ['nullable', 'boolean'],
            'foto_cutout' => ['nullable', 'image', 'mimes:png,webp,jpg,jpeg', 'max:2048'],
        ]);

        $fotoPath = null;
        if ($request->hasFile('foto_cutout')) {
            $dir = public_path('uploads/alumni');
            File::ensureDirectoryExists($dir);
            $ext = strtolower($request->file('foto_cutout')->getClientOriginalExtension());
            $namaFile = Str::uuid()->toString().'.'.$ext;
            $request->file('foto_cutout')->move($dir, $namaFile);
            $fotoPath = '/uploads/alumni/'.$namaFile;
        }

        $item = UlasanAlumni::create([
            'jalur_ujian_id' => $data['jalur_ujian_id'],
            'nama_tampil' => $data['nama_tampil'],
            'foto_cutout_path' => $fotoPath,
            'instansi_tujuan' => $data['instansi_tujuan'],
            'tahun_lulus' => $data['tahun_lulus'] ?? (int) now()->year,
            'skor_awal' => $data['skor_awal'] ?? null,
            'skor_akhir' => $data['skor_akhir'] ?? null,
            'rating' => (int) $data['rating'],
            'komentar' => $data['komentar'],
            'is_terverifikasi' => true,
            'is_tampil' => (bool) ($data['is_tampil'] ?? true),
        ]);

        $this->catat($request, 'admin_tambah_ulasan_alumni', 'ulasan_alumni', $item->id, ['nama' => $item->nama_tampil]);

        return redirect()->route('admin.konten.index', ['tab' => 'alumni'])->with('sukses', 'Kata alumni berhasil ditambahkan.');
    }

    public function hapusUlasan(Request $request, UlasanAlumni $ulasan): RedirectResponse
    {
        if ($ulasan->foto_cutout_path && str_starts_with($ulasan->foto_cutout_path, '/uploads/alumni/')) {
            $fileFull = public_path(ltrim($ulasan->foto_cutout_path, '/'));
            if (File::exists($fileFull)) {
                File::delete($fileFull);
            }
        }
        $nama = $ulasan->nama_tampil;
        $id = $ulasan->id;
        $ulasan->delete();

        $this->catat($request, 'admin_hapus_ulasan_alumni', 'ulasan_alumni', $id, ['nama' => $nama]);

        return back()->with('sukses', 'Ulasan alumni berhasil dihapus.');
    }

    public function simpanMitra(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'jalur_ujian_id' => ['required', 'integer', 'exists:jalur_ujian,id'],
            'nama_instansi' => ['required', 'string', 'max:180'],
            'kategori' => ['required', 'string', 'in:Instansi,BUMN,PTN,Kedinasan'],
            'jumlah_lulusan' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'urutan' => ['nullable', 'integer', 'min:1', 'max:999'],
            'logo' => ['nullable', 'image', 'mimes:png,webp,jpg,jpeg', 'max:1024'],
        ]);

        $logoPath = FormasiItemData::logoUntukInstansi($data['nama_instansi']);
        if ($request->hasFile('logo')) {
            $dir = public_path('uploads/mitra');
            File::ensureDirectoryExists($dir);
            $ext = strtolower($request->file('logo')->getClientOriginalExtension());
            $namaFile = Str::uuid()->toString().'.'.$ext;
            $request->file('logo')->move($dir, $namaFile);
            $logoPath = '/uploads/mitra/'.$namaFile;
        }

        $mitra = MitraLulusan::create([
            'jalur_ujian_id' => $data['jalur_ujian_id'],
            'nama_instansi' => $data['nama_instansi'],
            'kategori' => $data['kategori'],
            'logo_path' => $logoPath,
            'jumlah_lulusan' => (int) ($data['jumlah_lulusan'] ?? 0),
            'is_tampil' => true,
            'urutan' => (int) ($data['urutan'] ?? 10),
        ]);

        $this->catat($request, 'admin_tambah_mitra_lulusan', 'mitra_lulusan', $mitra->id, ['instansi' => $mitra->nama_instansi]);

        return redirect()->route('admin.konten.index', ['tab' => 'mitra'])->with('sukses', 'Mitra lulusan berhasil ditambahkan.');
    }

    public function toggleMitra(Request $request, MitraLulusan $mitra): RedirectResponse
    {
        $mitra->update(['is_tampil' => ! $mitra->is_tampil]);
        $this->catat($request, 'admin_toggle_mitra_lulusan', 'mitra_lulusan', $mitra->id, ['is_tampil' => $mitra->is_tampil]);

        return back()->with('sukses', 'Status tampil mitra lulusan diperbarui.');
    }

    public function hapusMitra(Request $request, MitraLulusan $mitra): RedirectResponse
    {
        if ($mitra->logo_path && str_starts_with($mitra->logo_path, '/uploads/mitra/')) {
            $fileFull = public_path(ltrim($mitra->logo_path, '/'));
            if (File::exists($fileFull)) {
                File::delete($fileFull);
            }
        }
        $nama = $mitra->nama_instansi;
        $id = $mitra->id;
        $mitra->delete();

        $this->catat($request, 'admin_hapus_mitra_lulusan', 'mitra_lulusan', $id, ['instansi' => $nama]);

        return back()->with('sukses', 'Mitra lulusan berhasil dihapus.');
    }

    /**
     * @param  array<string, mixed>  $ringkasan
     */
    private function catat(Request $request, string $aksi, string $tipe, int $id, array $ringkasan): void
    {
        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => $aksi,
            'objek_tipe' => $tipe,
            'objek_id' => $id,
            'ringkasan_json' => [...$ringkasan, 'status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);
    }
}
