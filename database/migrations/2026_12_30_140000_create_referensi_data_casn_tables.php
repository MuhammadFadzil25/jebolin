<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statistik_instansi_casn', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_instansi')->unique();
            $table->string('singkatan', 30)->nullable();
            $table->json('kata_kunci_cocok');
            $table->string('kategori', 20)->default('kementerian')->index();

            // Statistik Historis Seleksi 2024 (BKN & Pengumuman Resmi)
            $table->unsignedInteger('kuota_2024')->nullable();
            $table->unsignedInteger('pelamar_2024')->nullable();
            $table->decimal('rasio_2024', 8, 2)->nullable();
            $table->unsignedSmallInteger('pl_min_2024')->nullable();
            $table->unsignedSmallInteger('pl_median_2024')->nullable();
            $table->unsignedSmallInteger('pl_max_2024')->nullable();

            // Statistik Seleksi 2026 (SSCASN & Snapshot BKN)
            $table->unsignedInteger('formasi_2026')->default(0);
            $table->unsignedInteger('kuota_2026')->default(0);
            $table->unsignedInteger('pelamar_submit_2026')->nullable();
            $table->decimal('rasio_2026', 8, 2)->nullable();
            $table->string('tanggal_snapshot_2026', 40)->nullable();

            // Proyeksi 2027
            $table->unsignedSmallInteger('proyeksi_ambang_2027')->nullable();
            $table->text('catatan_proyeksi_2027')->nullable();

            // Format SKB & Regulasi Tukin
            $table->string('format_skb', 40)->default('cat_plus_non_cat')->index();
            $table->boolean('skb_menggugurkan')->default(false);
            $table->json('komponen_skb_json')->nullable();
            $table->string('perpres_tukin', 120)->nullable();
            $table->unsignedInteger('tukin_kelas_7')->nullable();
            $table->unsignedInteger('tukin_kelas_8')->nullable();
            $table->unsignedInteger('tukin_kelas_9')->nullable();
            $table->unsignedTinyInteger('tukin_cpns_persen')->default(80);

            // Transparansi Sumber Data
            $table->string('sumber_2024')->nullable();
            $table->string('sumber_2026')->nullable();
            $table->string('url_portal_resmi')->nullable();
            $table->timestamps();
        });

        Schema::create('riwayat_skor_formasi_2024', function (Blueprint $table): void {
            $table->id();
            $table->string('nama_instansi')->index();
            $table->string('kata_kunci_jabatan', 120)->index();
            $table->string('nama_jabatan_acuan');
            $table->string('jenjang', 30)->default('D-IV / S-1');
            $table->unsignedInteger('kuota_2024')->nullable();
            $table->unsignedInteger('peserta_skd_2024')->nullable();
            $table->decimal('rasio_2024', 8, 2)->nullable();
            $table->unsignedSmallInteger('skor_pl_terendah');
            $table->unsignedSmallInteger('skor_pl_median');
            $table->unsignedSmallInteger('skor_pl_tertinggi');
            $table->decimal('skor_integrasi_terendah', 6, 2)->nullable();
            $table->string('sumber_dokumen');
            $table->unsignedSmallInteger('tahun_seleksi')->default(2024);
            $table->timestamps();

            $table->index(['nama_instansi', 'kata_kunci_jabatan'], 'riwayat_instansi_jabatan_idx');
        });

        Schema::create('kisi_kisi_skb_panrb', function (Blueprint $table): void {
            $table->id();
            $table->string('kode_rumpun', 60)->unique();
            $table->string('nama_jabatan_resmi');
            $table->json('kata_kunci_json');
            $table->string('nomor_surat', 80)->default('B/5457/M.SM.01.00/2024');
            $table->json('kemampuan_umum_json');
            $table->json('kemampuan_khusus_json');
            $table->json('regulasi_utama_json');
            $table->string('sumber_dokumen');
            $table->timestamps();
        });

        Schema::create('biaya_hidup_bps', function (Blueprint $table): void {
            $table->id();
            $table->string('provinsi', 80)->unique();
            $table->string('region', 40);
            $table->unsignedInteger('pengeluaran_2024');
            $table->unsignedInteger('pengeluaran_2025');
            $table->unsignedInteger('estimasi_2026');
            $table->unsignedInteger('makanan_2025')->nullable();
            $table->unsignedInteger('non_makanan_2025')->nullable();
            $table->unsignedInteger('biaya_hidup_lajang_kota');
            $table->string('sumber_bps');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biaya_hidup_bps');
        Schema::dropIfExists('kisi_kisi_skb_panrb');
        Schema::dropIfExists('riwayat_skor_formasi_2024');
        Schema::dropIfExists('statistik_instansi_casn');
    }
};
