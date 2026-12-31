<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('jalur_fokus_id')->nullable()->after('kode_referral')->constrained('jalur_ujian')->nullOnDelete();
            $table->foreignId('formasi_pilihan_id')->nullable()->after('jalur_fokus_id')->constrained('formasi_seleksi')->nullOnDelete();
        });

        Schema::table('paket_tryout', function (Blueprint $table): void {
            $table->boolean('is_gratis')->default(false)->after('biaya_kredit');
            $table->unsignedTinyInteger('batas_gratis_per_user')->default(1)->after('is_gratis');
            $table->unsignedInteger('harga_rupiah')->default(5000)->after('batas_gratis_per_user');
        });

        Schema::table('sesi_ujian', function (Blueprint $table): void {
            $table->foreignId('formasi_seleksi_id')->nullable()->after('paket_tryout_id')->constrained('formasi_seleksi')->nullOnDelete();
            $table->unsignedTinyInteger('jumlah_pelanggaran')->default(0)->after('persentil_nasional');
            $table->unsignedTinyInteger('maks_pelanggaran')->default(3)->after('jumlah_pelanggaran');
            $table->json('log_pelanggaran_json')->nullable()->after('maks_pelanggaran');
            $table->boolean('integritas_bersih')->default(true)->after('log_pelanggaran_json');
            $table->string('alasan_selesai', 30)->default('manual')->after('integritas_bersih');

            $table->index(['formasi_seleksi_id', 'status', 'integritas_bersih', 'total_skor'], 'sesi_formasi_peringkat_idx');
        });

        Schema::table('dompet_kredit', function (Blueprint $table): void {
            $table->integer('saldo_rupiah')->default(0)->after('saldo_kredit');
        });
    }

    public function down(): void
    {
        Schema::table('dompet_kredit', function (Blueprint $table): void {
            $table->dropColumn('saldo_rupiah');
        });

        Schema::table('sesi_ujian', function (Blueprint $table): void {
            $table->dropIndex('sesi_formasi_peringkat_idx');
            $table->dropConstrainedForeignId('formasi_seleksi_id');
            $table->dropColumn([
                'jumlah_pelanggaran',
                'maks_pelanggaran',
                'log_pelanggaran_json',
                'integritas_bersih',
                'alasan_selesai',
            ]);
        });

        Schema::table('paket_tryout', function (Blueprint $table): void {
            $table->dropColumn(['is_gratis', 'batas_gratis_per_user', 'harga_rupiah']);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('formasi_pilihan_id');
            $table->dropConstrainedForeignId('jalur_fokus_id');
        });
    }
};
