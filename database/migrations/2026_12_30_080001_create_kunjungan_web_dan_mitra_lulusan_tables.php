<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('kunjungan_web')) {
            Schema::create('kunjungan_web', function (Blueprint $table): void {
                $table->id();
                $table->string('ip_address', 45)->index();
                $table->string('path', 255)->index();
                $table->string('method', 10)->default('GET');
                $table->string('referer_host', 180)->nullable()->index();
                $table->string('referer_url', 500)->nullable();
                $table->string('perangkat', 20)->default('Desktop');
                $table->string('user_agent', 255)->nullable();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_klik_cta')->default(false);
                $table->timestamp('dibuat_pada')->index();

                $table->index(['dibuat_pada', 'path'], 'kunjungan_tgl_path_idx');
                $table->index(['dibuat_pada', 'ip_address'], 'kunjungan_tgl_ip_idx');
            });
        }

        if (! Schema::hasTable('mitra_lulusan')) {
            Schema::create('mitra_lulusan', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('jalur_ujian_id')->constrained('jalur_ujian')->cascadeOnDelete();
                $table->string('nama_instansi', 180);
                $table->string('kategori', 40)->default('Instansi');
                $table->string('logo_path', 255)->nullable();
                $table->unsignedInteger('jumlah_lulusan')->default(0);
                $table->boolean('is_tampil')->default(true)->index();
                $table->unsignedSmallInteger('urutan')->default(10);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mitra_lulusan');
        Schema::dropIfExists('kunjungan_web');
    }
};
