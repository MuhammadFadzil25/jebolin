<?php

namespace App\Http\Controllers\AdminIT;

use App\Enums\RoleSlug;
use App\Enums\StatusSesiUjian;
use App\Http\Controllers\Controller;
use App\Models\FormasiSeleksi;
use App\Models\KunjunganWeb;
use App\Models\LaporanSoal;
use App\Models\LogAktivitas;
use App\Models\PaketTryout;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\SubtesUjian;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\Pembayaran\AktivasiPembayaranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DashboardAdminController extends Controller
{
    public function __construct(
        private readonly AktivasiPembayaranService $aktivasiPembayaranService,
    ) {}

    public function index(Request $request): View
    {
        $adalahAdminIt = $request->user()->isAdminIt();

        $sesiSelesai = SesiUjian::query()->where('status', StatusSesiUjian::Selesai)->count();
        $sesiLulusPg = SesiUjian::query()
            ->where('status', StatusSesiUjian::Selesai)
            ->where('lulus_ambang_batas', true)
            ->count();

        $statistik = [
            'total_pengguna' => User::query()->count(),
            'pengguna_aktif' => User::query()->where('is_active', true)->count(),
            'sesi_berjalan' => SesiUjian::query()->where('status', StatusSesiUjian::Berjalan)->count(),
            'sesi_selesai' => $sesiSelesai,
            'sesi_lulus_pg' => $sesiLulusPg,
            'persen_lulus_pg' => $sesiSelesai > 0 ? round(($sesiLulusPg / $sesiSelesai) * 100, 1) : 0.0,
            'total_formasi' => FormasiSeleksi::query()->where('is_aktif', true)->count(),
            'pending_pembayaran' => $adalahAdminIt
                ? TransaksiPembayaran::query()->whereIn('status', ['menunggu', 'menunggu_verifikasi'])->count()
                : 0,
            'pembayaran_berhasil_jumlah' => $adalahAdminIt
                ? TransaksiPembayaran::query()->where('status', 'lunas')->count()
                : 0,
            'pembayaran_berhasil_nominal' => $adalahAdminIt
                ? (int) TransaksiPembayaran::query()->where('status', 'lunas')->sum('nominal_rupiah')
                : 0,
            'laporan_menunggu' => LaporanSoal::query()->where('status', 'menunggu')->count(),
            'total_soal' => Soal::query()->where('is_aktif', true)->count(),
            'total_paket' => PaketTryout::query()->where('status', '!=', 'auto_drill')->count(),
            'total_paket_aktif' => PaketTryout::query()->where('status', 'aktif')->count(),
        ];

        $analitikWeb = null;
        if ($adalahAdminIt) {
            $awal7Hari = now()->subDays(6)->startOfDay();
            $data7Hari = KunjunganWeb::query()
                ->where('dibuat_pada', '>=', $awal7Hari)
                ->get(['ip_address', 'path', 'referer_host', 'perangkat', 'is_klik_cta', 'dibuat_pada']);

            $grafikHarian = [];
            for ($i = 6; $i >= 0; $i--) {
                $tgl = now()->subDays($i);
                $kunci = $tgl->format('Y-m-d');
                $barisHari = $data7Hari->filter(fn (KunjunganWeb $k): bool => $k->dibuat_pada?->format('Y-m-d') === $kunci);
                $grafikHarian[] = [
                    'label' => $tgl->translatedFormat('d M'),
                    'total' => $barisHari->count(),
                    'unik' => $barisHari->pluck('ip_address')->unique()->count(),
                ];
            }

            $halamanPopuler = $data7Hari
                ->groupBy('path')
                ->map(fn ($items, string $path): array => [
                    'path' => $path,
                    'jumlah' => $items->count(),
                    'unik' => $items->pluck('ip_address')->unique()->count(),
                ])
                ->sortByDesc('jumlah')
                ->take(8)
                ->values()
                ->all();

            $sumberTrafik = $data7Hari
                ->groupBy(fn (KunjunganWeb $k): string => $k->referer_host ?: 'Langsung (Direct)')
                ->map(fn ($items, string $sumber): array => [
                    'sumber' => $sumber,
                    'jumlah' => $items->count(),
                ])
                ->sortByDesc('jumlah')
                ->take(6)
                ->values()
                ->all();

            $perangkatCount = [
                'Mobile' => $data7Hari->where('perangkat', 'Mobile')->count(),
                'Desktop' => $data7Hari->where('perangkat', 'Desktop')->count(),
                'Tablet' => $data7Hari->where('perangkat', 'Tablet')->count(),
            ];

            $analitikWeb = [
                'total_kunjungan_7h' => $data7Hari->count(),
                'pengunjung_unik_ip_7h' => $data7Hari->pluck('ip_address')->unique()->count(),
                'kunjungan_hari_ini' => $data7Hari->filter(fn (KunjunganWeb $k): bool => $k->dibuat_pada?->isToday())->count(),
                'klik_cta_7h' => $data7Hari->where('is_klik_cta', true)->count(),
                'grafik_harian' => $grafikHarian,
                'halaman_populer' => $halamanPopuler,
                'sumber_trafik' => $sumberTrafik,
                'distribusi_perangkat' => $perangkatCount,
                'kunjungan_terbaru' => KunjunganWeb::query()
                    ->with('user:id,name,email')
                    ->orderByDesc('dibuat_pada')
                    ->limit(20)
                    ->get(),
            ];
        }

        $logTerbaru = $adalahAdminIt
            ? LogAktivitas::query()
                ->with('actor:id,name,email,role_slug')
                ->orderByDesc('dibuat_pada')
                ->limit(10)
                ->get()
            : collect();

        $paketTerbaru = PaketTryout::query()
            ->with('jalurUjian:id,label,nama_sub_brand')
            ->withCount('daftarSoal')
            ->where('status', '!=', 'auto_drill')
            ->orderByDesc('updated_at')
            ->limit(8)
            ->get();

        $rekapSubtes = SubtesUjian::query()
            ->with('jalurUjian:id,slug,label')
            ->withCount(['topikMateri'])
            ->whereHas('jalurUjian', fn ($q) => $q->where('slug', 'cpns'))
            ->orderBy('urutan')
            ->get()
            ->map(function (SubtesUjian $sub): array {
                $jumlahSoal = Soal::query()
                    ->whereHas('topikMateri', fn ($q) => $q->where('subtes_ujian_id', $sub->id))
                    ->count();

                return [
                    'kode' => $sub->kode,
                    'nama' => $sub->nama,
                    'jumlah_soal' => $jumlahSoal,
                    'target_bkn' => match (strtoupper($sub->kode)) {
                        'TWK' => 30,
                        'TIU' => 35,
                        'TKP' => 45,
                        default => 0,
                    },
                ];
            });

        return view('admin-it.dashboard', [
            'adalahAdminIt' => $adalahAdminIt,
            'statistik' => $statistik,
            'analitikWeb' => $analitikWeb,
            'logTerbaru' => $logTerbaru,
            'paketTerbaru' => $paketTerbaru,
            'rekapSubtes' => $rekapSubtes,
        ]);
    }

    public function akun(Request $request): View
    {
        $roleFilter = (string) $request->query('role', 'semua');
        $q = trim((string) $request->query('q', ''));

        $daftarAkun = User::query()
            ->with(['dompetKredit', 'jalurFokus:id,nama_sub_brand'])
            ->when(in_array($roleFilter, ['admin_it', 'admin', 'tim_konten', 'peserta'], true), fn ($query) => $query->where('role_slug', $roleFilter))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q): void {
                $sub->where('name', 'like', '%'.$q.'%')
                    ->orWhere('email', 'like', '%'.$q.'%');
            }))
            ->orderByRaw("CASE role_slug WHEN 'admin_it' THEN 1 WHEN 'admin' THEN 2 WHEN 'tim_konten' THEN 3 ELSE 4 END")
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        $ringkasanRole = [
            'semua' => User::count(),
            'admin_it' => User::where('role_slug', RoleSlug::AdminIt)->count(),
            'admin' => User::where('role_slug', RoleSlug::Admin)->count(),
            'peserta' => User::where('role_slug', RoleSlug::Peserta)->count(),
            'aktif' => User::where('is_active', true)->count(),
        ];

        return view('admin-it.akun', [
            'daftarAkun' => $daftarAkun,
            'roleFilter' => $roleFilter,
            'q' => $q,
            'ringkasanRole' => $ringkasanRole,
        ]);
    }

    public function log(): View
    {
        $rawLogs = LogAktivitas::query()
            ->with('actor:id,name,email,role_slug')
            ->orderByDesc('dibuat_pada')
            ->limit(250)
            ->get();

        $roleLabelMap = [
            'admin_it' => 'Admin IT',
            'admin' => 'Admin',
            'tim_konten' => 'Tim Konten',
            'peserta' => 'Peserta',
        ];

        $logsUmum = $rawLogs->map(function (LogAktivitas $log) use ($roleLabelMap): array {
            $ringkasan = is_array($log->ringkasan_json) ? $log->ringkasan_json : [];
            $statusRaw = strtolower((string) ($ringkasan['status'] ?? 'berhasil'));
            $isError = in_array($statusRaw, ['error', 'gagal', 'failed', 'ditolak'], true)
                || str_contains(strtolower($log->aksi), 'gagal')
                || str_contains(strtolower($log->aksi), 'error');

            $role = (string) ($log->role_aktif ?? 'peserta');

            return [
                'id' => $log->id,
                'time_label' => ($log->dibuat_pada?->translatedFormat('d M Y, H:i') ?? '-').' WIB',
                'user_name' => (string) ($log->actor?->name ?? 'Sistem'),
                'role' => $role,
                'role_label' => $roleLabelMap[$role] ?? ucfirst(str_replace('_', ' ', $role)),
                'action_label' => $log->aksi,
                'description' => ucfirst(str_replace('_', ' ', $log->aksi)).($log->ip_address ? ' · IP '.$log->ip_address : ''),
                'status' => $isError ? 'error' : 'berhasil',
            ];
        })->values();

        $logsBerhasil = $logsUmum->where('status', 'berhasil')->values();
        $logsError = $logsUmum->where('status', 'error')->values();

        $roleCounts = [
            'admin_it' => $logsUmum->where('role', 'admin_it')->count(),
            'admin' => $logsUmum->where('role', 'admin')->count(),
            'tim_konten' => $logsUmum->where('role', 'tim_konten')->count(),
            'peserta' => $logsUmum->where('role', 'peserta')->count(),
        ];

        return view('admin-it.log', [
            'logsUmum' => $logsUmum,
            'logsBerhasil' => $logsBerhasil,
            'logsError' => $logsError,
            'roleCounts' => $roleCounts,
        ]);
    }

    public function ubahStatusAkun(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('galat', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $statusBaru = ! $user->is_active;
        $user->update(['is_active' => $statusBaru]);

        $request->attributes->set('aktivitas_dicatat', true);

        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => $statusBaru ? 'admin_aktifkan_akun' : 'admin_nonaktifkan_akun',
            'objek_tipe' => 'user',
            'objek_id' => $user->id,
            'ringkasan_json' => [
                'target_email' => $user->email,
                'is_active' => $statusBaru,
                'status' => 'berhasil',
            ],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        $pesan = $statusBaru
            ? "Akun {$user->name} berhasil diaktifkan kembali."
            : "Akun {$user->name} berhasil dinonaktifkan.";

        return back()->with('sukses', $pesan);
    }

    public function buatAkun(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:120', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'role_slug' => ['required', 'string', 'in:admin_it,admin,tim_konten,peserta'],
        ], [
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
        ]);

        $akunBaru = User::create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'password' => Hash::make($data['password']),
            'role_slug' => RoleSlug::from($data['role_slug']),
            'kode_referral' => strtoupper(Str::random(8)),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => 'admin_it_buat_akun',
            'objek_tipe' => 'user',
            'objek_id' => $akunBaru->id,
            'ringkasan_json' => [
                'target_email' => $akunBaru->email,
                'role' => $akunBaru->role_slug->value,
                'status' => 'berhasil',
            ],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return back()->with('sukses', "Akun {$akunBaru->name} ({$akunBaru->labelRole()}) berhasil dibuat.");
    }

    public function ubahRoleAkun(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('galat', 'Anda tidak dapat mengubah role akun Anda sendiri.');
        }

        $data = $request->validate([
            'role_slug' => ['required', 'string', 'in:admin_it,admin,tim_konten,peserta'],
        ]);

        $roleLama = $user->role_slug->value;
        $user->update(['role_slug' => RoleSlug::from($data['role_slug'])]);

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => 'admin_it_ubah_role',
            'objek_tipe' => 'user',
            'objek_id' => $user->id,
            'ringkasan_json' => [
                'target_email' => $user->email,
                'role_lama' => $roleLama,
                'role_baru' => $data['role_slug'],
                'status' => 'berhasil',
            ],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return back()->with('sukses', "Role {$user->name} berhasil diubah menjadi {$user->labelRole()}.");
    }

    public function pembayaran(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'semua');

        $query = TransaksiPembayaran::query()
            ->with(['user:id,name,email', 'paketTryout:id,judul,slug', 'verifikator:id,name'])
            ->latest('id');

        if (in_array($statusFilter, ['menunggu', 'menunggu_verifikasi', 'lunas', 'ditolak'], true)) {
            $query->where('status', $statusFilter);
        }

        $ringkasan = [
            'total_lunas' => (int) TransaksiPembayaran::where('status', 'lunas')->sum('nominal_rupiah'),
            'jumlah_lunas' => TransaksiPembayaran::where('status', 'lunas')->count(),
            'perlu_cek' => TransaksiPembayaran::where('status', 'menunggu_verifikasi')->count(),
            'menunggu' => TransaksiPembayaran::where('status', 'menunggu')->count(),
        ];

        return view('admin-it.pembayaran', [
            'daftarTransaksi' => $query->limit(100)->get(),
            'statusFilter' => $statusFilter,
            'ringkasan' => $ringkasan,
        ]);
    }

    public function setujuiPembayaran(Request $request, TransaksiPembayaran $transaksi): RedirectResponse
    {
        $data = $request->validate([
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $this->aktivasiPembayaranService->aktifkanTransaksi(
            $transaksi,
            $request->user(),
            (string) ($data['catatan'] ?? 'Disetujui oleh Admin IT.'),
            $request->ip()
        );

        return back()->with('sukses', "Invoice {$transaksi->nomor_invoice} disetujui. Akses paket peserta sudah aktif.");
    }

    public function tolakPembayaran(Request $request, TransaksiPembayaran $transaksi): RedirectResponse
    {
        $data = $request->validate([
            'alasan' => ['nullable', 'string', 'max:255'],
        ]);

        $this->aktivasiPembayaranService->tolakTransaksi(
            $transaksi,
            $request->user(),
            (string) ($data['alasan'] ?? 'Mutasi belum ditemukan di rekening.'),
            $request->ip()
        );

        return back()->with('sukses', "Invoice {$transaksi->nomor_invoice} ditandai ditolak.");
    }

    public function laporanSoal(Request $request): View
    {
        $statusFilter = (string) $request->query('status', 'semua');

        $query = LaporanSoal::query()
            ->with(['user:id,name,email', 'soal.topikMateri.subtesUjian', 'peninjau:id,name'])
            ->latest('id');

        if (in_array($statusFilter, ['menunggu', 'ditinjau', 'selesai', 'ditolak'], true)) {
            $query->where('status', $statusFilter);
        }

        return view('admin-it.laporan-soal', [
            'daftarLaporan' => $query->limit(100)->get(),
            'statusFilter' => $statusFilter,
            'jumlahMenunggu' => LaporanSoal::where('status', 'menunggu')->count(),
        ]);
    }

    public function tindakLaporanSoal(Request $request, LaporanSoal $laporan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'string', 'in:ditinjau,selesai,ditolak'],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);

        $laporan->update([
            'status' => $data['status'],
            'catatan_admin' => $data['catatan_admin'] ?? null,
            'ditinjau_oleh' => $request->user()->id,
        ]);

        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => 'admin_tindak_laporan_soal',
            'objek_tipe' => 'laporan_soal',
            'objek_id' => $laporan->id,
            'ringkasan_json' => ['status_baru' => $data['status'], 'status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return back()->with('sukses', 'Status laporan soal berhasil diperbarui.');
    }
}
