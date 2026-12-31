<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pengumuman_dashboard')) {
            Schema::create('pengumuman_dashboard', function (Blueprint $table): void {
                $table->id();
                $table->string('jalur_slug', 30)->default('semua')->index();
                $table->string('judul', 160);
                $table->text('isi');
                $table->string('tipe', 20)->default('info');
                $table->string('tautan_label', 80)->nullable();
                $table->string('tautan_url', 255)->nullable();
                $table->boolean('is_aktif')->default(true)->index();
                $table->unsignedSmallInteger('urutan')->default(1);
                $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('pengumuman_dashboard');
    }
};
