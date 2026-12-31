<?php

namespace Tests\Feature;

use App\Contracts\GoogleOAuthServiceInterface;
use App\DTO\GoogleProfileData;
use App\Enums\RoleSlug;
use App\Enums\StatusSesiUjian;
use App\Jobs\KirimNotifikasiSesiSelesaiJob;
use App\Models\AksesPaketUser;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Models\LaporanSoal;
use App\Models\PaketTryout;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\Formasi\ParserWilayahFormasiService;
use App\Services\Keamanan\TwoFactorDanOtpService;
use Database\Seeders\JebolinAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class KeamananPembayaranDanFiturUpgradeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
    }

    public function test_route_simulasi_google_dan_topup_dihapus_permanen(): void
    {
        $user = User::factory()->create(['role_slug' => RoleSlug::Peserta, 'is_active' => true]);

        $this->get('/auth/google/simulasi')->assertNotFound();
        $this->post('/auth/google/simulasi', ['name' => 'Tes', 'email' => 'tes@example.com'])->assertNotFound();
        $this->actingAs($user)->postJson('/kredit/topup-simulasi', ['paket' => 'intensif'])->assertNotFound();
    }

    public function test_google_oauth_wajibkan_2fa_bila_aktif(): void
    {
        $user = User::create([
            'name' => 'Peserta 2FA',
            'email' => 'peserta2fa@example.com',
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'two_factor_enabled' => true,
            'two_factor_method' => 'totp',
            'two_factor_secret' => 'JBSWY3DPEHPK3PXP',
            'is_active' => true,
        ]);

        $this->mock(GoogleOAuthServiceInterface::class, function ($mock) use ($user): void {
            $mock->shouldReceive('ambilProfilDariCallback')->andReturn(new GoogleProfileData(
                googleId: 'live-google-12345',
                name: $user->name,
                email: $user->email,
                avatarUrl: null,
            ));
        });

        $resp = $this->withSession(['google_oauth_state' => 'state-valid-2fa', 'google_oauth_fokus' => 'cpns'])
            ->get('/auth/google/callback?code=valid-code&state=state-valid-2fa');

        $resp->assertRedirect(route('auth.2fa.form'));
        $this->assertGuest();
        $this->assertSame($user->id, session('2fa_pending_user_id'));
        $this->assertNotNull(session('2fa_pending_expires_at'));
    }

    public function test_hardening_2fa_recovery_codes_reset_sandi_cat_timer_xss_dan_verifikasi_rapor(): void
    {
        // 1. Aktifkan 2FA menghasilkan 8 recovery codes & matikan 2FA wajib current_password
        $user = User::create([
            'name' => 'Peserta Hardening',
            'email' => 'hardening@test.com',
            'password' => Hash::make('Rahasia123!'),
            'role_slug' => RoleSlug::Peserta,
            'jalur_fokus_id' => JalurUjian::where('slug', 'cpns')->value('id'),
            'is_active' => true,
        ]);

        $setup = $this->actingAs($user)->postJson(route('akun.2fa.siapkan'))->assertOk();
        $secret = (string) $setup->json('data.secret');
        $totp = app(TwoFactorDanOtpService::class)->hitungTotpSekarang($secret);

        $aktifResp = $this->actingAs($user)->post(route('akun.2fa.aktifkan'), [
            'metode' => 'totp',
            'kode' => $totp,
        ])->assertRedirect();
        $aktifResp->assertSessionHas('recovery_codes_baru');

        $user->refresh();
        $this->assertCount(8, $user->two_factor_recovery_codes);
        $this->assertNotSame($secret, $user->getRawOriginal('two_factor_secret'));

        // Nonaktifkan tanpa password harus ditolak
        $this->actingAs($user)->delete(route('akun.2fa.nonaktifkan'))->assertSessionHasErrors('current_password');
        $this->assertTrue($user->fresh()->two_factor_enabled);

        // Nonaktifkan dengan password benar berhasil
        $this->actingAs($user)->delete(route('akun.2fa.nonaktifkan'), [
            'current_password' => 'Rahasia123!',
        ])->assertSessionHas('sukses');
        $this->assertFalse($user->fresh()->two_factor_enabled);

        // 2. Halaman legal & lupa sandi tersedia (logout dulu karena /lupa-sandi adalah route guest)
        $this->get(route('legal.privasi'))->assertOk()->assertSee('Kebijakan Privasi');
        $this->get(route('legal.syarat'))->assertOk()->assertSee('Syarat & Ketentuan Layanan');
        auth()->logout();
        $this->get(route('password.request'))->assertOk()->assertSee('Lupa kata sandi');
        $this->post(route('password.email'), ['email' => $user->email])->assertSessionHas('sukses');

        // 3. Simpan jawaban setelah batas_akhir_pada harus ditolak 422
        $paket = PaketTryout::where('slug', 'cpns-gratis-3')->firstOrFail();
        $soal = $paket->daftarSoal()->firstOrFail();
        $sesi = SesiUjian::create([
            'user_id' => $user->id,
            'paket_tryout_id' => $paket->id,
            'status' => StatusSesiUjian::Berjalan,
            'mulai_pada' => now()->subMinutes(20),
            'batas_akhir_pada' => now()->subMinutes(2),
            'skor_maksimal' => 25,
            'integritas_bersih' => true,
            'kode_verifikasi' => 'JBL-TESTQR999',
        ]);

        $this->actingAs($user)->postJson(route('ujian.simpan-jawaban', $sesi), [
            'soal_id' => $soal->id,
            'durasi_detik' => 15,
        ])->assertStatus(422);

        // 4. Sanitasi XSS pada HTML soal
        $soal->update(['pertanyaan_html' => 'Soal <script>alert(1)</script><strong>Penting</strong>']);
        $sesi->update(['batas_akhir_pada' => now()->addMinutes(10)]);
        $tampil = $this->actingAs($user)->get(route('ujian.tampil', $sesi))->assertOk();
        $tampil->assertDontSee('<script>alert(1)</script>', false);

        // 5. Verifikasi publik QR rapor
        $sesi->update(['status' => StatusSesiUjian::Selesai, 'selesai_pada' => now(), 'total_skor' => 20]);
        $this->get(route('verifikasi.rapor', 'JBL-TESTQR999'))
            ->assertOk()
            ->assertSee('TERVERIFIKASI ASLI');
    }

    public function test_command_warm_cache_dan_siap_produksi_berjalan_bersih(): void
    {
        User::factory()->create(['email' => 'demo@jebolin.com', 'role_slug' => RoleSlug::Peserta]);
        $this->artisan('jebolin:siap-produksi --force')->assertExitCode(0);
        $this->assertSame(0, User::where('role_slug', RoleSlug::Peserta)->count());
        $this->artisan('jebolin:warm-cache')->assertExitCode(0);
    }

    public function test_admin_setujui_pembayaran_langsung_membuka_akses_paket_user(): void
    {
        $admin = User::where('email', 'admin.it@jebolin.com')->firstOrFail();
        $peserta = User::create([
            'name' => 'Pembeli Baru',
            'email' => 'pembeli@test.com',
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'jalur_fokus_id' => JalurUjian::where('slug', 'cpns')->value('id'),
            'is_active' => true,
        ]);
        $paket = PaketTryout::where('slug', 'cpns-premium-1')->firstOrFail();

        $trx = TransaksiPembayaran::create([
            'user_id' => $peserta->id,
            'paket_tryout_id' => $paket->id,
            'nomor_invoice' => 'JBL-TEST-001',
            'idempotency_key' => '22222222-2222-2222-2222-222222222222',
            'jenis_item' => 'satuan_paket',
            'nominal_rupiah' => 5123,
            'jumlah_kredit' => 1,
            'provider' => 'qris_emvco',
            'status' => 'menunggu_verifikasi',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.setujui', $trx))
            ->assertSessionHas('sukses');

        $this->assertSame('lunas', $trx->fresh()->status);
        $this->assertTrue(AksesPaketUser::where('user_id', $peserta->id)->where('paket_tryout_id', $paket->id)->exists());

        // Peserta tanpa saldo rupiah kini bisa langsung memulai paket yang sudah dibeli
        $this->actingAs($peserta)
            ->post(route('ujian.mulai', $paket->slug))
            ->assertRedirect();
        $this->assertDatabaseHas('sesi_ujian', [
            'user_id' => $peserta->id,
            'paket_tryout_id' => $paket->id,
            'status' => StatusSesiUjian::Berjalan->value,
        ]);
    }

    public function test_webhook_pembayaran_memverifikasi_hmac_dan_aktifkan_paket(): void
    {
        config(['jebolin.pembayaran.webhook_secret' => 'rahasia-webhook-test']);

        $peserta = User::factory()->create(['role_slug' => RoleSlug::Peserta, 'is_active' => true]);
        $paket = PaketTryout::where('slug', 'cpns-bank-soal-2026')->firstOrFail();

        $trx = TransaksiPembayaran::create([
            'user_id' => $peserta->id,
            'paket_tryout_id' => $paket->id,
            'nomor_invoice' => 'JBL-WH-001',
            'idempotency_key' => '33333333-3333-3333-3333-333333333333',
            'jenis_item' => 'bank_soal',
            'nominal_rupiah' => 15055,
            'jumlah_kredit' => 1,
            'provider' => 'qris_emvco',
            'status' => 'menunggu',
        ]);

        $payload = json_encode([
            'nomor_invoice' => 'JBL-WH-001',
            'status' => 'paid',
            'nominal_rupiah' => 15055,
        ]);

        // Signature palsu harus ditolak 401
        $this->call('POST', '/api/v1/webhook/pembayaran', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_JEBOLIN_SIGNATURE' => 'salah-signature',
        ], $payload)->assertUnauthorized();

        // Signature HMAC valid harus mengaktifkan paket
        $sig = hash_hmac('sha256', $payload, 'rahasia-webhook-test');
        $this->call('POST', '/api/v1/webhook/pembayaran', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_JEBOLIN_SIGNATURE' => $sig,
        ], $payload)->assertOk();

        $this->assertSame('lunas', $trx->fresh()->status);
        $this->assertTrue(AksesPaketUser::where('user_id', $peserta->id)->where('paket_tryout_id', $paket->id)->exists());
    }

    public function test_selesai_ujian_dispatch_queue_dan_passing_grade_proporsional(): void
    {
        Queue::fake();

        $user = User::create([
            'name' => 'Peserta Queue',
            'email' => 'queue@test.com',
            'no_hp' => '081234567892',
            'provinsi_domisili' => 'Aceh',
            'jenjang_pendidikan' => 'Sarjana (S-1)',
            'jurusan' => 'Hukum',
            'email_verified_at' => now(),
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'jalur_fokus_id' => JalurUjian::where('slug', 'cpns')->value('id'),
            'is_active' => true,
        ]);
        $paket = PaketTryout::where('slug', 'cpns-gratis-2')->firstOrFail();

        $this->actingAs($user)->post(route('ujian.mulai', $paket->slug))->assertRedirect();
        $sesi = SesiUjian::where('user_id', $user->id)->where('paket_tryout_id', $paket->id)->firstOrFail();

        $this->actingAs($user)->post(route('ujian.selesai', $sesi))->assertRedirect(route('rapor.tampil', $sesi));

        Queue::assertPushed(KirimNotifikasiSesiSelesaiJob::class, fn (KirimNotifikasiSesiSelesaiJob $j): bool => $j->sesiUjianId === $sesi->id);

        $sesi->refresh();
        $subtes = collect($sesi->rincian_subtes_json)->keyBy('kode');
        // PG resmi proporsional TWK: 65/150 * 5 = 2.17 -> 2 (bukan 60% = 3!)
        $this->assertEquals(2.0, $subtes->get('TWK')['pg']);
        // PG resmi proporsional TKP: 166/225 * 10 = 7.38 -> 7 (bukan 60% = 6!)
        $this->assertEquals(7.0, $subtes->get('TKP')['pg']);
    }

    public function test_laporan_soal_materi_mr_bayu_dan_tryout_akbar_satu_kali(): void
    {
        $user = User::factory()->create(['role_slug' => RoleSlug::Peserta, 'is_active' => true]);
        $admin = User::where('email', 'admin.it@jebolin.com')->firstOrFail();
        $soal = Soal::firstOrFail();

        // Lapor soal
        $this->actingAs($user)
            ->postJson(route('soal.lapor', $soal), [
                'kategori' => 'kunci_salah',
                'catatan' => 'Menurut pasal terbaru, pilihan lain lebih akurat.',
            ])
            ->assertOk();

        $this->assertDatabaseHas('laporan_soal', ['user_id' => $user->id, 'soal_id' => $soal->id, 'status' => 'menunggu']);

        $laporan = LaporanSoal::firstOrFail();
        $this->actingAs($admin)->get(route('admin.laporan-soal'))->assertOk()->assertSee('Menurut pasal terbaru');
        $this->actingAs($admin)->patch(route('admin.laporan-soal.tindak', $laporan), [
            'status' => 'selesai',
            'catatan_admin' => 'Sudah dicek tim konten.',
        ])->assertRedirect();
        $this->assertSame('selesai', $laporan->fresh()->status);

        // Halaman Materi & Video Mr. Bayu Edutech
        $this->actingAs($user)->get(route('peserta.materi.index'))
            ->assertOk()
            ->assertSee('Mr. Bayu Edutech')
            ->assertSee('Bank Soal SKD 2026');

        // Tryout Akbar 1x ikut
        $akbar = PaketTryout::where('slug', 'cpns-tryout-akbar-2026')->firstOrFail();
        AksesPaketUser::create([
            'user_id' => $user->id,
            'paket_tryout_id' => $akbar->id,
            'sumber' => 'tryout_akbar',
            'aktif_mulai' => now(),
        ]);
        SesiUjian::create([
            'user_id' => $user->id,
            'paket_tryout_id' => $akbar->id,
            'status' => StatusSesiUjian::Selesai,
            'mulai_pada' => now()->subHour(),
            'batas_akhir_pada' => now()->subMinutes(30),
            'selesai_pada' => now()->subMinutes(35),
            'total_skor' => 20,
            'skor_maksimal' => 25,
            'integritas_bersih' => true,
        ]);

        $this->actingAs($user)
            ->post(route('ujian.mulai', $akbar->slug))
            ->assertSessionHas('galat');
    }

    public function test_parser_wilayah_dan_filter_api_formasi_geografis(): void
    {
        $parser = app(ParserWilayahFormasiService::class);
        $aceh = $parser->parse('Kantor Wilayah Banda Aceh | Aceh');
        $this->assertSame('Aceh', $aceh['provinsi']);
        $this->assertSame('Sumatera', $aceh['region']);

        $kaltim = $parser->parse('KPPG Kelas II Penajam Paser Utara');
        $this->assertSame('Kalimantan Timur', $kaltim['provinsi']);
        $this->assertSame('Kalimantan', $kaltim['region']);

        $cpnsId = JalurUjian::where('slug', 'cpns')->value('id');
        FormasiSeleksi::create([
            'jalur_ujian_id' => $cpnsId,
            'kode_eksternal' => 'test-aceh-analis',
            'nama_instansi' => 'Pemerintah Provinsi Aceh',
            'nama_jabatan' => 'Analis SDM Aparatur',
            'jenjang_kode' => 'D4_S1',
            'kualifikasi_pendidikan' => 'S-1 Administrasi Publik',
            'lokasi_penempatan' => 'Banda Aceh',
            'provinsi' => 'Aceh',
            'region' => 'Sumatera',
            'kuota' => 6,
            'skor_aman_estimasi' => 385,
            'sumber_data' => 'sscasn_2026',
            'is_aktif' => true,
        ]);

        $this->getJson('/api/v1/formasi?jalur=cpns&region=Sumatera&provinsi=Aceh')
            ->assertOk()
            ->assertJsonFragment(['provinsi' => 'Aceh', 'region' => 'Sumatera']);

        $this->getJson('/api/v1/formasi/sebaran?jalur=cpns')
            ->assertOk()
            ->assertJsonStructure(['data' => ['top_instansi', 'jenjang', 'wilayah', 'provinsi']]);
    }
}
