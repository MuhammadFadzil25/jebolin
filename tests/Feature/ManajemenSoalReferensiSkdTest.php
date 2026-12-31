<?php

namespace Tests\Feature;

use App\Enums\LevelKesulitanSoal;
use App\Enums\MetodeSkoring;
use App\Enums\RoleSlug;
use App\Enums\StatusArsipSoal;
use App\Models\LogAktivitas;
use App\Models\PaketTryout;
use App\Models\SesiUjian;
use App\Models\Soal;
use App\Models\TopikMateri;
use App\Models\User;
use Database\Seeders\JebolinAwalSeeder;
use Database\Seeders\SoalReferensiSkdSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ManajemenSoalReferensiSkdTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(JebolinAwalSeeder::class);
    }

    public function test_command_seed_soal_referensi_skd_idempotent_dan_terkalibrasi_tanpa_tumpang_tindih(): void
    {
        $this->artisan('jebolin:seed-soal-referensi-skd')->assertExitCode(0);
        // Jalankan ulang untuk memastikan idempotent
        $this->artisan('jebolin:seed-soal-referensi-skd')->assertExitCode(0);

        $soalReferensi = Soal::query()
            ->with('opsiJawaban', 'topikMateri.subtesUjian')
            ->where('kode_internal', 'like', 'SKD2%')
            ->get();

        $this->assertCount(45, $soalReferensi);
        $this->assertSame(15, $soalReferensi->where('level_kesulitan', LevelKesulitanSoal::Mudah)->count());
        $this->assertSame(15, $soalReferensi->where('level_kesulitan', LevelKesulitanSoal::Menengah)->count());
        $this->assertSame(15, $soalReferensi->where('level_kesulitan', LevelKesulitanSoal::Susah)->count());

        foreach ($soalReferensi as $soal) {
            $this->assertCount(5, $soal->opsiJawaban);
            $this->assertNotEmpty($soal->sumber_referensi);
            $this->assertContains($soal->tahun_referensi, [2024, 2025]);
            $this->assertSame(StatusArsipSoal::Aktif, $soal->status_arsip);
            $this->assertSame(1, $soal->opsiJawaban->where('is_benar', true)->count());

            if ($soal->metode_skoring === MetodeSkoring::SkalaTkp) {
                $poinUrut = $soal->opsiJawaban->pluck('poin_opsi')->sort()->values()->all();
                $this->assertSame([1, 2, 3, 4, 5], $poinUrut, "Poin TKP {$soal->kode_internal} harus 1..5.");
            } else {
                $this->assertSame(5, $soal->opsiJawaban->sum('poin_opsi'), "Poin biner {$soal->kode_internal} harus tepat 1 opsi bernilai 5.");
            }
        }

        $p1 = PaketTryout::where('slug', 'cpns-gratis-1')->with('daftarSoal')->firstOrFail();
        $p2 = PaketTryout::where('slug', 'cpns-gratis-2')->with('daftarSoal')->firstOrFail();
        $p3 = PaketTryout::where('slug', 'cpns-gratis-3')->with('daftarSoal')->firstOrFail();
        $pk = PaketTryout::where('slug', 'kedinasan-gratis-1')->with('daftarSoal')->firstOrFail();

        $ids1 = $p1->daftarSoal->pluck('id')->all();
        $ids2 = $p2->daftarSoal->pluck('id')->all();
        $ids3 = $p3->daftarSoal->pluck('id')->all();

        $this->assertCount(15, $ids1);
        $this->assertCount(15, $ids2);
        $this->assertCount(15, $ids3);
        $this->assertCount(15, $pk->daftarSoal);

        $this->assertSame([], array_intersect($ids1, $ids2));
        $this->assertSame([], array_intersect($ids2, $ids3));
        $this->assertSame([], array_intersect($ids1, $ids3));
    }

    public function test_admin_filter_arsip_referensi_skd_dan_aksi_arsip_pulihkan_append_only(): void
    {
        $this->seed(SoalReferensiSkdSeeder::class);
        $admin = User::where('email', 'admin1@jebolin.com')->firstOrFail();

        $this->actingAs($admin)->get(route('admin.soal.index', ['level_kesulitan' => 'susah']))
            ->assertOk()
            ->assertSee('SKD24-SSH-TWK-01')
            ->assertDontSee('SKD24-MDH-TWK-01');

        $this->actingAs($admin)->get(route('admin.soal.index', ['tahun_referensi' => 2025, 'jenis_ujian_referensi' => 'kedinasan']))
            ->assertOk()
            ->assertSee('SKD25-MNG-TIU-01')
            ->assertDontSee('SKD24-MDH-TWK-01');

        $this->actingAs($admin)->get(route('admin.soal.index', ['hanya_referensi' => 1, 'q' => 'Fibonacci']))
            ->assertOk()
            ->assertSee('SKD25-SSH-TIU-03');

        $soal = Soal::where('kode_internal', 'SKD24-MDH-TWK-01')->firstOrFail();

        $this->actingAs($admin)->patch(route('admin.soal.arsip', $soal))->assertRedirect();
        $soal->refresh();
        $this->assertSame(StatusArsipSoal::Arsip, $soal->status_arsip);
        $this->assertFalse($soal->is_aktif);
        $this->assertNotNull($soal->diarsipkan_pada);
        $this->assertTrue(LogAktivitas::where('aksi', 'admin_arsipkan_soal')->where('objek_id', $soal->id)->exists());

        $this->actingAs($admin)->get(route('admin.soal.index', ['status_arsip' => 'arsip']))
            ->assertOk()
            ->assertSee('SKD24-MDH-TWK-01')
            ->assertSee('Pulihkan');

        $this->actingAs($admin)->patch(route('admin.soal.pulihkan', $soal))->assertRedirect();
        $soal->refresh();
        $this->assertSame(StatusArsipSoal::Aktif, $soal->status_arsip);
        $this->assertTrue($soal->is_aktif);
        $this->assertNull($soal->diarsipkan_pada);
        $this->assertTrue(LogAktivitas::where('aksi', 'admin_pulihkan_soal')->where('objek_id', $soal->id)->exists());
    }

    public function test_input_dan_update_soal_mensterilkan_html_xss_dan_menyimpan_metadata_referensi(): void
    {
        $admin = User::where('email', 'admin1@jebolin.com')->firstOrFail();
        $topik = TopikMateri::firstOrFail();

        $this->actingAs($admin)->post(route('admin.soal.store'), [
            'topik_materi_id' => $topik->id,
            'kode_internal' => 'XSS-REF-01',
            'metode_skoring' => MetodeSkoring::BinerBkn->value,
            'kunci_label' => 'A',
            'level_kesulitan' => 'susah',
            'tahun_referensi' => 2025,
            'sumber_referensi' => 'Adaptasi Pola FR TIU Kedinasan 2025',
            'jenis_ujian_referensi' => 'kedinasan',
            'status_arsip' => 'draft',
            'catatan_kurasi' => 'Sudah dicek tim konten.',
            'pertanyaan_html' => '<script>alert(1)</script><mark class="sorotan" onclick="evil()">Soal aman</mark> <img src=x onerror=alert(2)>',
            'pembahasan_html' => 'Pembahasan <iframe src="https://evil.example"></iframe> valid.',
            'opsi' => [
                'A' => ['isi' => 'Benar <b>sekali</b><script>bad()</script>', 'penjelasan' => 'Tepat'],
                'B' => ['isi' => 'Opsi B', 'penjelasan' => 'Salah'],
                'C' => ['isi' => 'Opsi C', 'penjelasan' => 'Salah'],
                'D' => ['isi' => 'Opsi D', 'penjelasan' => 'Salah'],
                'E' => ['isi' => 'Opsi E', 'penjelasan' => 'Salah'],
            ],
            'is_aktif' => 1,
        ])->assertRedirect(route('admin.soal.index'));

        $soal = Soal::with('opsiJawaban')->where('kode_internal', 'XSS-REF-01')->firstOrFail();
        $this->assertSame(LevelKesulitanSoal::Susah, $soal->level_kesulitan);
        $this->assertSame(2025, $soal->tahun_referensi);
        $this->assertSame('Adaptasi Pola FR TIU Kedinasan 2025', $soal->sumber_referensi);
        $this->assertSame('kedinasan', $soal->jenis_ujian_referensi);
        $this->assertSame(StatusArsipSoal::Draft, $soal->status_arsip);
        $this->assertStringNotContainsString('<script', $soal->pertanyaan_html);
        $this->assertStringNotContainsString('onclick', $soal->pertanyaan_html);
        $this->assertStringNotContainsString('onerror', $soal->pertanyaan_html);
        $this->assertStringContainsString('<mark class="sorotan">Soal aman</mark>', $soal->pertanyaan_html);
        $this->assertStringNotContainsString('<iframe', $soal->pembahasan_html);
        $this->assertStringNotContainsString('<script', (string) $soal->opsiJawaban->firstWhere('label', 'A')?->isi_html);
    }

    public function test_import_csv_dengan_kolom_referensi_dan_kalibrasi(): void
    {
        $admin = User::where('email', 'admin1@jebolin.com')->firstOrFail();

        $csv = implode("\n", [
            'subtes_kode,topik,kode_internal,metode_skoring,pertanyaan,opsi_a,opsi_b,opsi_c,opsi_d,opsi_e,kunci,poin_a,poin_b,poin_c,poin_d,poin_e,penjelasan_a,penjelasan_b,penjelasan_c,penjelasan_d,penjelasan_e,pembahasan,level_kesulitan,tahun_referensi,sumber_referensi,jenis_ujian_referensi,status_arsip,catatan_kurasi',
            'TIU,Deret Angka,IMP-REF-2025,biner_bkn,"Berapa lanjutan 2, 4, 8, 16, ...?<script>x()</script>",24,30,32,34,36,C,0,0,5,0,0,Salah,Salah,Tepat,Salah,Salah,"Pola dikali 2.",mudah,2025,"Adaptasi Pola FR TIU Kedinasan 2025",kedinasan,revisi,"Perlu cek gambar."',
        ]);

        $file = UploadedFile::fake()->createWithContent('import-ref.csv', $csv);

        $this->actingAs($admin)->post(route('admin.soal.import'), [
            'file_soal' => $file,
        ])->assertRedirect()->assertSessionHas('sukses');

        $soal = Soal::where('kode_internal', 'IMP-REF-2025')->firstOrFail();
        $this->assertSame(LevelKesulitanSoal::Mudah, $soal->level_kesulitan);
        $this->assertSame(2025, $soal->tahun_referensi);
        $this->assertSame('Adaptasi Pola FR TIU Kedinasan 2025', $soal->sumber_referensi);
        $this->assertSame('kedinasan', $soal->jenis_ujian_referensi);
        $this->assertSame(StatusArsipSoal::Revisi, $soal->status_arsip);
        $this->assertStringNotContainsString('<script', $soal->pertanyaan_html);
    }

    public function test_halaman_pembahasan_menampilkan_label_level_dan_sumber_referensi(): void
    {
        $this->seed(SoalReferensiSkdSeeder::class);

        $user = User::create([
            'name' => 'Peserta Referensi',
            'email' => 'referensi@example.com',
            'no_hp' => '081234567892',
            'provinsi_domisili' => 'Aceh',
            'jenjang_pendidikan' => 'Sarjana (S-1)',
            'jurusan' => 'Statistika',
            'email_verified_at' => now(),
            'password' => Hash::make('Password123!'),
            'role_slug' => RoleSlug::Peserta,
            'kode_referral' => 'REF20251',
            'is_active' => true,
        ]);

        $paket = PaketTryout::where('slug', 'cpns-gratis-2')->firstOrFail();
        $this->actingAs($user)->post(route('ujian.mulai', $paket->slug))->assertRedirect();
        $sesi = SesiUjian::where('user_id', $user->id)->firstOrFail();
        $this->actingAs($user)->post(route('ujian.selesai', $sesi))->assertRedirect(route('rapor.tampil', $sesi));

        $this->actingAs($user)->get(route('peserta.materi.pembahasan', $sesi))
            ->assertOk()
            ->assertSee('Adaptasi Pola FR TWK Kedinasan 2025')
            ->assertSee('Adaptasi Pola FR SKD ASN 2024')
            ->assertSee('Menengah');
    }
}
