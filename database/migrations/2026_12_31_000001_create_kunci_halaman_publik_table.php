<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kunci_halaman_publik', function (Blueprint $table): void {
            $table->id();
            $table->string('kunci', 60)->unique();
            $table->string('nama_halaman', 120);
            $table->string('grup', 30)->index();
            $table->string('path_url', 120);
            $table->boolean('terkunci')->default(false)->index();
            $table->string('pesan_kunci', 255)->nullable();
            $table->foreignId('diperbarui_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kunci_halaman_publik');
    }
};
