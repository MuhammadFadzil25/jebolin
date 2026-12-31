<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('tempat_tinggal', 120)->nullable()->after('name');
            $table->string('provinsi_domisili', 80)->nullable()->after('tempat_tinggal');
            $table->date('tanggal_lahir')->nullable()->after('provinsi_domisili');
            $table->string('no_hp', 25)->nullable()->after('tanggal_lahir');
            $table->string('universitas', 160)->nullable()->after('jenjang_pendidikan');
            $table->string('email_otp_hash', 255)->nullable()->after('email_verified_at');
            $table->timestamp('email_otp_expires_at')->nullable()->after('email_otp_hash');
            $table->boolean('two_factor_enabled')->default(false)->after('email_otp_expires_at');
            $table->string('two_factor_method', 20)->default('totp')->after('two_factor_enabled');
            $table->text('two_factor_secret')->nullable()->after('two_factor_method');
            $table->boolean('notif_peringkat_turun')->default(true)->after('two_factor_secret');
            $table->boolean('notif_hasil_tryout')->default(true)->after('notif_peringkat_turun');
            $table->boolean('notif_update_formasi')->default(true)->after('notif_hasil_tryout');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'tempat_tinggal',
                'provinsi_domisili',
                'tanggal_lahir',
                'no_hp',
                'universitas',
                'email_otp_hash',
                'email_otp_expires_at',
                'two_factor_enabled',
                'two_factor_method',
                'two_factor_secret',
                'notif_peringkat_turun',
                'notif_hasil_tryout',
                'notif_update_formasi',
            ]);
        });
    }
};
