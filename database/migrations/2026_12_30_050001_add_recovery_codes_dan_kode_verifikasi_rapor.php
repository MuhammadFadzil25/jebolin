<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'two_factor_recovery_codes')) {
                $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            }
        });

        Schema::table('sesi_ujian', function (Blueprint $table): void {
            if (! Schema::hasColumn('sesi_ujian', 'kode_verifikasi')) {
                $table->string('kode_verifikasi', 24)->nullable()->unique()->after('alasan_selesai');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'two_factor_recovery_codes')) {
                $table->dropColumn('two_factor_recovery_codes');
            }
        });

        Schema::table('sesi_ujian', function (Blueprint $table): void {
            if (Schema::hasColumn('sesi_ujian', 'kode_verifikasi')) {
                $table->dropColumn('kode_verifikasi');
            }
        });
    }
};
