<?php

namespace Tests\Feature;

use App\Models\FormasiSeleksi;
use App\Models\JalurUjian;
use App\Services\Formasi\ParserWilayahFormasiService;
use Database\Seeders\JebolinAwalSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DetailProvinsiDanParserWilayahTest extends TestCase
{
    use RefreshDatabase;

    public function test_parser_wilayah_memetakan_kppg_kabupaten_dan_kota_seluruh_indonesia(): void
    {
        $parser = app(ParserWilayahFormasiService::class);

        $bgnPidie = $parser->parse('Badan Gizi Nasional | KPPG Kelas II Pidie | Subbagian Tata Usaha KPPG Kelas II Pidie');
        $this->assertSame('Aceh', $bgnPidie['provinsi']);
        $this->assertSame('Sumatera', $bgnPidie['region']);
        $this->assertSame('Pidie', $bgnPidie['kabupaten_kota']);

        $bgnCianjur = $parser->parse('Badan Gizi Nasional | KPPG Kelas II Cianjur 1 | Subbagian Tata Usaha KPPG Kelas II Cianjur 1');
        $this->assertSame('Jawa Barat', $bgnCianjur['provinsi']);
        $this->assertSame('Cianjur', $bgnCianjur['kabupaten_kota']);

        $nagan = $parser->parse('Kab. Nagan Raya');
        $this->assertSame('Aceh', $nagan['provinsi']);
        $this->assertSame('Kab. Nagan Raya', $nagan['kabupaten_kota']);

        $situbondo = $parser->parse('Kementerian Kesehatan | RS UMUM DAERAH BESUKI KABUPATEN SITUBONDO');
        $this->assertSame('Jawa Timur', $situbondo['provinsi']);

        $batu = $parser->parse('Kota Batu');
        $this->assertSame('Jawa Timur', $batu['provinsi']);
        $this->assertSame('Kota Batu', $batu['kabupaten_kota']);

        $bpsAceh = $parser->parse('Provinsi Aceh', 'Badan Pusat Statistik');
        $this->assertSame('Aceh', $bpsAceh['provinsi']);
        $this->assertSame('Sumatera', $bpsAceh['region']);
    }

    public function test_endpoint_provinsi_detail_mengembalikan_instansi_kabupaten_dan_paginasi(): void
    {
        $this->seed(JebolinAwalSeeder::class);
        $jalur = JalurUjian::where('slug', 'cpns')->firstOrFail();

        FormasiSeleksi::create([
            'jalur_ujian_id' => $jalur->id,
            'kode_eksternal' => 'BPS-ACEH-1',
            'nama_instansi' => 'Badan Pusat Statistik',
            'nama_jabatan' => 'Statistisi Ahli Pertama',
            'kualifikasi_pendidikan' => 'S-1 Statistika',
            'lokasi_penempatan' => 'Provinsi Aceh',
            'provinsi' => 'Aceh',
            'kabupaten_kota' => null,
            'region' => 'Sumatera',
            'kuota' => 285,
            'skor_aman_estimasi' => 410,
            'sumber_data' => 'sscasn_2026',
            'is_aktif' => true,
        ]);

        FormasiSeleksi::create([
            'jalur_ujian_id' => $jalur->id,
            'kode_eksternal' => 'BGN-PIDIE-1',
            'nama_instansi' => 'Badan Gizi Nasional',
            'nama_jabatan' => 'PENELAAH TEKNIS KEBIJAKAN',
            'kualifikasi_pendidikan' => 'S-1 Gizi / S-1 Ilmu Gizi',
            'lokasi_penempatan' => 'Badan Gizi Nasional | KPPG Kelas II Pidie | Subbagian Tata Usaha KPPG Kelas II Pidie',
            'provinsi' => 'Aceh',
            'kabupaten_kota' => 'Pidie',
            'region' => 'Sumatera',
            'kuota' => 3,
            'skor_aman_estimasi' => 400,
            'sumber_data' => 'sscasn_2026',
            'is_aktif' => true,
        ]);

        $response = $this->getJson('/api/v1/formasi/provinsi-detail?jalur=cpns&provinsi=Aceh');
        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.ringkasan.provinsi', 'Aceh')
            ->assertJsonPath('data.ringkasan.jumlah_formasi', 2)
            ->assertJsonPath('data.ringkasan.total_kuota', 288)
            ->assertJsonPath('data.ringkasan.jumlah_instansi', 2)
            ->assertJsonPath('data.ringkasan.jumlah_kabupaten', 1)
            ->assertJsonPath('data.items.0.ins_nm', 'Badan Pusat Statistik');

        $filterBgn = $this->getJson('/api/v1/formasi/provinsi-detail?jalur=cpns&provinsi=Aceh&instansi='.urlencode('Badan Gizi Nasional').'&kabupaten=Pidie');
        $filterBgn->assertOk()
            ->assertJsonCount(1, 'data.items')
            ->assertJsonPath('data.items.0.kabupaten_kota', 'Pidie');
    }
}
