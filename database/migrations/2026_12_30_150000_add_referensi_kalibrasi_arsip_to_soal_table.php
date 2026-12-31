<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('soal', function (Blueprint $table): void {
            if (! Schema::hasColumn('soal', 'level_kesulitan')) {
                $table->string('level_kesulitan', 20)->default('menengah')->index()->after('daya_beda');
            }
            if (! Schema::hasColumn('soal', 'tahun_referensi')) {
                $table->unsignedSmallInteger('tahun_referensi')->nullable()->index()->after('level_kesulitan');
            }
            if (! Schema::hasColumn('soal', 'sumber_referensi')) {
                $table->string('sumber_referensi', 120)->nullable()->after('tahun_referensi');
            }
            if (! Schema::hasColumn('soal', 'jenis_ujian_referensi')) {
                $table->string('jenis_ujian_referensi', 30)->nullable()->index()->after('sumber_referensi');
            }
            if (! Schema::hasColumn('soal', 'status_arsip')) {
                $table->string('status_arsip', 20)->default('aktif')->index()->after('jenis_ujian_referensi');
            }
            if (! Schema::hasColumn('soal', 'diarsipkan_pada')) {
                $table->timestamp('diarsipkan_pada')->nullable()->after('status_arsip');
            }
            if (! Schema::hasColumn('soal', 'catatan_kurasi')) {
                $table->text('catatan_kurasi')->nullable()->after('diarsipkan_pada');
            }
        });

        Schema::table('soal', function (Blueprint $table): void {
            $table->index(
                ['jenis_ujian_referensi', 'tahun_referensi', 'level_kesulitan', 'status_arsip'],
                'soal_referensi_arsip_idx'
            );
        });
    }

    public function down(): void
    {
        Schema::table('soal', function (Blueprint $table): void {
            $table->dropIndex('soal_referensi_arsip_idx');

            $kolom = [
                'catatan_kurasi',
                'diarsipkan_pada',
                'status_arsip',
                'jenis_ujian_referensi',
                'sumber_referensi',
                'tahun_referensi',
                'level_kesulitan',
            ];

            foreach ($kolom as $nama) {
                if (Schema::hasColumn('soal', $nama)) {
                    $table->dropColumn($nama);
                }
            }
        });
    }
};
