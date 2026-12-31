<?php

namespace Tests\Feature;

use App\Enums\MetodeSkoring;
use App\Enums\RoleSlug;
use App\Models\JalurUjian;
use App\Models\KunjunganWeb;
use App\Models\LogAktivitas;
use App\Models\MitraLulusan;
use App\Models\PaketTryout;
use App\Models\Soal;
use App\Models\TopikMateri;
use App\Models\UlasanAlumni;
use App\Models\User;
use Database\Seeders\JebolinAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class AdminCmsDanPemisahanRoleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
    }

    public function test_pemisahan_akses_admin_it_vs_dua_akun_admin(): void
    {
        $adminIt = User::where('email', 'admin.it@jebolin.com')->firstOrFail();
        $admin1 = User::where('email', 'admin1@jebolin.com')->firstOrFail();
        $admin2 = User::where('email', 'admin2@jebolin.com')->firstOrFail();

        // Admin IT bisa mengakses seluruh panel termasuk dashboard analitik, akun, pembayaran & log aktivitas
        $this->get('/')->assertOk();
        $this->assertGreaterThanOrEqual(1, KunjunganWeb::where('path', '/')->count());

        $this->actingAs($adminIt)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Analitik Pengunjung Web')
            ->assertSee('Statistik Sistem');
        $this->actingAs($adminIt)->get(route('admin.akun.index'))
            ->assertOk()
            ->assertSee('Manajemen Akun &amp; Role', false);
        $this->actingAs($adminIt)->get(route('admin.pembayaran'))->assertOk();
        $this->actingAs($adminIt)->get(route('admin.log'))->assertOk()->assertSee('Admin');
        $this->actingAs($adminIt)->get(route('admin.paket.index'))
            ->assertOk()
            ->assertSee('Manajemen Paket Tryout &amp; Harga', false);
        $this->actingAs($adminIt)->get(route('admin.soal.index'))
            ->assertOk()
            ->assertSee('Status Soal per Paket');
        $this->actingAs($adminIt)->get(route('admin.konten.index'))
            ->assertOk()
            ->assertSee('Kata Alumni &amp; Foto', false)
            ->assertSee('Mitra Lulusan');

        // Kedua akun Admin bisa mengelola paket, soal, konten, & laporan soal (tanpa Bantuan CS peserta)
        foreach ([$admin1, $admin2] as $admin) {
            $this->actingAs($admin)->get(route('admin.dashboard'))
                ->assertOk()
                ->assertDontSee('Analitik Pengunjung Web')
                ->assertDontSee('Aktivitas Tim Terbaru')
                ->assertDontSee('Jebolin Assist');
            $this->actingAs($admin)->get(route('admin.paket.index'))->assertOk();
            $this->actingAs($admin)->get(route('admin.soal.index'))->assertOk();
            $this->actingAs($admin)->get(route('admin.konten.index'))->assertOk();
            $this->actingAs($admin)->get(route('admin.laporan-soal'))->assertOk();

            // Admin TIDAK boleh melihat manajemen akun, pembayaran, log aktivitas, atau mengelola akun
            $this->actingAs($admin)->get(route('admin.akun.index'))->assertForbidden();
            $this->actingAs($admin)->get(route('admin.pembayaran'))->assertForbidden();
            $this->actingAs($admin)->get(route('admin.log'))->assertForbidden();
            $this->actingAs($admin)->post(route('admin.akun.store'), [
                'name' => 'Ilegal',
                'email' => 'ilegal@jebolin.com',
                'password' => 'Password123!',
                'role_slug' => 'admin_it',
            ])->assertForbidden();
        }
    }

    public function test_admin_bisa_buat_paket_input_soal_satu_per_satu_dan_konten_dashboard(): void
    {
        $admin1 = User::where('email', 'admin1@jebolin.com')->firstOrFail();
        $peserta = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'jalur_fokus_id' => JalurUjian::where('slug', 'cpns')->value('id'),
            'is_active' => true,
        ]);
        $cpns = JalurUjian::where('slug', 'cpns')->firstOrFail();
        $topik = TopikMateri::firstOrFail();

        // 1. Buat paket baru
        $this->actingAs($admin1)->post(route('admin.paket.store'), [
            'jalur_ujian_id' => $cpns->id,
            'judul' => 'Tryout Uji Admin 2026',
            'kategori_produk' => 'tryout',
            'is_gratis' => 0,
            'harga_rupiah' => 7500,
            'batas_gratis_per_user' => 1,
            'durasi_menit' => 100,
            'ringkasan' => 'Paket dibuat langsung dari CMS Admin.',
            'status' => 'aktif',
        ])->assertRedirect();

        $paket = PaketTryout::where('judul', 'Tryout Uji Admin 2026')->firstOrFail();
        $this->assertSame(7500, $paket->harga_rupiah);

        // 2. Input 1 soal lengkap dengan 5 opsi + penjelasan per opsi + pasang ke paket
        $this->actingAs($admin1)->post(route('admin.soal.store'), [
            'topik_materi_id' => $topik->id,
            'kode_internal' => 'ADM-TEST-01',
            'metode_skoring' => MetodeSkoring::BinerBkn->value,
            'kunci_label' => 'B',
            'pertanyaan_html' => 'Berapa jumlah total soal SKD CPNS resmi BKN?',
            'pembahasan_html' => 'Total soal SKD CPNS adalah 110 soal (30 TWK, 35 TIU, 45 TKP).',
            'opsi' => [
                'A' => ['isi' => '100 soal', 'penjelasan' => 'Kurang 10 soal.'],
                'B' => ['isi' => '110 soal', 'penjelasan' => 'Benar! 30 TWK + 35 TIU + 45 TKP.'],
                'C' => ['isi' => '120 soal', 'penjelasan' => 'Kelebihan 10 soal.'],
                'D' => ['isi' => '90 soal', 'penjelasan' => 'Terlalu sedikit.'],
                'E' => ['isi' => '145 soal', 'penjelasan' => 'Ini jumlah soal PPPK.'],
            ],
            'paket_ids' => [$paket->id],
            'is_aktif' => 1,
        ])->assertRedirect(route('admin.soal.index'));

        $this->assertTrue(Soal::where('kode_internal', 'ADM-TEST-01')->exists());
        $this->assertSame(1, $paket->fresh()->jumlah_soal);

        // 3. Buat pengumuman dashboard dan pastikan langsung tampil di dashboard peserta
        $this->actingAs($admin1)->post(route('admin.konten.pengumuman.store'), [
            'jalur_slug' => 'cpns',
            'judul' => 'Jadwal Tryout Spesial Minggu Ini',
            'isi' => 'Silakan coba paket baru 110 soal standar BKN.',
            'tipe' => 'event',
        ])->assertRedirect();

        $this->actingAs($peserta)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Jadwal Tryout Spesial Minggu Ini');

        // 4. Tambah Mitra Lulusan & Kata Alumni (dengan foto PNG) lalu bersihkan file test
        $this->actingAs($admin1)->post(route('admin.konten.mitra.store'), [
            'jalur_ujian_id' => $cpns->id,
            'nama_instansi' => 'Universitas Syiah Kuala',
            'kategori' => 'PTN',
            'jumlah_lulusan' => 12,
        ])->assertRedirect();
        $this->assertTrue(MitraLulusan::where('nama_instansi', 'Universitas Syiah Kuala')->exists());

        $fakeFoto = UploadedFile::fake()->image('alumni-test.png', 400, 600);
        $this->actingAs($admin1)->post(route('admin.konten.ulasan.store'), [
            'jalur_ujian_id' => $cpns->id,
            'nama_tampil' => 'Alumni Uji',
            'instansi_tujuan' => 'Kementerian Keuangan',
            'rating' => 5,
            'komentar' => 'Latihan di Jebolin sangat membantu pemahaman soal HOTS.',
            'foto_cutout' => $fakeFoto,
        ])->assertRedirect();
        $ulasanBaru = UlasanAlumni::where('nama_tampil', 'Alumni Uji')->firstOrFail();
        $this->assertNotNull($ulasanBaru->foto_cutout_path);
        if (File::exists(public_path(ltrim($ulasanBaru->foto_cutout_path, '/')))) {
            File::delete(public_path(ltrim($ulasanBaru->foto_cutout_path, '/')));
        }

        // 5. Pastikan seluruh aktivitas Admin1 otomatis terekam untuk dipantau Admin IT
        $this->assertTrue(
            LogAktivitas::where('actor_id', $admin1->id)
                ->where('role_aktif', 'admin')
                ->where('aksi', 'admin_buat_soal')
                ->exists()
        );
    }

    public function test_command_seed_skd_110_menghasilkan_komposisi_resmi_30_35_45(): void
    {
        $this->artisan('jebolin:seed-skd-110')->assertExitCode(0);

        $paket = PaketTryout::where('slug', 'cpns-skd-penuh-110')->firstOrFail();
        $this->assertSame(100, $paket->durasi_menit);
        $this->assertSame(110, $paket->daftarSoal()->count());

        $hitung = [];
        foreach ($paket->daftarSoal()->with('topikMateri.subtesUjian')->get() as $soal) {
            $kode = strtoupper((string) $soal->topikMateri?->subtesUjian?->kode);
            $hitung[$kode] = ($hitung[$kode] ?? 0) + 1;
        }

        $this->assertSame(30, $hitung['TWK'] ?? 0);
        $this->assertSame(35, $hitung['TIU'] ?? 0);
        $this->assertSame(45, $hitung['TKP'] ?? 0);
    }
}
