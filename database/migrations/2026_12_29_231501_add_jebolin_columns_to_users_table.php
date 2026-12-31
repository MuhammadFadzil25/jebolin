<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role_slug', 30)->default('peserta')->after('password')->index();
            $table->string('kode_referral', 20)->nullable()->unique()->after('role_slug');
            $table->boolean('is_active')->default(true)->after('kode_referral');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn(['role_slug', 'kode_referral', 'is_active']);
        });
    }
};
