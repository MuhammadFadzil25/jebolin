<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('google_id', 64)->nullable()->unique()->after('email');
            $table->string('avatar_url', 255)->nullable()->after('google_id');
        });

        Schema::table('ulasan_alumni', function (Blueprint $table): void {
            $table->string('foto_cutout_path', 160)->nullable()->after('nama_tampil');
        });

        Schema::create('perbandingan_materi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jalur_ujian_id')->constrained('jalur_ujian')->cascadeOnDelete();
            $table->string('subtes_kode', 20);
            $table->string('nama_modul', 140);
            $table->unsignedSmallInteger('tahun_lama')->default(2024);
            $table->string('materi_lama', 255);
            $table->unsignedSmallInteger('tahun_baru')->default(2026);
            $table->string('materi_baru', 255);
            $table->string('status_perubahan', 25)->default('tetap');
            $table->text('catatan_analis')->nullable();
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['jalur_ujian_id', 'subtes_kode', 'urutan'], 'perbandingan_jalur_subtes_idx');
        });

        Schema::create('aksi_nyata', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->string('judul', 150);
            $table->string('kategori', 50);
            $table->text('ringkasan');
            $table->string('dampak_angka', 80);
            $table->date('tanggal_kegiatan');
            $table->string('lokasi', 120);
            $table->boolean('is_tampil')->default(true);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['is_tampil', 'urutan']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aksi_nyata');
        Schema::dropIfExists('perbandingan_materi');

        Schema::table('ulasan_alumni', function (Blueprint $table): void {
            $table->dropColumn('foto_cutout_path');
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['google_id', 'avatar_url']);
        });
    }
};
