<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Enums\StatusSesiUjian;
use App\Models\DompetKredit;
use App\Models\PaketTryout;
use App\Models\SesiUjian;
use App\Models\User;
use Database\Seeders\JebolinAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AlurUjianCatTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
    }

    public function test_daftar_baru_diarahkan_ke_dashboard_dengan_fokus_terpilih(): void
    {
        $response = $this->post(route('daftar.proses'), [
            'name' => 'Budi Santoso',
            'email' => 'budi@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'fokus' => 'cpns',
        ]);

        $response->assertRedirect(route('dashboard'));

        $user = User::where('email', 'budi@example.com')->firstOrFail();
        $this->assertNotNull($user->jalur_fokus_id);
    }

    public function test_paket_gratis_hanya_bisa_diikuti_satu_kali_per_akun(): void
    {
        $user = User::create([
            'name' => 'Peserta Gratis',
            'email' => 'gratis@example.com',
            'no_hp' => '081234567890',
            'provinsi_domisili' => 'Aceh',
            'jenjang_pendidikan' => 'Sarjana (S-1)',
            'jurusan' => 'Teknik Informatika',
            'email_verified_at' => now(),
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'kode_referral' => 'GRATIS01',
            'is_active' => true,
        ]);

        $paket = PaketTryout::where('slug', 'cpns-gratis-1')->firstOrFail();

        $this->actingAs($user)->post(route('ujian.mulai', $paket->slug))->assertRedirect();
        $sesi = SesiUjian::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user)->post(route('ujian.selesai', $sesi))->assertRedirect(route('rapor.tampil', $sesi));

        // Coba mulai lagi paket gratis yang sama -> ditolak dengan pesan galat
        $this->actingAs($user)
            ->post(route('ujian.mulai', $paket->slug))
            ->assertRedirect()
            ->assertSessionHas('galat');
    }

    public function test_paket_berbayar_rp5000_menolak_saldo_kurang_dan_memotong_saat_cukup(): void
    {
        $user = User::create([
            'name' => 'Peserta Premium',
            'email' => 'premium@example.com',
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'kode_referral' => 'PREM0001',
            'is_active' => true,
        ]);

        $paket = PaketTryout::where('slug', 'cpns-premium-1')->firstOrFail();

        // Route simulasi sudah dihapus permanen
        $this->actingAs($user)->postJson('/kredit/topup-simulasi', ['paket' => 'satuan'])->assertNotFound();

        // Saldo masih 0 -> ditolak
        $this->actingAs($user)
            ->post(route('ujian.mulai', $paket->slug))
            ->assertSessionHas('galat');

        DompetKredit::create([
            'user_id' => $user->id,
            'saldo_kredit' => 0,
            'saldo_rupiah' => 5000,
            'diperbarui_pada' => now(),
        ]);

        // Mulai paket Rp5.000 -> saldo menjadi 0
        $this->actingAs($user)->post(route('ujian.mulai', $paket->slug))->assertRedirect();
        $dompet = DompetKredit::where('user_id', $user->id)->firstOrFail();
        $this->assertSame(0, $dompet->saldo_rupiah);
    }

    public function test_tiga_pelanggaran_pindah_tab_otomatis_mengumpulkan_ujian(): void
    {
        $user = User::create([
            'name' => 'Peserta Lockdown',
            'email' => 'lockdown@example.com',
            'no_hp' => '081234567891',
            'provinsi_domisili' => 'Aceh',
            'jenjang_pendidikan' => 'Sarjana (S-1)',
            'jurusan' => 'Akuntansi',
            'email_verified_at' => now(),
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'kode_referral' => 'LOCK0001',
            'is_active' => true,
        ]);

        $userLain = User::create([
            'name' => 'Peserta Lain',
            'email' => 'lain@example.com',
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'kode_referral' => 'LAIN0001',
            'is_active' => true,
        ]);

        $paket = PaketTryout::where('slug', 'cpns-gratis-2')->firstOrFail();
        $this->actingAs($user)->post(route('ujian.mulai', $paket->slug))->assertRedirect();
        $sesi = SesiUjian::where('user_id', $user->id)->firstOrFail();

        // Anti-bocor kunci, anti-IDOR & elemen layout CAT BKN
        $this->actingAs($user)->get(route('ujian.tampil', $sesi))
            ->assertOk()
            ->assertSee('Simpan dan Lanjutkan')
            ->assertSee('Lewatkan Soal Ini')
            ->assertSee('Soal Dijawab')
            ->assertSee('Belum Dijawab')
            ->assertDontSee('is_benar')
            ->assertDontSee('Pasal 24C ayat (1)');

        $this->actingAs($userLain)->get(route('ujian.tampil', $sesi))->assertForbidden();

        // Pelanggaran 1 & 2
        $this->actingAs($user)->postJson(route('ujian.pelanggaran', $sesi), [
            'jenis' => 'pindah_tab',
            'keterangan' => 'Pindah tab pertama',
        ])->assertOk()->assertJson(['jumlah_pelanggaran' => 1, 'auto_selesai' => false]);

        $this->actingAs($user)->postJson(route('ujian.pelanggaran', $sesi), [
            'jenis' => 'keluar_fullscreen',
            'keterangan' => 'Keluar fullscreen',
        ])->assertOk()->assertJson(['jumlah_pelanggaran' => 2, 'auto_selesai' => false]);

        // Pelanggaran ke-3 -> otomatis selesai
        $this->actingAs($user)->postJson(route('ujian.pelanggaran', $sesi), [
            'jenis' => 'pindah_tab',
            'keterangan' => 'Pindah tab ketiga',
        ])->assertOk()->assertJson(['jumlah_pelanggaran' => 3, 'auto_selesai' => true]);

        $sesi->refresh();
        $this->assertSame(StatusSesiUjian::Selesai, $sesi->status);
        $this->assertFalse($sesi->integritas_bersih);
        $this->assertSame('pelanggaran_batas', $sesi->alasan_selesai);
    }
}
