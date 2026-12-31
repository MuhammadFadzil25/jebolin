<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\BukuKesalahan;
use App\Models\PaketTryout;
use App\Models\SesiUjian;
use App\Models\User;
use Database\Seeders\JebolinAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class GoogleAuthDanBukuKesalahanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
    }

    public function test_route_google_simulasi_dihapus_dan_oauth_tanpa_kredensial_kembali_aman(): void
    {
        config([
            'jebolin.google_oauth.client_id' => '',
            'jebolin.google_oauth.client_secret' => '',
        ]);

        $this->get('/auth/google/simulasi')->assertNotFound();
        $this->post('/auth/google/simulasi', [
            'name' => 'Test',
            'email' => 'test@example.com',
        ])->assertNotFound();

        $this->get(route('auth.google', ['fokus' => 'cpns']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('galat');
    }

    public function test_alur_rombak_habis_bagian_yang_salah_menandai_sudah_dikuasai(): void
    {
        $user = User::create([
            'name' => 'Peserta Rombak',
            'email' => 'rombak@example.com',
            'no_hp' => '081234567890',
            'provinsi_domisili' => 'Aceh',
            'jenjang_pendidikan' => 'Sarjana (S-1)',
            'jurusan' => 'Teknik Informatika',
            'email_verified_at' => now(),
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'kode_referral' => 'ROMBAK01',
            'is_active' => true,
        ]);

        $paket = PaketTryout::where('slug', 'cpns-gratis-1')->firstOrFail();
        $this->actingAs($user)->post(route('ujian.mulai', $paket->slug))->assertRedirect();
        $sesi = SesiUjian::where('user_id', $user->id)->firstOrFail();

        // Kumpulkan tanpa menjawab agar semua 5 soal masuk ke Buku Kesalahan
        $this->actingAs($user)->post(route('ujian.selesai', $sesi))->assertRedirect(route('rapor.tampil', $sesi));
        $this->assertSame(5, BukuKesalahan::where('user_id', $user->id)->where('sudah_dikuasai', false)->count());

        // Buka halaman Klinik Evaluasi dan mulai Auto-Drill gratis
        $this->actingAs($user)->get(route('klinik-evaluasi.index'))
            ->assertOk()
            ->assertSee('Klinik Evaluasi');

        $this->actingAs($user)->post(route('buku-kesalahan.rombak'))->assertRedirect();

        $sesiDrill = SesiUjian::where('user_id', $user->id)->latest('id')->firstOrFail();
        $this->assertNotSame($sesi->id, $sesiDrill->id);

        // Jawab benar 1 soal lalu selesaikan -> 1 soal otomatis ditandai sudah_dikuasai
        $soal = $sesiDrill->paketTryout->daftarSoal()->with('opsiJawaban')->firstOrFail();
        $opsiBenar = $soal->opsiJawaban->firstWhere('is_benar', true);

        $this->actingAs($user)->postJson(route('ujian.simpan-jawaban', $sesiDrill), [
            'soal_id' => $soal->id,
            'opsi_id' => $opsiBenar->id,
            'ditandai_ragu' => false,
            'durasi_detik' => 20,
        ])->assertOk();

        $this->actingAs($user)->post(route('ujian.selesai', $sesiDrill))->assertRedirect(route('rapor.tampil', $sesiDrill));

        $this->assertTrue(
            BukuKesalahan::where('user_id', $user->id)
                ->where('soal_id', $soal->id)
                ->value('sudah_dikuasai')
        );
    }
}
