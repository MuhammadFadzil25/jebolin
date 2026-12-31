<?php

namespace App\Console\Commands;

use App\Enums\RoleSlug;
use App\Models\AksiNyata;
use App\Models\FormasiSeleksi;
use App\Models\LogAktivitas;
use App\Models\SesiUjian;
use App\Models\UlasanAlumni;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class SiapProduksiCommand extends Command
{
    protected $signature = 'jebolin:siap-produksi {--force : Jalankan langsung tanpa konfirmasi interaktif}';

    protected $description = 'Membersihkan seluruh akun/data dummy & testing, menonaktifkan formasi sampel lama, mereset statistik palsu, mengisi jenjang_kode, dan memanaskan cache produksi.';

    public function handle(): int
    {
        $this->info('Memulai pembersihan data dummy & persiapan produksi jebolin.com...');

        // 1. Hapus akun dummy & seluruh data turunannya
        $akunDummy = User::query()
            ->where(function ($q): void {
                $q->where('email', 'like', '%@demo.jebolin.test')
                    ->orWhere('email', 'like', '%@jebolin.test')
                    ->orWhere('email', 'demo@jebolin.com');
            })
            ->get(['id', 'email']);

        $jumlahAkunDihapus = 0;
        if ($akunDummy->isNotEmpty()) {
            $dummyIds = $akunDummy->pluck('id')->all();

            DB::transaction(function () use ($dummyIds): void {
                if (Schema::hasTable('log_aktivitas')) {
                    LogAktivitas::whereIn('actor_id', $dummyIds)->delete();
                }

                $sesiIds = SesiUjian::whereIn('user_id', $dummyIds)->pluck('id')->all();
                if ($sesiIds !== []) {
                    if (Schema::hasTable('jawaban_sesi')) {
                        DB::table('jawaban_sesi')->whereIn('sesi_ujian_id', $sesiIds)->delete();
                    }
                    if (Schema::hasTable('laporan_soal')) {
                        DB::table('laporan_soal')->whereIn('sesi_ujian_id', $sesiIds)->delete();
                    }
                }

                foreach (['buku_kesalahan', 'sesi_ujian', 'akses_paket_user', 'transaksi_pembayaran', 'laporan_soal'] as $tabel) {
                    if (Schema::hasTable($tabel)) {
                        DB::table($tabel)->whereIn('user_id', $dummyIds)->delete();
                    }
                }

                if (Schema::hasTable('dompet_kredit')) {
                    $dompetIds = DB::table('dompet_kredit')->whereIn('user_id', $dummyIds)->pluck('id')->all();
                    if ($dompetIds !== [] && Schema::hasTable('mutasi_kredit')) {
                        DB::table('mutasi_kredit')->whereIn('dompet_kredit_id', $dompetIds)->delete();
                    }
                    DB::table('dompet_kredit')->whereIn('user_id', $dummyIds)->delete();
                }

                if (Schema::hasTable('ulasan_alumni')) {
                    DB::table('ulasan_alumni')->whereIn('user_id', $dummyIds)->delete();
                }

                User::whereIn('id', $dummyIds)->delete();
            });

            $jumlahAkunDihapus = count($dummyIds);
        }
        $this->line("  -> Akun dummy/test dihapus: {$jumlahAkunDihapus}");

        // 2. Hapus ulasan alumni & aksi nyata sampel seeder
        $ulasanDihapus = UlasanAlumni::query()->whereNull('user_id')->delete();
        $this->line("  -> Ulasan alumni sampel dihapus: {$ulasanDihapus}");

        $slugAksiDummy = [
            'tryout-akbar-skd-nasional',
            'bedah-kisi-kisi-674-2026',
            'akses-tryout-pejuang-3t',
            'klinik-rombak-buku-kesalahan',
        ];
        $aksiDihapus = AksiNyata::query()->whereIn('slug', $slugAksiDummy)->delete();
        $this->line("  -> Aksi nyata sampel dihapus: {$aksiDihapus}");

        // 3. Bersihkan formasi sampel non-sscasn_2026
        $formasiSampelQuery = FormasiSeleksi::query()->where('sumber_data', '!=', 'sscasn_2026');
        $formasiNonaktif = (clone $formasiSampelQuery)->update(['is_aktif' => false]);
        $formasiDipakaiIds = DB::table('sesi_ujian')->whereNotNull('formasi_seleksi_id')->pluck('formasi_seleksi_id')
            ->merge(DB::table('users')->whereNotNull('formasi_pilihan_id')->pluck('formasi_pilihan_id'))
            ->unique()
            ->all();

        $formasiDihapusQuery = FormasiSeleksi::query()->where('sumber_data', '!=', 'sscasn_2026');
        if ($formasiDipakaiIds !== []) {
            $formasiDihapusQuery->whereNotIn('id', $formasiDipakaiIds);
        }
        $formasiDihapus = $formasiDihapusQuery->delete();
        $this->line("  -> Formasi sampel non-SSCASN dinonaktifkan: {$formasiNonaktif}, dihapus bersih: {$formasiDihapus}");

        // 4. Reset statistik soal global palsu bagi soal yang belum punya jawaban peserta real
        $soalTerjawabIds = Schema::hasTable('jawaban_sesi')
            ? DB::table('jawaban_sesi')->distinct()->pluck('soal_id')->all()
            : [];

        $resetStatQuery = DB::table('statistik_soal_global');
        if ($soalTerjawabIds !== []) {
            $resetStatQuery->whereNotIn('soal_id', $soalTerjawabIds);
        }
        $statDireset = $resetStatQuery->update([
            'total_sampel' => 0,
            'persen_benar' => 0,
            'persen_lewati' => 0,
            'rata_waktu_detik' => 0,
            'rata_waktu_topper_detik' => 0,
            'diperbarui_pada' => now(),
        ]);
        $this->line("  -> Statistik soal direset ke 0 real: {$statDireset} baris");

        // 5. Backfill wilayah + jenjang_kode & panaskan Redis cache
        $this->call('jebolin:backfill-wilayah-formasi');
        $this->call('jebolin:warm-cache');

        // 6. Ringkasan akhir kondisi real database
        $this->newLine();
        $this->info('=== RINGKASAN DATA REAL PRODUKSI ===');
        $this->line('  Total Akun           : '.User::count());
        $this->line('  Akun Peserta Real    : '.User::where('role_slug', RoleSlug::Peserta)->count());
        $this->line('  Sesi Ujian Real      : '.SesiUjian::count());
        $this->line('  Ulasan Alumni Real   : '.UlasanAlumni::count());
        $this->line('  Aksi Nyata Real      : '.AksiNyata::count());
        $this->line('  Formasi Aktif Real   : '.FormasiSeleksi::where('is_aktif', true)->count());

        return self::SUCCESS;
    }
}
