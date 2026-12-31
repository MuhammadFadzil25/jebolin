<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('paket_tryout', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jalur_ujian_id')->constrained('jalur_ujian')->cascadeOnDelete();
            $table->string('slug', 100)->unique();
            $table->string('judul', 120);
            $table->string('tipe', 30)->default('reguler');
            $table->string('ringkasan', 140)->nullable();
            $table->json('komposisi_json')->nullable();
            $table->unsignedSmallInteger('durasi_menit')->default(30);
            $table->unsignedSmallInteger('jumlah_soal')->default(5);
            $table->unsignedSmallInteger('biaya_kredit')->default(1);
            $table->string('status', 20)->default('aktif');
            $table->timestamps();

            $table->index(['jalur_ujian_id', 'tipe', 'status']);
        });

        Schema::create('soal', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('topik_materi_id')->constrained('topik_materi')->cascadeOnDelete();
            $table->string('kode_internal', 40)->unique();
            $table->text('pertanyaan_html');
            $table->text('pertanyaan_sorot_html')->nullable();
            $table->text('pembahasan_html')->nullable();
            $table->string('metode_skoring', 25)->default('biner_bkn');
            $table->decimal('bobot_benar', 5, 2)->default(5.00);
            $table->decimal('bobot_salah', 5, 2)->default(0.00);
            $table->decimal('tingkat_kesulitan', 5, 2)->default(0.00);
            $table->decimal('daya_beda', 5, 2)->default(1.00);
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->index(['topik_materi_id', 'is_aktif']);
        });

        Schema::create('opsi_jawaban', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->char('label', 1);
            $table->text('isi_html');
            $table->boolean('is_benar')->default(false);
            $table->unsignedTinyInteger('poin_opsi')->default(0);
            $table->timestamps();

            $table->unique(['soal_id', 'label']);
        });

        Schema::create('paket_soal', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('paket_tryout_id')->constrained('paket_tryout')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->unsignedSmallInteger('nomor_urut');
            $table->timestamps();

            $table->unique(['paket_tryout_id', 'nomor_urut']);
            $table->unique(['paket_tryout_id', 'soal_id']);
        });

        Schema::create('statistik_soal_global', function (Blueprint $table): void {
            $table->foreignId('soal_id')->primary()->constrained('soal')->cascadeOnDelete();
            $table->unsignedInteger('total_sampel')->default(0);
            $table->decimal('persen_benar', 5, 2)->default(0.00);
            $table->decimal('persen_lewati', 5, 2)->default(0.00);
            $table->unsignedSmallInteger('rata_waktu_detik')->default(35);
            $table->unsignedSmallInteger('rata_waktu_topper_detik')->default(28);
            $table->timestamp('diperbarui_pada')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statistik_soal_global');
        Schema::dropIfExists('paket_soal');
        Schema::dropIfExists('opsi_jawaban');
        Schema::dropIfExists('soal');
        Schema::dropIfExists('paket_tryout');
    }
};
