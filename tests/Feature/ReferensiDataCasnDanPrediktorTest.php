<?php

namespace Tests\Feature;

use App\Enums\RoleSlug;
use App\Enums\StatusSesiUjian;
use App\Models\BiayaHidupBps;
use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Models\KisiKisiSkbPanrb;
use App\Models\PaketTryout;
use App\Models\RiwayatSkorFormasi2024;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\StatistikInstansiCasn;
use App\Models\TransaksiPembayaran;
use App\Models\User;
use App\Services\Formasi\AmbangAmanFormasiService;
use App\Services\Formasi\DetailPersainganFormasiService;
use App\Services\Pembayaran\PaymentGatewayService;
use Database\Seeders\JebolinAwalSeeder;
use Database\Seeders\ReferensiDataCasnSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReferensiDataCasnDanPrediktorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
        $this->seed(ReferensiDataCasnSeeder::class);
    }

    public function test_seeder_referensi_data_casn_lengkap_2024_2026_panrb_bps(): void
    {
        $this->assertGreaterThanOrEqual(28, StatistikInstansiCasn::count());
        $this->assertGreaterThanOrEqual(55, RiwayatSkorFormasi2024::count());
        $this->assertGreaterThanOrEqual(24, KisiKisiSkbPanrb::count());
        $this->assertSame(38, BiayaHidupBps::count());

        $this->assertDatabaseHas('statistik_instansi_casn', [
            'nama_instansi' => 'Kementerian Kehutanan',
            'kuota_2026' => 70000,
        ]);
        $this->assertDatabaseHas('biaya_hidup_bps', [
            'provinsi' => 'DKI Jakarta',
            'pengeluaran_2025' => 2962412,
        ]);
        $this->assertDatabaseHas('biaya_hidup_bps', [
            'provinsi' => 'Aceh',
            'pengeluaran_2025' => 1299756,
        ]);
    }

    public function test_ambang_aman_dan_detail_persaingan_menggunakan_data_2024_2026_2027_bps_panrb_tanpa_bias(): void
    {
        $cpns = JalurUjian::where('slug', 'cpns')->firstOrFail();

        $formasi = FormasiSeleksi::create([
            'jalur_ujian_id' => $cpns->id,
            'kode_eksternal' => 'test-kemenkeu-ti',
            'nama_instansi' => 'Kementerian Keuangan',
            'nama_jabatan' => 'Penata Kelola Sistem dan Teknologi Informasi',
            'lokasi_penempatan' => 'Jakarta Pusat',
            'provinsi' => 'DKI Jakarta',
            'region' => 'Jawa',
            'jenjang_kode' => 'S-1',
            'kualifikasi_pendidikan' => 'S-1 Teknik Informatika',
            'kuota' => 10,
            'gaji_min' => 6500000,
            'gaji_max' => 10000000,
            'skor_aman_estimasi' => 410,
        ]);

        // Buat 12 peserta dengan skor berbeda untuk memastikan rata-rata tidak bias Top 10
        $paket = PaketTryout::where('jalur_ujian_id', $cpns->id)->firstOrFail();
        $skorDaftar = [460, 455, 450, 445, 440, 435, 430, 425, 420, 415, 310, 305];
        foreach ($skorDaftar as $skor) {
            $u = User::factory()->create([
                'role_slug' => RoleSlug::Peserta,
                'jalur_fokus_id' => $cpns->id,
                'formasi_pilihan_id' => $formasi->id,
                'provinsi_domisili' => 'Aceh',
                'is_active' => true,
            ]);
            SesiUjian::create([
                'user_id' => $u->id,
                'paket_tryout_id' => $paket->id,
                'formasi_seleksi_id' => $formasi->id,
                'status' => StatusSesiUjian::Selesai,
                'mulai_pada' => now()->subHour(),
                'batas_akhir_pada' => now()->subMinutes(10),
                'selesai_pada' => now()->subMinutes(5),
                'total_skor' => $skor,
                'skor_maksimal' => 550,
                'integritas_bersih' => true,
            ]);
        }

        $ambang = app(AmbangAmanFormasiService::class)->hitung($formasi);
        $this->assertSame('pengumuman_resmi_2024', $ambang['tipe_data']);
        $this->assertSame(383, $ambang['riwayat_2024']['pl_terendah']);
        $this->assertNotNull($ambang['statistik_bkn_2026']);
        $this->assertNotNull($ambang['proyeksi_2027']);

        $detail = app(DetailPersainganFormasiService::class)->ambilUntukFormasi($formasi);
        $rataSeharusnya = round(array_sum($skorDaftar) / count($skorDaftar), 2);
        $this->assertSame($rataSeharusnya, $detail['statistik_persaingan']['rata_skor_seluruh_peserta']);
        $this->assertSame(12, $detail['statistik_persaingan']['total_sampel_skor']);
        $this->assertSame('B/5457/M.SM.01.00/2024', $detail['kisi_skb']['nomor_surat']);
        $this->assertTrue($detail['kisi_skb']['skb_menggugurkan']);
        $this->assertSame('DKI Jakarta', $detail['simulasi_thp_bps']['bps_provinsi']);
        $this->assertGreaterThan(0, $detail['simulasi_thp_bps']['thp_cpns']);

        // Endpoint API show & bandingkan ikut mengembalikan field baru
        $this->getJson(route('api.v1.formasi.show', $formasi))
            ->assertOk()
            ->assertJsonPath('data.riwayat_2024.pl_terendah', 383)
            ->assertJsonPath('data.simulasi_thp_bps.bps_provinsi', 'DKI Jakarta')
            ->assertJsonPath('data.kisi_skb.nomor_surat', 'B/5457/M.SM.01.00/2024');

        $this->getJson(route('api.v1.formasi.bandingkan', ['ids' => $formasi->id]))
            ->assertOk()
            ->assertJsonPath('data.0.riwayat_2024.pl_terendah', 383)
            ->assertJsonPath('data.0.skb_menggugurkan', true);
    }

    public function test_prediktor_skor_hari_h_dan_cek_formasi_publik_terbaru_tanpa_sanggah(): void
    {
        $cpns = JalurUjian::where('slug', 'cpns')->firstOrFail();
        $user = User::factory()->create([
            'role_slug' => RoleSlug::Peserta,
            'jalur_fokus_id' => $cpns->id,
            'is_active' => true,
        ]);
        $paket = PaketTryout::where('jalur_ujian_id', $cpns->id)->firstOrFail();

        $sesi = SesiUjian::create([
            'user_id' => $user->id,
            'paket_tryout_id' => $paket->id,
            'status' => StatusSesiUjian::Selesai,
            'mulai_pada' => now()->subHour(),
            'batas_akhir_pada' => now()->subMinutes(10),
            'selesai_pada' => now()->subMinutes(5),
            'total_skor' => 420,
            'skor_maksimal' => 550,
            'integritas_bersih' => true,
            'rincian_subtes_json' => [
                ['kode' => 'TWK', 'skor' => 95, 'pg' => 65, 'maks' => 150],
                ['kode' => 'TIU', 'skor' => 135, 'pg' => 80, 'maks' => 175],
                ['kode' => 'TKP', 'skor' => 190, 'pg' => 166, 'maks' => 225],
            ],
        ]);

        $this->actingAs($user)
            ->get(route('peserta.riwayat.index'))
            ->assertOk()
            ->assertSee('Rapor &amp; Analitik Performa', false)
            ->assertSee('Rapor Tryout yang Sudah Diikuti')
            ->assertSee('Buka Detail Rapor');

        $this->actingAs($user)
            ->get(route('rapor.tampil', $sesi))
            ->assertOk()
            ->assertSee('Rapor - '.$paket->judul)
            ->assertSee('Soal Terjawab')
            ->assertSee('Rincian Hasil per Subtes')
            ->assertSee('Posisi Peringkat 3 Lapis')
            ->assertSee('Cetak Rapor')
            ->assertSee('Story (9:16)')
            ->assertSee('Flyer (4:5)')
            ->assertSee('Ngulik Soal di Materi')
            ->assertDontSee('Integritas Bersih · 0 Pelanggaran')
            ->assertDontSee('<span>Verifikasi:', false)
            ->assertDontSee('Belum Lulus PG</span>', false)
            ->assertDontSee('Capaian per Subtes (Passing Grade Resmi Proporsional)')
            ->assertDontSee('Simulasi Kalau Aku Pindah Formasi')
            ->assertDontSee('Buka Klinik Evaluasi (Gratis)')
            ->assertDontSee('Kartu Rapor Siap Share')
            ->assertDontSee('Ingin Mengulik Pembahasan Per Soal?')
            ->assertDontSee('Proyeksi Rentang Skor Hari H');

        $this->actingAs($user)
            ->get(route('peserta.materi.index'))
            ->assertOk()
            ->assertSee('Materi &amp; Pembahasan Tryout', false)
            ->assertSee('Pembahasan Tryout yang Sudah Diikuti')
            ->assertSee('Buka Pembahasan Per Soal');

        $this->actingAs($user)
            ->get(route('peserta.materi.pembahasan', $sesi))
            ->assertOk()
            ->assertSee('Pembahasan - '.$paket->judul)
            ->assertSee('Hanya Salah / Kosong');

        $userLain = User::factory()->create(['role_slug' => RoleSlug::Peserta, 'is_active' => true]);
        $this->actingAs($userLain)
            ->get(route('peserta.materi.pembahasan', $sesi))
            ->assertForbidden();

        $this->get(route('publik.cek-formasi'))
            ->assertOk()
            ->assertSee('Segmen Terbesar 2026')
            ->assertSee('Kemenhut')
            ->assertSee('Pembaruan Aturan CPNS 2026–2027')
            ->assertDontSee('Draft Sanggah');
    }

    public function test_payment_gateway_tripay_midtrans_http_dan_webhook_terverifikasi(): void
    {
        $user = User::factory()->create(['role_slug' => RoleSlug::Peserta, 'is_active' => true]);
        $trx = TransaksiPembayaran::create([
            'user_id' => $user->id,
            'nomor_invoice' => 'JBL-TEST-TP01',
            'idempotency_key' => 'idem-tp-01',
            'jenis_item' => 'satuan_paket',
            'nominal_rupiah' => 5123,
            'jumlah_kredit' => 1,
            'provider' => 'tripay',
            'status' => 'menunggu',
            'meta_json' => ['judul_item' => 'Paket Uji Tripay'],
        ]);

        // 1. Uji adapter Tripay
        config([
            'jebolin.pembayaran.gateway_provider' => 'tripay',
            'jebolin.pembayaran.tripay.api_key' => 'key-tripay',
            'jebolin.pembayaran.tripay.private_key' => 'priv-tripay',
            'jebolin.pembayaran.tripay.merchant_code' => 'T1234',
            'jebolin.pembayaran.tripay.sandbox' => true,
        ]);

        Http::fake([
            'tripay.co.id/*' => Http::response([
                'success' => true,
                'data' => [
                    'reference' => 'DEV-REF-001',
                    'checkout_url' => 'https://tripay.co.id/checkout/DEV-REF-001',
                    'qr_string' => '000201010212TRIPAYTEST',
                ],
            ], 200),
            'api.sandbox.midtrans.com/*' => Http::response([
                'transaction_id' => 'MID-001',
                'qr_string' => '000201010212MIDTRANSTEST',
                'actions' => [
                    ['name' => 'generate-qr-code', 'url' => 'https://api.sandbox.midtrans.com/qr/MID-001'],
                ],
            ], 200),
        ]);

        $resTripay = app(PaymentGatewayService::class)->buatTagihan($trx);
        $this->assertSame('tripay', $resTripay['provider']);
        $this->assertSame('DEV-REF-001', $resTripay['gateway_reference']);

        // 2. Uji adapter Midtrans
        config([
            'jebolin.pembayaran.gateway_provider' => 'midtrans',
            'jebolin.pembayaran.midtrans.server_key' => 'SB-Mid-server-test',
            'jebolin.pembayaran.midtrans.sandbox' => true,
        ]);
        $resMidtrans = app(PaymentGatewayService::class)->buatTagihan($trx);
        $this->assertSame('midtrans', $resMidtrans['provider']);
        $this->assertSame('MID-001', $resMidtrans['gateway_reference']);

        // 3. Uji Webhook Tripay
        $tripayBody = json_encode([
            'merchant_ref' => 'JBL-TEST-TP01',
            'status' => 'PAID',
            'total_amount' => 5123,
        ]);
        $tripaySig = hash_hmac('sha256', (string) $tripayBody, 'priv-tripay');

        $this->call(
            'POST',
            route('api.v1.webhook.pembayaran'),
            [],
            [],
            [],
            ['CONTENT_TYPE' => 'application/json', 'HTTP_X_CALLBACK_SIGNATURE' => $tripaySig],
            (string) $tripayBody
        )->assertOk()->assertJsonPath('data.provider', 'tripay')->assertJsonPath('data.status', 'lunas');
    }

    public function test_admin_import_csv_dan_unduh_template_bank_soal(): void
    {
        $admin = User::factory()->create(['role_slug' => RoleSlug::Admin, 'is_active' => true]);
        $paket = PaketTryout::firstOrFail();

        $templateResp = $this->actingAs($admin)->get(route('admin.soal.template'));
        $templateResp->assertOk();
        $csvContent = $templateResp->getContent();
        $this->assertStringContainsString('subtes_kode', (string) $csvContent);

        $file = UploadedFile::fake()->createWithContent('import-soal.csv', (string) $csvContent);
        $jumlahSebelum = Soal::count();

        $this->actingAs($admin)
            ->post(route('admin.soal.import'), [
                'file_soal' => $file,
                'paket_id' => $paket->id,
            ])
            ->assertRedirect();

        $this->assertSame($jumlahSebelum + 2, Soal::count());
    }
}
