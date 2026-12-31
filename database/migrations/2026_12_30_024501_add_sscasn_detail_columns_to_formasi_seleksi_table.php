<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE formasi_seleksi
                MODIFY nama_instansi VARCHAR(220) NOT NULL,
                MODIFY nama_jabatan VARCHAR(255) NOT NULL,
                MODIFY kualifikasi_pendidikan TEXT NULL,
                MODIFY lokasi_penempatan TEXT NULL');
        }

        Schema::table('formasi_seleksi', function (Blueprint $table): void {
            $table->string('event_id', 64)->nullable()->after('kode_eksternal');
            $table->string('nama_event', 180)->nullable()->after('event_id');
            $table->string('jenis_pengadaan', 60)->nullable()->after('nama_event');
            $table->string('jenis_formasi', 100)->nullable()->after('jenis_pengadaan');
            $table->string('jabatan_kode', 50)->nullable()->after('jenis_formasi');
            $table->string('group_pendidikan', 255)->nullable()->after('nama_jabatan');
            $table->boolean('is_disabilitas')->default(false)->after('lokasi_penempatan');
            $table->unsignedSmallInteger('usia_min')->nullable()->after('kuota');
            $table->unsignedSmallInteger('usia_max')->nullable()->after('usia_min');
            $table->text('jobdesc')->nullable()->after('gaji_max');
            $table->boolean('is_butuh_str')->default(false)->after('jobdesc');
            $table->json('persyaratan_json')->nullable()->after('is_butuh_str');

            $table->index(['jalur_ujian_id', 'is_aktif', 'nama_instansi'], 'formasi_jalur_aktif_instansi_idx');
            $table->index('jenis_formasi');
            $table->index('jenis_pengadaan');
        });
    }

    public function down(): void
    {
        Schema::table('formasi_seleksi', function (Blueprint $table): void {
            $table->dropIndex('formasi_jalur_aktif_instansi_idx');
            $table->dropIndex(['jenis_formasi']);
            $table->dropIndex(['jenis_pengadaan']);

            $table->dropColumn([
                'event_id',
                'nama_event',
                'jenis_pengadaan',
                'jenis_formasi',
                'jabatan_kode',
                'group_pendidikan',
                'is_disabilitas',
                'usia_min',
                'usia_max',
                'jobdesc',
                'is_butuh_str',
                'persyaratan_json',
            ]);
        });
    }
};
