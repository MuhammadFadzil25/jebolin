<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\LogAktivitas;
use App\Models\User;
use Database\Seeders\JebolinAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class KeamananRoleDanAksesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
    }

    public function test_tamu_tidak_dapat_mengakses_route_terproteksi(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->get(route('peserta.paket.index'))->assertRedirect(route('login'));
        $this->get(route('peserta.riwayat.index'))->assertRedirect(route('login'));
        $this->get(route('buku-kesalahan.index'))->assertRedirect(route('login'));
        $this->get(route('akun.keamanan'))->assertRedirect(route('login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_pembatasan_role_ketat_antara_peserta_tim_konten_dan_admin_it(): void
    {
        $peserta = User::factory()->create(['role_slug' => RoleSlug::Peserta, 'is_active' => true]);
        $admin = User::where('email', 'admin.it@jebolin.com')->firstOrFail();
        $timKonten = User::create([
            'name' => 'Editor Konten',
            'email' => 'konten@jebolin.test',
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::TimKonten,
            'kode_referral' => 'KONTEN01',
            'is_active' => true,
        ]);

        // Peserta tidak bisa akses panel admin maupun ubah status akun
        $this->actingAs($peserta)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($peserta)->patch(route('admin.akun.status', $admin))->assertForbidden();

        // Admin IT tidak bisa masuk workspace peserta, tapi bisa masuk /admin/dashboard
        $this->actingAs($admin)->get(route('dashboard'))->assertForbidden();
        $this->actingAs($admin)->get(route('peserta.paket.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('peserta.riwayat.index'))->assertForbidden();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk();
        // Pengguna yang sudah login mengunjungi /masuk langsung diarahkan ke dashboard sesuai rolenya
        $this->actingAs($peserta)->get(route('login'))->assertRedirect(route('dashboard'));
        $this->actingAs($admin)->get(route('login'))->assertRedirect(route('admin.dashboard'));
        $this->actingAs($admin)->patch(route('admin.akun.status', $peserta))->assertRedirect();
        $this->assertFalse($peserta->fresh()->is_active);

        // Tim Konten bisa buka panel admin, tetapi tidak bisa mengubah status akun (khusus admin_it)
        $this->actingAs($timKonten)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($timKonten)->patch(route('admin.akun.status', $admin))->assertForbidden();
    }

    public function test_akun_nonaktif_ditolak_saat_login_dan_dikeluarkan_saat_aktif(): void
    {
        $user = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'password' => Hash::make('Jebolin2026!'),
            'is_active' => false,
        ]);

        $this->post(route('masuk.proses'), [
            'email' => $user->email,
            'password' => 'Jebolin2026!',
        ])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_keamanan_akun_ganti_sandi_mencatat_audit_dan_header_keamanan_aktif(): void
    {
        $user = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'password' => Hash::make('Jebolin2026!'),
            'is_active' => true,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard'));
        $response->assertOk();
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));

        // Salah sandi lama -> ditolak
        $this->actingAs($user)->put(route('akun.sandi'), [
            'current_password' => 'SalahTotal123!',
            'password' => 'SandiBaru2026!',
            'password_confirmation' => 'SandiBaru2026!',
        ])->assertSessionHasErrors('current_password');

        // Benar sandi lama -> diperbarui & tercatat di log_aktivitas
        $this->actingAs($user)->put(route('akun.sandi'), [
            'current_password' => 'Jebolin2026!',
            'password' => 'SandiBaru2026!',
            'password_confirmation' => 'SandiBaru2026!',
        ])->assertSessionHas('sukses');

        $this->assertTrue(Hash::check('SandiBaru2026!', $user->fresh()->password));
        $this->assertTrue(
            LogAktivitas::where('actor_id', $user->id)
                ->where('aksi', 'akun_ganti_sandi')
                ->exists()
        );
    }

    public function test_peserta_dapat_simpan_karier_dan_perbarui_profil_dengan_pembatasan_role(): void
    {
        $peserta = User::factory()->create(['role_slug' => RoleSlug::Peserta, 'is_active' => true]);
        $admin = User::where('email', 'admin.it@jebolin.com')->firstOrFail();

        $this->actingAs($admin)->post(route('dashboard.karier'), ['jalur_slug' => 'bumn'])->assertForbidden();

        $this->actingAs($peserta)->post(route('dashboard.karier'), ['jalur_slug' => 'bumn'])
            ->assertRedirect(route('dashboard'));
        $this->assertSame('bumn', $peserta->fresh()->jalurFokus?->slug);

        $this->actingAs($peserta)->put(route('akun.profil.update'), ['name' => 'Martha Putri ASN'])
            ->assertSessionHas('sukses');
        $this->assertSame('Martha Putri ASN', $peserta->fresh()->name);
        $this->assertTrue(
            LogAktivitas::where('actor_id', $peserta->id)
                ->where('aksi', 'akun_perbarui_profil')
                ->exists()
        );
    }

    public function test_api_error_mengembalikan_envelope_json_standar(): void
    {
        $this->getJson('/api/v1/endpoint-tidak-ada')
            ->assertNotFound()
            ->assertJsonStructure(['success', 'message', 'data', 'errors'])
            ->assertJson(['success' => false, 'data' => null]);
    }
}
