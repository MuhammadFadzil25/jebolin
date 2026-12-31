<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('akses_paket_user')) {
            Schema::create('akses_paket_user', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('paket_tryout_id')->constrained('paket_tryout')->cascadeOnDelete();
                $table->foreignId('transaksi_pembayaran_id')->nullable()->constrained('transaksi_pembayaran')->nullOnDelete();
                $table->string('sumber', 30)->default('pembelian');
                $table->timestamp('aktif_mulai')->nullable();
                $table->timestamp('aktif_sampai')->nullable();
                $table->timestamps();

                $table->unique(['user_id', 'paket_tryout_id']);
            });
        }

        if (! Schema::hasTable('laporan_soal')) {
            Schema::create('laporan_soal', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('soal_id')->constrained('soal')->cascadeOnDelete();
                $table->foreignId('sesi_ujian_id')->nullable()->constrained('sesi_ujian')->nullOnDelete();
                $table->string('kategori', 40);
                $table->text('catatan');
                $table->string('status', 25)->default('menunggu')->index();
                $table->foreignId('ditinjau_oleh')->nullable()->constrained('users')->nullOnDelete();
                $table->text('catatan_admin')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('transaksi_pembayaran', function (Blueprint $table): void {
            if (! Schema::hasColumn('transaksi_pembayaran', 'paket_tryout_id')) {
                $table->foreignId('paket_tryout_id')->nullable()->after('user_id')->constrained('paket_tryout')->nullOnDelete();
            }
            if (! Schema::hasColumn('transaksi_pembayaran', 'meta_json')) {
                $table->json('meta_json')->nullable()->after('payload_qris');
            }
            if (! Schema::hasColumn('transaksi_pembayaran', 'diverifikasi_oleh')) {
                $table->foreignId('diverifikasi_oleh')->nullable()->after('status')->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('transaksi_pembayaran', 'catatan_verifikasi')) {
                $table->string('catatan_verifikasi', 255)->nullable()->after('diverifikasi_oleh');
            }
        });

        Schema::table('paket_tryout', function (Blueprint $table): void {
            if (! Schema::hasColumn('paket_tryout', 'kategori_produk')) {
                $table->string('kategori_produk', 30)->default('tryout')->index()->after('tipe');
            }
            if (! Schema::hasColumn('paket_tryout', 'is_tryout_akbar')) {
                $table->boolean('is_tryout_akbar')->default(false)->index()->after('kategori_produk');
            }
            if (! Schema::hasColumn('paket_tryout', 'event_mulai_pada')) {
                $table->timestamp('event_mulai_pada')->nullable()->after('is_tryout_akbar');
            }
            if (! Schema::hasColumn('paket_tryout', 'event_selesai_pada')) {
                $table->timestamp('event_selesai_pada')->nullable()->after('event_mulai_pada');
            }
        });

        Schema::table('formasi_seleksi', function (Blueprint $table): void {
            if (! Schema::hasColumn('formasi_seleksi', 'provinsi')) {
                $table->string('provinsi', 80)->nullable()->index()->after('lokasi_penempatan');
            }
            if (! Schema::hasColumn('formasi_seleksi', 'kabupaten_kota')) {
                $table->string('kabupaten_kota', 120)->nullable()->index()->after('provinsi');
            }
            if (! Schema::hasColumn('formasi_seleksi', 'region')) {
                $table->string('region', 40)->nullable()->index()->after('kabupaten_kota');
            }
        });

        Schema::table('buku_kesalahan', function (Blueprint $table): void {
            if (! Schema::hasColumn('buku_kesalahan', 'tahap_penguasaan')) {
                $table->unsignedTinyInteger('tahap_penguasaan')->default(0)->after('sudah_dikuasai');
            }
            if (! Schema::hasColumn('buku_kesalahan', 'jadwal_ulang_berikutnya')) {
                $table->timestamp('jadwal_ulang_berikutnya')->nullable()->index()->after('tahap_penguasaan');
            }
        });

        Schema::table('opsi_jawaban', function (Blueprint $table): void {
            if (! Schema::hasColumn('opsi_jawaban', 'penjelasan_opsi')) {
                $table->text('penjelasan_opsi')->nullable()->after('poin_opsi');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('laporan_soal');
        Schema::dropIfExists('akses_paket_user');

        Schema::table('transaksi_pembayaran', function (Blueprint $table): void {
            foreach (['paket_tryout_id', 'diverifikasi_oleh'] as $fk) {
                if (Schema::hasColumn('transaksi_pembayaran', $fk)) {
                    $table->dropConstrainedForeignId($fk);
                }
            }
            foreach (['meta_json', 'catatan_verifikasi'] as $col) {
                if (Schema::hasColumn('transaksi_pembayaran', $col)) {
                    $table->dropColumn($col);
                }
            }
        });

        Schema::table('paket_tryout', function (Blueprint $table): void {
            $cols = array_filter(['kategori_produk', 'is_tryout_akbar', 'event_mulai_pada', 'event_selesai_pada'], fn (string $c): bool => Schema::hasColumn('paket_tryout', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('formasi_seleksi', function (Blueprint $table): void {
            $cols = array_filter(['provinsi', 'kabupaten_kota', 'region'], fn (string $c): bool => Schema::hasColumn('formasi_seleksi', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('buku_kesalahan', function (Blueprint $table): void {
            $cols = array_filter(['tahap_penguasaan', 'jadwal_ulang_berikutnya'], fn (string $c): bool => Schema::hasColumn('buku_kesalahan', $c));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        Schema::table('opsi_jawaban', function (Blueprint $table): void {
            if (Schema::hasColumn('opsi_jawaban', 'penjelasan_opsi')) {
                $table->dropColumn('penjelasan_opsi');
            }
        });
    }
};
