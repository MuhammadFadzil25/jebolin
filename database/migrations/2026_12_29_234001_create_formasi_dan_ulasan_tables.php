<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('formasi_seleksi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jalur_ujian_id')->constrained('jalur_ujian')->cascadeOnDelete();
            $table->string('kode_eksternal', 64)->unique();
            $table->string('nama_instansi', 150);
            $table->string('nama_jabatan', 160);
            $table->string('kualifikasi_pendidikan', 180);
            $table->string('lokasi_penempatan', 160);
            $table->unsignedInteger('kuota')->default(1);
            $table->unsignedBigInteger('gaji_min')->nullable();
            $table->unsignedBigInteger('gaji_max')->nullable();
            $table->decimal('skor_aman_estimasi', 6, 2)->default(20.00);
            $table->string('sumber_data', 30)->default('local');
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->index(['jalur_ujian_id', 'is_aktif']);
            $table->index('nama_instansi');
            $table->index('nama_jabatan');
        });

        Schema::create('ulasan_alumni', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('jalur_ujian_id')->constrained('jalur_ujian')->cascadeOnDelete();
            $table->string('nama_tampil', 80);
            $table->string('instansi_tujuan', 140);
            $table->unsignedSmallInteger('tahun_lulus')->nullable();
            $table->unsignedSmallInteger('skor_awal')->nullable();
            $table->unsignedSmallInteger('skor_akhir')->nullable();
            $table->unsignedTinyInteger('rating')->default(5);
            $table->text('komentar');
            $table->boolean('is_terverifikasi')->default(true);
            $table->boolean('is_tampil')->default(true);
            $table->timestamps();

            $table->index(['jalur_ujian_id', 'is_tampil', 'rating']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ulasan_alumni');
        Schema::dropIfExists('formasi_seleksi');
    }
};
