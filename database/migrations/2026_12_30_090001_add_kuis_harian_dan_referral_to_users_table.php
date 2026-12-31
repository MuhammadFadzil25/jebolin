<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'notif_kuis_harian_email')) {
                $table->boolean('notif_kuis_harian_email')->default(true)->after('notif_update_formasi');
            }
            if (! Schema::hasColumn('users', 'notif_kuis_harian_wa')) {
                $table->boolean('notif_kuis_harian_wa')->default(false)->after('notif_kuis_harian_email');
            }
            if (! Schema::hasColumn('users', 'direferensikan_oleh_id')) {
                $table->foreignId('direferensikan_oleh_id')
                    ->nullable()
                    ->after('kode_referral')
                    ->constrained('users')
                    ->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'direferensikan_oleh_id')) {
                $table->dropConstrainedForeignId('direferensikan_oleh_id');
            }
            foreach (['notif_kuis_harian_email', 'notif_kuis_harian_wa'] as $kolom) {
                if (Schema::hasColumn('users', $kolom)) {
                    $table->dropColumn($kolom);
                }
            }
        });
    }
};
