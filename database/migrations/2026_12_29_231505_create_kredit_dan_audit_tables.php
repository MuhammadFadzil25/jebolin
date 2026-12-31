<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dompet_kredit', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->integer('saldo_kredit')->default(0);
            $table->timestamp('diperbarui_pada')->nullable();
        });

        Schema::create('mutasi_kredit', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('dompet_kredit_id')->constrained('dompet_kredit')->cascadeOnDelete();
            $table->string('jenis', 30);
            $table->integer('nominal_kredit');
            $table->integer('saldo_sebelum');
            $table->integer('saldo_sesudah');
            $table->string('referensi_tipe', 40)->nullable();
            $table->unsignedBigInteger('referensi_id')->nullable();
            $table->string('keterangan', 180)->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();

            $table->index(['dompet_kredit_id', 'dibuat_pada']);
        });

        Schema::create('transaksi_pembayaran', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('nomor_invoice', 40)->unique();
            $table->string('idempotency_key', 80)->unique();
            $table->string('jenis_item', 30)->default('paket_kredit');
            $table->unsignedInteger('nominal_rupiah');
            $table->unsignedSmallInteger('jumlah_kredit');
            $table->string('provider', 25)->default('simulasi');
            $table->text('payload_qris')->nullable();
            $table->string('status', 20)->default('menunggu');
            $table->timestamp('dibayar_pada')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('log_aktivitas', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('role_aktif', 30)->nullable();
            $table->string('aksi', 80);
            $table->string('objek_tipe', 60)->nullable();
            $table->unsignedBigInteger('objek_id')->nullable();
            $table->json('ringkasan_json')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('dibuat_pada')->useCurrent();

            $table->index(['actor_id', 'dibuat_pada']);
            $table->index(['objek_tipe', 'objek_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_aktivitas');
        Schema::dropIfExists('transaksi_pembayaran');
        Schema::dropIfExists('mutasi_kredit');
        Schema::dropIfExists('dompet_kredit');
    }
};
