<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Enums\StatusSesiUjian;
use App\Mail\KodeVerifikasiEmailMail;
use App\Mail\NotifikasiPeringkatTurunMail;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Models\PaketTryout;
use App\Models\SesiUjian;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\Keamanan\TwoFactorDanOtpService;
use App\Services\Notifikasi\NotifikasiPeringkatService;
use App\Services\Pembayaran\QrisGeneratorService;
use Database\Seeders\JebolinAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class KeamananDanPembayaranRealTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
    }

    public function test_qris_emvco_dinamis_dan_endpoint_pembayaran_anti_idor(): void
    {
        config([
            'jebolin.pembayaran.qris_static_payload' => '00020101021126570011ID.DANA.WWW011893600915300000000102091234567890303UMI51440014ID.CO.QRIS.WWW0215ID10260000000010303UMI5204829953033605802ID5924PT JEBOLIN EDUKASI INDO6010BANDA ACEH6105231116304',
        ]);

        $service = app(QrisGeneratorService::class);
        $payload = $service->buatDynamicQris(5123);

        $this->assertStringContainsString('010212', $payload);
        $this->assertStringContainsString('54045123', $payload);
        $prefix = substr($payload, 0, -4);
        $crc = substr($payload, -4);
        $this->assertSame($service->hitungCrc16($prefix), $crc);

        // Tanpa payload env, service tidak mengembalikan QRIS fiktif
        config(['jebolin.pembayaran.qris_static_payload' => '']);
        $this->assertSame('', $service->buatDynamicQris(5123));
        config([
            'jebolin.pembayaran.qris_static_payload' => '00020101021126570011ID.DANA.WWW011893600915300000000102091234567890303UMI51440014ID.CO.QRIS.WWW0215ID10260000000010303UMI5204829953033605802ID5924PT JEBOLIN EDUKASI INDO6010BANDA ACEH6105231116304',
        ]);

        $userA = User::factory()->create(['role_slug' => RoleSlug::Peserta, 'is_active' => true]);
        $userB = User::factory()->create(['role_slug' => RoleSlug::Peserta, 'is_active' => true]);

        $resp = $this->actingAs($userA)->postJson(route('pembayaran.buat-invoice'), [
            'mode' => 'semua',
            'metode' => 'qris',
        ]);
        $resp->assertOk()->assertJson(['success' => true]);
        $trxId = $resp->json('data.id');
        $this->assertStringContainsString('010212', $resp->json('data.payload_qris'));
        $this->assertDatabaseHas('transaksi_pembayaran', ['id' => $trxId, 'user_id' => $userA->id]);

        // Anti-IDOR: user B tidak boleh mengkonfirmasi transaksi user A
        $this->actingAs($userB)->postJson(route('pembayaran.konfirmasi', $trxId))
            ->assertForbidden();

        // User A berhasil konfirmasi
        $this->actingAs($userA)->postJson(route('pembayaran.konfirmasi', $trxId))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->assertSame('menunggu_verifikasi', TransaksiPembayaran::findOrFail($trxId)->status);
    }

    public function test_verifikasi_email_otp_dan_2fa_totp_real(): void
    {
        Mail::fake();
        $user = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'is_active' => true,
            'email_verified_at' => null,
            'password' => bcrypt('Rahasia2026!'),
        ]);

        // Kirim OTP email & verifikasi
        $otpService = app(TwoFactorDanOtpService::class);
        $kode = $otpService->kirimOtpEmail($user, 'verifikasi_email');
        Mail::assertSent(KodeVerifikasiEmailMail::class, fn ($m) => $m->hasTo($user->email));

        $this->actingAs($user)->post(route('akun.email.verifikasi'), ['kode' => $kode])
            ->assertSessionHas('sukses');
        $this->assertNotNull($user->fresh()->email_verified_at);

        // Setup & aktifkan 2FA TOTP RFC 6238
        $setup = $this->actingAs($user)->postJson(route('akun.2fa.siapkan'))->assertOk();
        $secret = $setup->json('data.secret');
        $kodeTotp = $otpService->hitungTotpSekarang($secret);

        $this->actingAs($user)->post(route('akun.2fa.aktifkan'), [
            'metode' => 'totp',
            'kode' => $kodeTotp,
        ])->assertSessionHas('sukses');

        $this->assertTrue($user->fresh()->two_factor_enabled);

        // Login memicu halaman tantangan 2FA
        auth()->logout();
        $this->post(route('masuk.proses'), [
            'email' => $user->email,
            'password' => 'Rahasia2026!',
        ])->assertRedirect(route('auth.2fa.form'));

        $this->assertGuest();

        $this->post(route('auth.2fa.verifikasi'), ['kode' => $kodeTotp])
            ->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_notifikasi_email_peringkat_turun_dan_log_admin_kwarda_dan_sebaran_api(): void
    {
        Mail::fake();
        $cpns = JalurUjian::where('slug', 'cpns')->firstOrFail();
        $formasi = FormasiSeleksi::create([
            'jalur_ujian_id' => $cpns->id,
            'kode_eksternal' => 'test-notif-2026',
            'nama_instansi' => 'Kementerian Keuangan',
            'nama_jabatan' => 'Analis Kebijakan Ahli Pertama',
            'jenjang_kode' => 'D4_S1',
            'kualifikasi_pendidikan' => 'S-1 Ekonomi',
            'lokasi_penempatan' => 'Jakarta Pusat',
            'kuota' => 4,
            'skor_aman_estimasi' => 395,
            'sumber_data' => 'sscasn_2026',
            'is_aktif' => true,
        ]);
        $paket = PaketTryout::where('slug', 'cpns-gratis-1')->firstOrFail();

        $pesertaLama = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'is_active' => true,
            'email_verified_at' => now(),
            'notif_peringkat_turun' => true,
            'formasi_pilihan_id' => $formasi->id,
        ]);
        $pesertaBaru = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'is_active' => true,
            'email_verified_at' => now(),
            'notif_hasil_tryout' => true,
            'formasi_pilihan_id' => $formasi->id,
        ]);

        SesiUjian::create([
            'user_id' => $pesertaLama->id,
            'paket_tryout_id' => $paket->id,
            'formasi_seleksi_id' => $formasi->id,
            'status' => StatusSesiUjian::Selesai,
            'mulai_pada' => now()->subHour(),
            'batas_akhir_pada' => now()->subMinutes(30),
            'selesai_pada' => now()->subMinutes(40),
            'total_skor' => 18,
            'skor_maksimal' => 25,
            'integritas_bersih' => true,
        ]);

        $sesiBaru = SesiUjian::create([
            'user_id' => $pesertaBaru->id,
            'paket_tryout_id' => $paket->id,
            'formasi_seleksi_id' => $formasi->id,
            'status' => StatusSesiUjian::Selesai,
            'mulai_pada' => now()->subMinutes(20),
            'batas_akhir_pada' => now(),
            'selesai_pada' => now(),
            'total_skor' => 24,
            'skor_maksimal' => 25,
            'integritas_bersih' => true,
        ]);

        app(NotifikasiPeringkatService::class)->prosesSetelahSesiSelesai($sesiBaru);
        Mail::assertSent(NotifikasiPeringkatTurunMail::class, fn ($m) => $m->hasTo($pesertaLama->email));

        // Log aktivitas hanya untuk Admin IT
        $admin = User::where('email', 'admin.it@jebolin.com')->firstOrFail();
        $this->actingAs($pesertaBaru)->get(route('admin.log'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.log'))
            ->assertOk()
            ->assertSee('Log Aktivitas Sistem')
            ->assertSee('Umum')
            ->assertSee('Berhasil')
            ->assertSee('Error');

        // Sebaran API
        $this->getJson('/api/v1/formasi/sebaran?jalur=cpns')
            ->assertOk()
            ->assertJsonStructure(['success', 'data' => ['top_instansi', 'jenjang']]);
    }
}
