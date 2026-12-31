<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Models\SesiUjian;
use App\Models\UlasanAlumni;
use App\Models\User;
use App\Services\Keamanan\KunciHalamanService;
use Database\Seeders\JebolinAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BerandaHeroTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
    }

    public function test_seeder_awal_bebas_data_dummy_dan_hanya_menyimpan_tiga_pengelola(): void
    {
        $this->assertSame(3, User::count());
        $this->assertSame(0, User::where('role_slug', RoleSlug::Peserta)->count());
        $this->assertSame(0, SesiUjian::count());
        $this->assertSame(0, UlasanAlumni::count());
        $this->assertSame(0, FormasiSeleksi::count());
        $this->assertTrue(User::where('email', 'admin.it@jebolin.com')->exists());
        $this->assertTrue(User::where('email', 'admin1@jebolin.com')->exists());
        $this->assertTrue(User::where('email', 'admin2@jebolin.com')->exists());
    }

    public function test_beranda_utama_menampilkan_hero_2_baris_brand_text_section_interaktif_dan_empty_state_jujur(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee('font-hero', false);
        $response->assertSee('Yuk jebolin kariermu');
        $response->assertSee('bersama kami');
        $response->assertSee('sm:whitespace-nowrap', false);
        $response->assertSee('font-space font-extrabold', false);
        $response->assertSee('/images/hero-jebolin-cutout.png', false);
        $response->assertSee('Cara Jebolin menaikkan skormu');
        $response->assertDontSee('4 langkah terukur');
        $response->assertSee('Pilih Karier &amp; Formasi', false);
        $response->assertSee('Kerjakan Tryout');
        $response->assertSee('Cek Peringkat');
        $response->assertSee('Ngulik Soal');
        $response->assertDontSee('Rincian paket');
        $response->assertDontSee('Standar baru persiapan seleksi');
        $response->assertDontSee('Jebolin vs Tryout Biasa');
        $response->assertSee('lg:grid-cols-6', false);
        $response->assertSee('Jadilah peserta pertama yang berbagi ulasan');
        $response->assertSee('Yuk Intip Materi Tahun 2024 dan 2026');
        $response->assertSee('Fibonacci');
        $response->assertSee(route('materi'), false);
        $response->assertSee('Siap uji kemampuanmu di 3 level gratis?');

        $this->get('/preview-logo')->assertNotFound();

        $materi = $this->get('/materi');
        $materi->assertOk();
        $materi->assertSee('Yuk Intip Materi Tahun 2024 dan 2026');
        $materi->assertSee('65');
        $materi->assertSee('80');
        $materi->assertSee('166');
        $materi->assertSee('Deret Aritmatika');
        $materi->assertSee('Deret Geometri');
        $materi->assertSee('Deret Bertingkat');
        $materi->assertSee('Deret Fibonacci');
        $materi->assertSee('Penalaran Induktif');
        $materi->assertSee('Penalaran Matriks');
        $materi->assertSee('Perbandingan 2024 vs 2026');
    }

    public function test_navbar_publik_tanpa_dashboard_dan_saldo_saat_login_serta_auth_card_minimalis(): void
    {
        $peserta = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'is_active' => true,
        ]);
        $beranda = $this->actingAs($peserta)->get('/');
        $beranda->assertOk();
        $beranda->assertDontSee('Rp25.000');
        $beranda->assertDontSee('Dashboard');
        $beranda->assertDontSee('Keluar');
        $beranda->assertSee('Masuk');

        auth()->logout();

        $masuk = $this->get('/masuk');
        $masuk->assertOk();
        $masuk->assertSee('Kembali ke Beranda');
        $masuk->assertDontSee('demo@jebolin.com');
        $masuk->assertDontSee('Coba cepat');
        $masuk->assertDontSee('<header', false);
        $masuk->assertDontSee('<footer', false);

        $daftar = $this->get('/daftar');
        $daftar->assertOk();
        $daftar->assertSee('Kembali ke Beranda');
        $daftar->assertDontSee('<header', false);
        $daftar->assertDontSee('<footer', false);
    }

    public function test_standar_baru_pindah_ke_jebolin_asn_dan_dashboard_gaya_kwarda(): void
    {
        $adminIt = User::where('email', 'admin.it@jebolin.com')->firstOrFail();
        $kunciService = app(KunciHalamanService::class);
        $kunciService->ubahStatus('jalur_cpns', false, null, $adminIt, '127.0.0.1');
        $kunciService->ubahStatus('jalur_bumn', false, null, $adminIt, '127.0.0.1');

        $asn = $this->get('/cpns');
        $asn->assertOk();
        $asn->assertSee('Standar baru persiapan seleksi');
        $asn->assertSee('Penalaran Induktif');
        $asn->assertSee('Alumni kami sudah di mana saja');

        $bumn = $this->get('/bumn');
        $bumn->assertOk();
        $bumn->assertSee('/images/hero-bumn.png', false);

        $this->get('/aksi-nyata')->assertOk()->assertSee('Belum ada catatan kegiatan publik');
        $this->get('/alumni')->assertOk()->assertSee('Ulasan peserta sedang dikumpulkan');
        $this->get('/produk')->assertOk();

        $cpns = JalurUjian::where('slug', 'cpns')->firstOrFail();
        $formasi = FormasiSeleksi::create([
            'jalur_ujian_id' => $cpns->id,
            'kode_eksternal' => 'test-kemenkeu-2026',
            'nama_instansi' => 'Kementerian Keuangan',
            'nama_jabatan' => 'Analis Kebijakan Ahli Pertama',
            'group_pendidikan' => 'S-1/Sarjana',
            'jenjang_kode' => 'D4_S1',
            'kualifikasi_pendidikan' => 'S-1 Ekonomi',
            'lokasi_penempatan' => 'Jakarta Pusat',
            'provinsi' => 'DKI Jakarta',
            'region' => 'Jawa',
            'kuota' => 4,
            'skor_aman_estimasi' => 395,
            'sumber_data' => 'sscasn_2026',
            'is_aktif' => true,
        ]);

        $peserta = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'jalur_fokus_id' => $cpns->id,
            'formasi_pilihan_id' => $formasi->id,
            'jenjang_pendidikan' => 'D-IV / S-1',
            'jurusan' => 'Ekonomi',
            'is_active' => true,
        ]);

        $dashboard = $this->actingAs($peserta)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertDontSee('<html lang="id" class="dark">', false);
        $dashboard->assertSee('w-72', false);
        $dashboard->assertSee('h-[82px]', false);
        $dashboard->assertDontSee('Kembali ke Beranda');
        $dashboard->assertDontSee('Isi Saldo QRIS');
        $dashboard->assertSee('<span>Formasi</span>', false);
        $dashboard->assertSee('Jebolin Assist');
        $dashboard->assertSee('Detail Formasi');
        $dashboard->assertSee('GRATIS 1×');
        $dashboard->assertSee('Tryout SKD Premium HOTS 3');
        $dashboard->assertSee('Beli Sekaligus');
        $dashboard->assertSee('Hapus Filter Profil');
        $dashboard->assertSee('Jenjang Pendidikan');
        $dashboard->assertSee('Ubah Karier');
        $dashboard->assertDontSee('Pilih Karier Kamu');
        $dashboard->assertSee('Passing Grade SKD CPNS 2026');
        $dashboard->assertSee('bg-[#F4F2EC]', false);
        $dashboard->assertSee('Rapor &amp; Analitik', false);
        $dashboard->assertSee('Klinik Evaluasi');
        $dashboard->assertSee('Grafik Sebaran Kuota');
        $dashboard->assertSee('Kementerian Keuangan');

        // Halaman khusus Formasi & Peta 3D Indonesia
        $this->actingAs($peserta)->get(route('peserta.formasi.index'))
            ->assertOk()
            ->assertSee('Target Nilai')
            ->assertSee('Target Nilai 2027')
            ->assertSee('Data Acuan 2024')
            ->assertSee('font-nunito', false)
            ->assertSee('Peta Pelamar Formasi Sama per Provinsi');

        // User baru tanpa jalur_fokus_id melihat onboarding Pilih Karier Kamu
        $userBaru = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'jalur_fokus_id' => null,
            'is_active' => true,
        ]);
        $this->actingAs($userBaru)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pilih Karier Kamu');

        $this->actingAs($peserta)->get(route('peserta.paket.index'))
            ->assertOk()
            ->assertSee('Katalog')
            ->assertSee('Level 1')
            ->assertSee('Tryout SKD Premium HOTS 3');

        $this->actingAs($peserta)->get(route('peserta.riwayat.index'))
            ->assertOk()
            ->assertSee('Rapor &amp; Analitik Performa', false);

        $this->actingAs($peserta)->get(route('akun.keamanan'))
            ->assertOk()
            ->assertSee('Data Pribadi &amp; Akademik', false)
            ->assertSee('Verifikasi Email')
            ->assertSee('Autentikasi Dua Faktor (2FA Gratis)')
            ->assertDontSee('Log Aktivitas Terbaru');
    }
}
