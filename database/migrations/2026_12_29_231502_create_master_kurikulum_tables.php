<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jalur_ujian', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 30)->unique();
            $table->string('label', 50);
            $table->string('nama_sub_brand', 60);
            $table->string('warna_primer', 16);
            $table->string('warna_aksen', 16);
            $table->string('judul_hero', 140);
            $table->string('metadata_hero', 180);
            $table->string('skala_skor_label', 40);
            $table->string('catatan_paket', 180)->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['is_aktif', 'urutan']);
        });

        Schema::create('subtes_ujian', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jalur_ujian_id')->constrained('jalur_ujian')->cascadeOnDelete();
            $table->string('kode', 20);
            $table->string('nama', 80);
            $table->string('metode_skoring', 25)->default('biner_bkn');
            $table->unsignedSmallInteger('ambang_batas')->default(0);
            $table->unsignedSmallInteger('skor_maksimal')->default(100);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();

            $table->unique(['jalur_ujian_id', 'kode']);
        });

        Schema::create('topik_materi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('subtes_ujian_id')->constrained('subtes_ujian')->cascadeOnDelete();
            $table->string('slug', 80);
            $table->string('nama', 120);
            $table->timestamps();

            $table->unique(['subtes_ujian_id', 'slug']);
        });

        Schema::create('jadwal_seleksi', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('jalur_ujian_id')->constrained('jalur_ujian')->cascadeOnDelete();
            $table->string('judul_tahap', 120);
            $table->string('keterangan', 180)->nullable();
            $table->timestamp('mulai_pada');
            $table->timestamp('selesai_pada')->nullable();
            $table->string('sumber_resmi_url', 255)->nullable();
            $table->boolean('is_aktif')->default(true);
            $table->timestamps();

            $table->index(['jalur_ujian_id', 'is_aktif', 'mulai_pada']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_seleksi');
        Schema::dropIfExists('topik_materi');
        Schema::dropIfExists('subtes_ujian');
        Schema::dropIfExists('jalur_ujian');
    }
};
