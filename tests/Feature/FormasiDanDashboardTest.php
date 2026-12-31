<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Enums\StatusSesiUjian;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Models\PaketTryout;
use App\Models\SesiUjian;
use App\Models\User;
use Database\Seeders\JebolinAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FormasiDanDashboardTest extends TestCase
{
    use RefreshDatabase;

    private JalurUjian $cpns;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
        $this->cpns = JalurUjian::where('slug', 'cpns')->firstOrFail();

        FormasiSeleksi::create([
            'jalur_ujian_id' => $this->cpns->id,
            'kode_eksternal' => 'test-kemenkeu-sma',
            'jenis_formasi' => 'UMUM',
            'nama_instansi' => 'Kementerian Keuangan',
            'nama_jabatan' => 'Pengelola Layanan Operasional',
            'group_pendidikan' => 'SLTA/SMA Sederajat',
            'jenjang_kode' => 'SLTA',
            'kualifikasi_pendidikan' => 'SMA / SMK Sederajat',
            'lokasi_penempatan' => 'Jakarta Pusat',
            'provinsi' => 'DKI Jakarta',
            'region' => 'Jawa',
            'kuota' => 10,
            'gaji_min' => 5400000,
            'gaji_max' => 7400000,
            'skor_aman_estimasi' => 375,
            'sumber_data' => 'sscasn_2026',
            'is_aktif' => true,
        ]);

        FormasiSeleksi::create([
            'jalur_ujian_id' => $this->cpns->id,
            'kode_eksternal' => 'test-kemenkumham-penjaga',
            'jenis_formasi' => 'UMUM',
            'nama_instansi' => 'Kementerian Hukum',
            'nama_jabatan' => 'Penjaga Tahanan',
            'group_pendidikan' => 'SLTA/SMA Sederajat',
            'jenjang_kode' => 'SLTA',
            'kualifikasi_pendidikan' => 'SMA / SMK Sederajat',
            'lokasi_penempatan' => 'Aceh | Banda Aceh',
            'provinsi' => 'Aceh',
            'region' => 'Sumatera',
            'kuota' => 15,
            'skor_aman_estimasi' => 360,
            'sumber_data' => 'sscasn_2026',
            'is_aktif' => true,
        ]);
    }

    public function test_api_formasi_meta_list_slim_detail_dan_simulasi(): void
    {
        $meta = $this->getJson('/api/v1/formasi/meta?jalur=cpns');
        $meta->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => ['instansi', 'jenis_formasi', 'regions', 'provinsi', 'total_formasi', 'total_kuota'],
            ]);
        $this->assertSame(2, $meta->json('data.total_formasi'));

        $slim = $this->getJson('/api/v1/formasi?jalur=cpns&q=keuangan&include_meta=0');
        $slim->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonMissingPath('meta.instansi');
        $this->assertGreaterThanOrEqual(1, $slim->json('meta.total'));

        $formasiId = $slim->json('data.0.id');
        $this->getJson("/api/v1/formasi/{$formasiId}")
            ->assertOk()
            ->assertJson(['success' => true, 'data' => ['id' => $formasiId]])
            ->assertJsonStructure([
                'data' => [
                    'statistik_persaingan' => ['total_pemilih', 'sebaran_provinsi', 'leaderboard'],
                    'kisi_skb' => ['ringkasan', 'bobot_label', 'komponen', 'langkah_persiapan'],
                ],
            ]);

        $sim = $this->getJson('/api/v1/formasi/simulasi?jalur=cpns&skor=405&provinsi=Aceh');
        $sim->assertOk()
            ->assertJson(['success' => true])
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'instansi', 'jabatan', 'provinsi', 'kuota', 'batas_skb', 'peringkat_simulasi', 'zona'],
                ],
            ]);
        $this->assertSame('Aceh', $sim->json('data.0.provinsi'));
    }

    public function test_api_formasi_filter_instansi_jenjang_dan_simpan_profil_pendidikan(): void
    {
        $response = $this->getJson('/api/v1/formasi?jalur=cpns&instansi=Kementerian+Keuangan&jenjang=SMA+%2F+SMK+%2F+MA');
        $response->assertOk()->assertJson(['success' => true]);

        $data = $response->json('data');
        $this->assertNotEmpty($data);
        foreach ($data as $row) {
            $this->assertSame('Kementerian Keuangan', $row['ins_nm']);
            $this->assertSame('/images/instansi/logo_kementerian_keuangan_kemenkeu.webp', $row['logo_url']);
            $this->assertStringContainsString('SMA', $row['pendidikan_nm']);
        }

        $user = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->putJson(route('akun.profil.update'), [
                'jenjang_pendidikan' => 'SMA / SMK / MA',
                'jurusan' => 'IPA / IPS / Umum',
            ])
            ->assertOk()
            ->assertJson([
                'success' => true,
                'data' => [
                    'jenjang_pendidikan' => 'SMA / SMK / MA',
                    'jurusan' => 'IPA / IPS / Umum',
                ],
            ]);

        $this->assertTrue($user->fresh()->sudahLengkapiPendidikan());
    }

    public function test_import_json_sscasn_2026_menyimpan_detail_lengkap_dan_jenjang_kode(): void
    {
        $tmpDir = sys_get_temp_dir().'/jebolin_sscasn_test_'.uniqid();
        mkdir($tmpDir, 0777, true);

        $fixture = [[
            'id' => 'test-uuid-sscasn-2026-001',
            'event_id' => 'event-2026-test',
            'nama_event' => 'Seleksi CASN Nasional 2026',
            'instansi' => 'Badan Gizi Nasional',
            'jenis_pengadaan' => 'CPNS',
            'jenis_formasi' => 'LULUSAN TERBAIK',
            'jabatan_kode' => 'JP99999',
            'nama_jabatan' => 'PENELAAH TEKNIS KEBIJAKAN',
            'group_pendidikan' => 'S-1/Sarjana',
            'nama_pendidikan' => 'S-1 EKONOMI | S-1 AKUNTANSI',
            'lokasi_formasi' => 'Badan Gizi Nasional | Jakarta Pusat',
            'is_disabilitas' => '1',
            'jumlah' => 5,
            'usia_min' => 18,
            'usia_max' => 35,
            'jobdesc' => 'Melakukan analisis teknis kebijakan gizi nasional.',
            'penghasilan_min' => 6500000,
            'penghasilan_max' => 8500000,
            'is_butuh_str' => true,
            'persyaratan' => [
                ['nama' => 'Surat Lamaran Bermeterai', 'mandatory' => 1],
                ['nama' => 'Sertifikat TOEFL (opsional)', 'mandatory' => 0],
            ],
        ]];

        file_put_contents($tmpDir.'/seleksi_test_2026.json', json_encode($fixture));

        try {
            $this->artisan('jebolin:import-sscasn-json', ['--dir' => $tmpDir])
                ->assertExitCode(0);

            $model = FormasiSeleksi::where('kode_eksternal', 'test-uuid-sscasn-2026-001')->firstOrFail();
            $this->assertSame('sscasn_2026', $model->sumber_data);
            $this->assertSame('D4_S1', $model->jenjang_kode);
            $this->assertSame('LULUSAN TERBAIK', $model->jenis_formasi);
            $this->assertTrue($model->is_disabilitas);
            $this->assertTrue($model->is_butuh_str);
            $this->assertSame('18 – 35 tahun', $model->rentangUsiaLabel());
            $this->assertCount(2, $model->daftarPersyaratan());

            $detail = $this->getJson("/api/v1/formasi/{$model->id}")->assertOk();
            $this->assertSame('Melakukan analisis teknis kebijakan gizi nasional.', $detail->json('data.jobdesc'));
            $this->assertSame('18 – 35 tahun', $detail->json('data.rentang_usia'));
            $this->assertCount(2, $detail->json('data.persyaratan'));
            $this->assertSame('/images/instansi/logo_badan_gizi_nasional_bgn.webp', $detail->json('data.logo_url'));
        } finally {
            @unlink($tmpDir.'/seleksi_test_2026.json');
            @rmdir($tmpDir);
        }
    }

    public function test_leaderboard_hanya_menampilkan_peserta_dengan_formasi_sama(): void
    {
        $formasiA = FormasiSeleksi::where('kode_eksternal', 'test-kemenkeu-sma')->firstOrFail();
        $formasiB = FormasiSeleksi::where('kode_eksternal', 'test-kemenkumham-penjaga')->firstOrFail();
        $paket = PaketTryout::where('slug', 'cpns-gratis-1')->firstOrFail();

        $userA = User::create([
            'name' => 'Kandidat Kemenkeu',
            'email' => 'kemenkeu@example.com',
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'kode_referral' => 'FORMAS1A',
            'jalur_fokus_id' => $formasiA->jalur_ujian_id,
            'formasi_pilihan_id' => $formasiA->id,
            'is_active' => true,
        ]);

        $pesaingSama = User::create([
            'name' => 'Martha Putri',
            'email' => 'martha@example.com',
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'kode_referral' => 'FORMAS1C',
            'jalur_fokus_id' => $formasiA->jalur_ujian_id,
            'formasi_pilihan_id' => $formasiA->id,
            'is_active' => true,
        ]);

        $userB = User::create([
            'name' => 'Orang Formasi Lain',
            'email' => 'lainnya@example.com',
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'kode_referral' => 'FORMAS1B',
            'jalur_fokus_id' => $formasiB->jalur_ujian_id,
            'formasi_pilihan_id' => $formasiB->id,
            'is_active' => true,
        ]);

        SesiUjian::create([
            'user_id' => $pesaingSama->id,
            'paket_tryout_id' => $paket->id,
            'formasi_seleksi_id' => $formasiA->id,
            'status' => StatusSesiUjian::Selesai,
            'mulai_pada' => now()->subHour(),
            'batas_akhir_pada' => now()->subMinutes(45),
            'selesai_pada' => now()->subMinutes(50),
            'total_skor' => 23,
            'skor_maksimal' => 25,
            'integritas_bersih' => true,
        ]);

        SesiUjian::create([
            'user_id' => $userB->id,
            'paket_tryout_id' => $paket->id,
            'formasi_seleksi_id' => $formasiB->id,
            'status' => StatusSesiUjian::Selesai,
            'mulai_pada' => now()->subHour(),
            'batas_akhir_pada' => now()->subMinutes(45),
            'selesai_pada' => now()->subMinutes(50),
            'total_skor' => 25,
            'skor_maksimal' => 25,
            'integritas_bersih' => true,
        ]);

        $this->actingAs($userA)
            ->post(route('dashboard.formasi'), [
                'jalur_slug' => 'cpns',
                'formasi_pilihan_id' => $formasiA->id,
            ])
            ->assertRedirect(route('dashboard'));

        $dashboard = $this->actingAs($userA)->get(route('dashboard'));
        $dashboard->assertOk();
        $dashboard->assertSee('Kementerian Keuangan');
        $dashboard->assertSee('Ma***a Pu**i');
        $dashboard->assertDontSee('Or**g Fo***i La**');
    }

    public function test_simpan_formasi_dari_halaman_formasi_mendukung_fallback_dan_memperbarui_kpi(): void
    {
        $cpns = JalurUjian::where('slug', 'cpns')->firstOrFail();

        $formasi = FormasiSeleksi::create([
            'jalur_ujian_id' => $cpns->id,
            'kode_eksternal' => 'test-kemenag-aceh',
            'nama_instansi' => 'Kementerian Agama RI',
            'nama_jabatan' => 'Analis Kebijakan Ahli Pertama',
            'lokasi_penempatan' => 'Kanwil Kemenag Aceh',
            'provinsi' => 'Aceh',
            'region' => 'Sumatera',
            'kualifikasi_pendidikan' => 'S-1 Hukum / S-1 Administrasi Negara',
            'kuota' => 4,
            'skor_aman_estimasi' => 412,
        ]);

        $user = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'jalur_fokus_id' => $cpns->id,
            'provinsi_domisili' => 'Aceh',
            'is_active' => true,
        ]);

        // Kirim dengan fallback `formasi_id` tanpa `jalur_slug` + kembali_ke=formasi
        $this->actingAs($user)
            ->post(route('dashboard.formasi'), [
                'formasi_id' => $formasi->id,
                'kembali_ke' => 'formasi',
            ])
            ->assertRedirect(route('peserta.formasi.index'));

        $this->assertSame($formasi->id, $user->fresh()->formasi_pilihan_id);

        $halamanFormasi = $this->actingAs($user->fresh())->get(route('peserta.formasi.index'));
        $halamanFormasi->assertOk();
        $halamanFormasi->assertSee('Kementerian Agama RI');
        $halamanFormasi->assertSee('Analis Kebijakan Ahli Pertama');
        $halamanFormasi->assertSee('Target Nilai 2027');
        $halamanFormasi->assertSee('Data Acuan 2024');
        $halamanFormasi->assertSee('Domisili Kamu');
        $halamanFormasi->assertSee('Status Aman (2024)');
    }
}
