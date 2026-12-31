<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Models\LogAktivitas;
use App\Models\User;
use Database\Seeders\JebolinAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KunciHalamanDanLoginGoogleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
    }

    public function test_default_second_navbar_terkunci_dan_first_navbar_terbuka(): void
    {
        // First Navbar terbuka
        foreach (['/', '/materi', '/cek-formasi', '/alumni', '/aksi-nyata', '/produk'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Akses halaman ini sedang dikunci sementara');
        }

        // Second Navbar terkunci secara default
        foreach (['/cpns', '/bumn', '/pppk', '/kedinasan', '/utbk'] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('noindex, nofollow', false)
                ->assertSee('Kembali ke Beranda');
        }

        $this->get('/cpns')->assertSee('jebolinASN sedang disiapkan');
        $this->get('/bumn')->assertSee('jebolinBUMN sedang disiapkan');
    }

    public function test_admin_it_dapat_membuka_dan_mengunci_halaman_serta_non_admin_it_ditolak(): void
    {
        $adminIt = User::where('email', 'admin.it@jebolin.com')->firstOrFail();
        $adminKonten = User::where('email', 'admin1@jebolin.com')->firstOrFail();
        $peserta = User::factory()->create(['role_slug' => RoleSlug::Peserta, 'is_active' => true]);

        // Non-Admin IT ditolak
        $this->actingAs($peserta)->get(route('admin.kunci-halaman.index'))->assertForbidden();
        $this->actingAs($adminKonten)->get(route('admin.kunci-halaman.index'))->assertForbidden();

        // Admin IT dapat membuka panel dan pratinjau halaman terkunci
        $this->actingAs($adminIt)->get(route('admin.kunci-halaman.index'))
            ->assertOk()
            ->assertSee('Kontrol Akses &amp; Kunci Halaman', false)
            ->assertSee('jebolinASN (CPNS)');

        $this->actingAs($adminIt)->get('/cpns?preview=1')
            ->assertOk()
            ->assertSee('Standar baru persiapan seleksi');

        // Toggle buka jebolinASN
        $this->actingAs($adminIt)
            ->patch(route('admin.kunci-halaman.toggle', 'jalur_cpns'), [
                'terkunci' => '0',
                'pesan_kunci' => 'Segera hadir',
            ])
            ->assertRedirect();

        auth()->logout();
        $this->get('/cpns')
            ->assertOk()
            ->assertSee('Standar baru persiapan seleksi');

        // Toggle kunci Materi
        $this->actingAs($adminIt)
            ->patch(route('admin.kunci-halaman.toggle', 'materi'), [
                'terkunci' => '1',
                'pesan_kunci' => 'Materi sedang maintenance singkat.',
            ])
            ->assertRedirect();

        auth()->logout();
        $this->get('/materi')
            ->assertOk()
            ->assertSee('Materi sedang maintenance singkat.');

        $this->assertTrue(LogAktivitas::where('aksi', 'admin_kunci_halaman')->exists());
    }

    public function test_halaman_login_clean_dan_favicon_logo_jebolin_terpasang(): void
    {
        $masuk = $this->get('/masuk');
        $masuk->assertOk()
            ->assertSee('Masuk dengan Google')
            ->assertSee('Kembali ke Beranda')
            ->assertDontSee('Ujian CAT layar penuh dengan peta persaingan formasi nyata.')
            ->assertDontSee('30.695 formasi SSCASN 2026 terindeks')
            ->assertSee('/favicon.svg', false)
            ->assertSee('/favicon.ico', false);

        $daftar = $this->get('/daftar');
        $daftar->assertOk()
            ->assertSee('Daftar dengan Google')
            ->assertSee('Kembali ke Beranda')
            ->assertDontSee('Mulai dari 3 paket tryout gratis &amp; temukan posisi aslimu.', false);

        $this->assertFileExists(public_path('favicon.svg'));
        $this->assertFileExists(public_path('favicon-32x32.png'));
        $this->assertFileExists(public_path('apple-touch-icon.png'));
        $this->assertFileExists(public_path('favicon.ico'));
        $this->assertGreaterThan(100, filesize(public_path('favicon.ico')));
    }

    public function test_google_oauth_validasi_state_csrf_dan_berhasil_login(): void
    {
        config([
            'jebolin.google_oauth.client_id' => 'test-client-id.apps.googleusercontent.com',
            'jebolin.google_oauth.client_secret' => 'test-client-secret',
            'jebolin.google_oauth.redirect_uri' => '',
        ]);

        // 1. Redirect membawa state acak & redirect_uri otomatis
        $redirect = $this->get(route('auth.google', ['fokus' => 'cpns']));
        $redirect->assertRedirect();
        $targetUrl = (string) $redirect->headers->get('Location');
        $this->assertStringContainsString('accounts.google.com/o/oauth2/v2/auth', $targetUrl);
        parse_str((string) parse_url($targetUrl, PHP_URL_QUERY), $params);
        $this->assertSame(route('auth.google.callback'), $params['redirect_uri'] ?? null);
        $this->assertNotEmpty($params['state'] ?? null);

        // 2. Callback dengan state palsu ditolak
        $this->withSession(['google_oauth_state' => 'state-asli-123'])
            ->get(route('auth.google.callback', ['code' => 'kode-uji', 'state' => 'state-palsu']))
            ->assertRedirect(route('login'))
            ->assertSessionHas('galat');

        // 3. Callback valid berhasil login & verifikasi email
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'tok-123'], 200),
            'www.googleapis.com/oauth2/v3/userinfo' => Http::response([
                'sub' => 'google-sub-999',
                'name' => 'Pejuang Gmail',
                'email' => 'pejuang.gmail@gmail.com',
                'picture' => 'https://example.com/foto.jpg',
            ], 200),
        ]);

        $this->withSession(['google_oauth_state' => 'state-asli-123', 'google_oauth_fokus' => 'cpns'])
            ->get(route('auth.google.callback', ['code' => 'kode-valid', 'state' => 'state-asli-123']))
            ->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
        $user = User::where('email', 'pejuang.gmail@gmail.com')->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertSame('google-sub-999', $user->google_id);

        // 4. Redirect kanonik host (www.jebolin.tech -> jebolin.tech) & tombol membawa route auth.google + ref
        auth()->logout();
        config(['jebolin.google_oauth.redirect_uri' => 'https://jebolin.tech/auth/google/callback']);

        $this->get('/masuk')->assertOk()->assertSee(route('auth.google'), false);
        $this->get('/daftar?ref=AB12CD34')->assertOk()->assertSee('ref=AB12CD34', false);

        $this->get('https://www.jebolin.tech/auth/google?fokus=cpns&ref=ab12cd34')
            ->assertRedirect('https://jebolin.tech/auth/google?fokus=cpns&ref=AB12CD34');
    }
}
