<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('formasi_seleksi', function (Blueprint $table): void {
            if (! Schema::hasColumn('formasi_seleksi', 'jenjang_kode')) {
                $table->string('jenjang_kode', 24)->nullable()->after('group_pendidikan');
            }
        });

        $this->tambahIndexJikaBelumAda('formasi_seleksi', 'formasi_fast_instansi_idx', ['jalur_ujian_id', 'is_aktif', 'nama_instansi', 'jenjang_kode']);
        $this->tambahIndexJikaBelumAda('formasi_seleksi', 'formasi_fast_geo_idx', ['jalur_ujian_id', 'is_aktif', 'region', 'provinsi', 'kuota']);
        $this->tambahIndexJikaBelumAda('formasi_seleksi', 'formasi_fast_kuota_idx', ['jalur_ujian_id', 'is_aktif', 'kuota']);

        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $adaFulltext = DB::table('information_schema.STATISTICS')
                ->whereRaw('TABLE_SCHEMA = DATABASE()')
                ->where('TABLE_NAME', 'formasi_seleksi')
                ->where('INDEX_NAME', 'formasi_cari_ft')
                ->exists();

            if (! $adaFulltext) {
                DB::statement('ALTER TABLE formasi_seleksi ADD FULLTEXT INDEX formasi_cari_ft (nama_instansi, nama_jabatan, kualifikasi_pendidikan, lokasi_penempatan)');
            }
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $adaFulltext = DB::table('information_schema.STATISTICS')
                ->whereRaw('TABLE_SCHEMA = DATABASE()')
                ->where('TABLE_NAME', 'formasi_seleksi')
                ->where('INDEX_NAME', 'formasi_cari_ft')
                ->exists();

            if ($adaFulltext) {
                DB::statement('ALTER TABLE formasi_seleksi DROP INDEX formasi_cari_ft');
            }
        }

        Schema::table('formasi_seleksi', function (Blueprint $table): void {
            foreach (['formasi_fast_instansi_idx', 'formasi_fast_geo_idx', 'formasi_fast_kuota_idx'] as $idx) {
                try {
                    $table->dropIndex($idx);
                } catch (Throwable) {
                }
            }

            if (Schema::hasColumn('formasi_seleksi', 'jenjang_kode')) {
                $table->dropColumn('jenjang_kode');
            }
        });
    }

    /**
     * @param  list<string>  $columns
     */
    private function tambahIndexJikaBelumAda(string $table, string $indexName, array $columns): void
    {
        if (Schema::getConnection()->getDriverName() === 'mysql') {
            $ada = DB::table('information_schema.STATISTICS')
                ->whereRaw('TABLE_SCHEMA = DATABASE()')
                ->where('TABLE_NAME', $table)
                ->where('INDEX_NAME', $indexName)
                ->exists();

            if ($ada) {
                return;
            }
        }

        Schema::table($table, function (Blueprint $blueprint) use ($columns, $indexName): void {
            $blueprint->index($columns, $indexName);
        });
    }
};
