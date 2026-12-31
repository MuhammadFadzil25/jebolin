<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Models\PaketTryout;
use App\Models\TopikMateri;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use Database\Seeders\AlumniLokalSeeder;
use Database\Seeders\JebolinAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UpgradeGelombangSatuDuaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
    }

    public function test_rapor_analitik_berjalan_lancar_dan_tidak_error_redis_collection(): void
    {
        $cpns = JalurUjian::where('slug', 'cpns')->firstOrFail();
        FormasiSeleksi::create([
            'jalur_ujian_id' => $cpns->id,
            'kode_eksternal' => 'TEST-INST-1',
            'nama_instansi' => 'Kementerian Keuangan',
            'nama_jabatan' => 'Analis Anggaran',
            'kualifikasi_pendidikan' => 'S-1 Akuntansi',
            'lokasi_penempatan' => 'Jakarta',
            'provinsi' => 'DKI Jakarta',
            'region' => 'Jawa',
            'kuota' => 10,
            'sumber_data' => 'sscasn_2026',
            'is_aktif' => true,
        ]);

        $user = $this->buatPesertaLengkap('rapor.ok@example.com');

        $this->actingAs($user)->get(route('peserta.riwayat.index'))
            ->assertOk()
            ->assertSee('Sebaran Kuota Terbesar SSCASN 2026')
            ->assertSee('Kementerian Keuangan');
    }

    public function test_gate_ujian_gratis_memblokir_profil_belum_lengkap_atau_email_belum_verifikasi(): void
    {
        $userBelumLengkap = User::create([
            'name' => 'Belum Lengkap',
            'email' => 'belum@example.com',
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'is_active' => true,
        ]);

        $paketGratis = PaketTryout::where('slug', 'cpns-gratis-1')->firstOrFail();

        $this->actingAs($userBelumLengkap)
            ->post(route('ujian.mulai', $paketGratis->slug))
            ->assertRedirect(route('akun.keamanan'))
            ->assertSessionHas('galat');

        $userLengkap = $this->buatPesertaLengkap('lengkap.ok@example.com');
        $this->actingAs($userLengkap)
            ->post(route('ujian.mulai', $paketGratis->slug))
            ->assertRedirect();
    }

    public function test_halaman_publik_seo_cek_formasi_dan_kalkulator_aktif(): void
    {
        $this->get(route('publik.cek-formasi'))
            ->assertOk()
            ->assertSee('Cek Formasi CPNS')
            ->assertSee('application/ld+json', false)
            ->assertSee('og:title', false);

        $this->get(route('kalkulator.skd-skb'))
            ->assertOk()
            ->assertSee('Kalkulator Integrasi SKD (40%) + SKB (60%)')
            ->assertSee('application/ld+json', false);

        $this->get(route('seo.sitemap'))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('/cek-formasi')
            ->assertSee('/kalkulator-skd-skb');

        $this->get(route('seo.robots'))
            ->assertOk()
            ->assertSee('Sitemap:')
            ->assertSee('Disallow: /admin/');
    }

    public function test_api_formasi_eksklusif_komparator_dan_sebaran_38_provinsi_peserta(): void
    {
        $cpns = JalurUjian::where('slug', 'cpns')->firstOrFail();
        $f1 = FormasiSeleksi::create([
            'jalur_ujian_id' => $cpns->id,
            'kode_eksternal' => 'EKS-1',
            'nama_instansi' => 'Badan Pemeriksa Keuangan',
            'nama_jabatan' => 'Pemeriksa Ahli Pertama',
            'kualifikasi_pendidikan' => 'S-1 Akuntansi',
            'lokasi_penempatan' => 'Aceh',
            'provinsi' => 'Aceh',
            'region' => 'Sumatera',
            'kuota' => 4,
            'sumber_data' => 'sscasn_2026',
            'is_aktif' => true,
        ]);
        $f2 = FormasiSeleksi::create([
            'jalur_ujian_id' => $cpns->id,
            'kode_eksternal' => 'RAMAI-1',
            'nama_instansi' => 'Kementerian Agama',
            'nama_jabatan' => 'Analis Kebijakan',
            'kualifikasi_pendidikan' => 'S-1 Hukum, S-1 Ekonomi, S-1 Manajemen, S-1 Akuntansi, S-1 Administrasi',
            'lokasi_penempatan' => 'Sumatera Utara',
            'provinsi' => 'Sumatera Utara',
            'region' => 'Sumatera',
            'kuota' => 2,
            'sumber_data' => 'sscasn_2026',
            'is_aktif' => true,
        ]);

        $userAceh = $this->buatPesertaLengkap('aceh@example.com');
        $userAceh->update(['jalur_fokus_id' => $cpns->id, 'provinsi_domisili' => 'Aceh']);

        $eksklusif = $this->getJson('/api/v1/formasi?jalur=cpns&include_meta=0&eksklusif_jurusan=1')->assertOk();
        $this->assertSame(['EKS-1'], collect($eksklusif->json('data'))->pluck('formasi_id')->all());

        $banding = $this->getJson("/api/v1/formasi/bandingkan?ids={$f1->id},{$f2->id}")->assertOk();
        $this->assertCount(2, $banding->json('data'));
        $this->assertNotNull($banding->json('data.0.ambang_aman_2024.ambang_aman'));

        $sebaran = $this->getJson('/api/v1/formasi/sebaran?jalur=cpns')->assertOk();
        $acehRow = collect($sebaran->json('data.provinsi'))->firstWhere('provinsi', 'Aceh');
        $this->assertNotNull($acehRow);
        $this->assertSame(1, $acehRow['jumlah_peserta']);
    }

    public function test_polling_status_pembayaran_terlindungi_anti_idor(): void
    {
        $pemilik = $this->buatPesertaLengkap('pemilik@example.com');
        $lain = $this->buatPesertaLengkap('lain@example.com');

        $trx = TransaksiPembayaran::create([
            'user_id' => $pemilik->id,
            'nomor_invoice' => 'JBL-TEST-POLL1',
            'idempotency_key' => 'test-poll-uuid-1',
            'jenis_item' => 'satuan_paket',
            'nominal_rupiah' => 5123,
            'jumlah_kredit' => 1,
            'provider' => 'qris_emvco',
            'status' => 'menunggu',
        ]);

        $this->actingAs($lain)->getJson(route('pembayaran.status', $trx))->assertForbidden();
        $this->actingAs($pemilik)->getJson(route('pembayaran.status', $trx))
            ->assertOk()
            ->assertJsonPath('data.status', 'menunggu')
            ->assertJsonPath('data.is_lunas', false);

        $trx->update(['status' => 'lunas']);
        $this->actingAs($pemilik)->getJson(route('pembayaran.status', $trx))
            ->assertOk()
            ->assertJsonPath('data.is_lunas', true);
    }

    public function test_mini_lms_materi_kuis_harian_dan_seeder_4_alumni_per_jalur(): void
    {
        $this->seed(AlumniLokalSeeder::class);
        $this->assertDatabaseCount('ulasan_alumni', 20);

        $user = $this->buatPesertaLengkap('lms@example.com');
        $this->actingAs($user)->get(route('peserta.materi.index'))
            ->assertOk()
            ->assertSee('Modul Pembelajaran (LMS) per Sub-Materi');

        $topik = TopikMateri::first();
        if ($topik) {
            $this->actingAs($user)->post(route('peserta.materi.latihan', $topik))->assertRedirect();
        }

        $this->actingAs($user)->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Jebolin Assist')
            ->assertSee('Ambang Aman Formasi');

        $this->actingAs($user)->get(route('peserta.formasi.index'))
            ->assertOk()
            ->assertSee('Peta 3D Indonesia');

        $this->artisan('jebolin:kirim-kuis-harian --dry-run')->assertExitCode(0);
    }

    private function buatPesertaLengkap(string $email): User
    {
        return User::create([
            'name' => 'Fadzil Test',
            'email' => $email,
            'no_hp' => '081234567890',
            'provinsi_domisili' => 'Aceh',
            'jenjang_pendidikan' => 'Sarjana (S-1)',
            'jurusan' => 'Teknik Informatika',
            'email_verified_at' => now(),
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'jalur_fokus_id' => JalurUjian::where('slug', 'cpns')->value('id'),
            'kode_referral' => strtoupper(substr(md5($email), 0, 8)),
            'is_active' => true,
        ]);
    }
}
