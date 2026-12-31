<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sesi_ujian', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('paket_tryout_id')->constrained('paket_tryout')->cascadeOnDelete();
            $table->string('status', 20)->default('berjalan');
            $table->timestamp('mulai_pada');
            $table->timestamp('batas_akhir_pada');
            $table->timestamp('selesai_pada')->nullable();
            $table->decimal('total_skor', 7, 2)->default(0.00);
            $table->decimal('skor_maksimal', 7, 2)->default(0.00);
            $table->json('rincian_subtes_json')->nullable();
            $table->boolean('lulus_ambang_batas')->default(false);
            $table->unsignedTinyInteger('persentil_nasional')->default(50);
            $table->timestamps();

            $table->index(['paket_tryout_id', 'status', 'total_skor']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('jawaban_peserta', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('sesi_ujian_id')->constrained('sesi_ujian')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->foreignId('opsi_terpilih_id')->nullable()->constrained('opsi_jawaban')->nullOnDelete();
            $table->decimal('skor_diperoleh', 5, 2)->default(0.00);
            $table->boolean('is_benar')->default(false);
            $table->unsignedInteger('durasi_detik')->default(0);
            $table->unsignedSmallInteger('jumlah_ganti_jawaban')->default(0);
            $table->boolean('ganti_benar_ke_salah')->default(false);
            $table->boolean('ditandai_ragu')->default(false);
            $table->json('opsi_dicoret_json')->nullable();
            $table->string('status_evaluasi', 30)->nullable();
            $table->timestamps();

            $table->unique(['sesi_ujian_id', 'soal_id']);
            $table->index(['soal_id', 'is_benar']);
        });

        Schema::create('buku_kesalahan', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
            $table->foreignId('topik_materi_id')->constrained('topik_materi')->cascadeOnDelete();
            $table->foreignId('sumber_sesi_id')->constrained('sesi_ujian')->cascadeOnDelete();
            $table->string('alasan_masuk', 20)->default('salah');
            $table->unsignedSmallInteger('jumlah_salah')->default(1);
            $table->boolean('sudah_dikuasai')->default(false);
            $table->timestamp('terakhir_diulang_pada')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'soal_id']);
            $table->index(['user_id', 'sudah_dikuasai', 'topik_materi_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('buku_kesalahan');
        Schema::dropIfExists('jawaban_peserta');
        Schema::dropIfExists('sesi_ujian');
    }
};
