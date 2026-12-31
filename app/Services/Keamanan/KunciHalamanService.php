<?php

namespace App\Services\Keamanan;

use App\Models\KunciHalamanPublik;
use App\Models\LogAktivitas;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class KunciHalamanService
{
    public const CACHE_KEY = 'jebolin:kunci_halaman_publik:v1';

    /** @var array<int, array{kunci: string, nama_halaman: string, grup: string, path_url: string, terkunci: bool, pesan_kunci: string}> */
    public const DAFTAR_DEFAULT = [
        // Second Navbar — Default TERKUNCI sampai Admin IT membuka satu per satu
        [
            'kunci' => 'jalur_cpns',
            'nama_halaman' => 'jebolinASN (CPNS)',
            'grup' => 'second_navbar',
            'path_url' => '/cpns',
            'terkunci' => true,
            'pesan_kunci' => 'Halaman jebolinASN sedang disiapkan dan akan segera dibuka kembali.',
        ],
        [
            'kunci' => 'jalur_bumn',
            'nama_halaman' => 'jebolinBUMN',
            'grup' => 'second_navbar',
            'path_url' => '/bumn',
            'terkunci' => true,
            'pesan_kunci' => 'Halaman jebolinBUMN sedang disiapkan dan akan segera dibuka.',
        ],
        [
            'kunci' => 'jalur_pppk',
            'nama_halaman' => 'jebolinPPPK',
            'grup' => 'second_navbar',
            'path_url' => '/pppk',
            'terkunci' => true,
            'pesan_kunci' => 'Halaman jebolinPPPK sedang disiapkan dan akan segera dibuka.',
        ],
        [
            'kunci' => 'jalur_kedinasan',
            'nama_halaman' => 'jebolinKedinasan',
            'grup' => 'second_navbar',
            'path_url' => '/kedinasan',
            'terkunci' => true,
            'pesan_kunci' => 'Halaman jebolinKedinasan sedang disiapkan dan akan segera dibuka.',
        ],
        [
            'kunci' => 'jalur_utbk',
            'nama_halaman' => 'jebolinPTN (UTBK)',
            'grup' => 'second_navbar',
            'path_url' => '/utbk',
            'terkunci' => true,
            'pesan_kunci' => 'Halaman jebolinPTN sedang disiapkan dan akan segera dibuka.',
        ],

        // First Navbar — Default TERBUKA
        [
            'kunci' => 'beranda',
            'nama_halaman' => 'Beranda Utama',
            'grup' => 'first_navbar',
            'path_url' => '/',
            'terkunci' => false,
            'pesan_kunci' => 'Beranda sedang dalam pembaruan singkat. Silakan kembali beberapa saat lagi.',
        ],
        [
            'kunci' => 'materi',
            'nama_halaman' => 'Materi',
            'grup' => 'first_navbar',
            'path_url' => '/materi',
            'terkunci' => false,
            'pesan_kunci' => 'Halaman Materi sedang diperbarui oleh tim konten.',
        ],
        [
            'kunci' => 'cek_formasi',
            'nama_halaman' => 'Cek Formasi',
            'grup' => 'first_navbar',
            'path_url' => '/cek-formasi',
            'terkunci' => false,
            'pesan_kunci' => 'Halaman Cek Formasi sedang disinkronkan.',
        ],
        [
            'kunci' => 'kalkulator',
            'nama_halaman' => 'Kalkulator SKD + SKB',
            'grup' => 'first_navbar',
            'path_url' => '/kalkulator-skd-skb',
            'terkunci' => false,
            'pesan_kunci' => 'Kalkulator SKD + SKB sedang dalam pembaruan.',
        ],
        [
            'kunci' => 'alumni',
            'nama_halaman' => 'Alumni',
            'grup' => 'first_navbar',
            'path_url' => '/alumni',
            'terkunci' => false,
            'pesan_kunci' => 'Halaman Alumni sedang diperbarui.',
        ],
        [
            'kunci' => 'aksi_nyata',
            'nama_halaman' => 'Aksi Nyata',
            'grup' => 'first_navbar',
            'path_url' => '/aksi-nyata',
            'terkunci' => false,
            'pesan_kunci' => 'Halaman Aksi Nyata sedang diperbarui.',
        ],
        [
            'kunci' => 'produk',
            'nama_halaman' => 'Produk',
            'grup' => 'first_navbar',
            'path_url' => '/produk',
            'terkunci' => false,
            'pesan_kunci' => 'Halaman Produk sedang diperbarui.',
        ],
    ];

    public function sinkronkanDefault(): void
    {
        if (! Schema::hasTable('kunci_halaman_publik')) {
            return;
        }

        foreach (self::DAFTAR_DEFAULT as $item) {
            KunciHalamanPublik::query()->firstOrCreate(
                ['kunci' => $item['kunci']],
                $item,
            );
        }

        $this->invalidateCache();
    }

    /** @return array<string, array{kunci: string, nama_halaman: string, grup: string, path_url: string, terkunci: bool, pesan_kunci: string}> */
    public function petaStatus(): array
    {
        $petaDefault = [];
        foreach (self::DAFTAR_DEFAULT as $item) {
            $petaDefault[$item['kunci']] = $item;
        }

        if (! Schema::hasTable('kunci_halaman_publik')) {
            return $petaDefault;
        }

        /** @var array<string, array{kunci: string, nama_halaman: string, grup: string, path_url: string, terkunci: bool, pesan_kunci: string}> */
        return Cache::remember(self::CACHE_KEY, now()->addHour(), function () use ($petaDefault): array {
            $rows = KunciHalamanPublik::query()->get();
            if ($rows->isEmpty()) {
                return $petaDefault;
            }

            $hasil = $petaDefault;
            foreach ($rows as $row) {
                $hasil[$row->kunci] = [
                    'kunci' => (string) $row->kunci,
                    'nama_halaman' => (string) $row->nama_halaman,
                    'grup' => (string) $row->grup,
                    'path_url' => (string) $row->path_url,
                    'terkunci' => (bool) $row->terkunci,
                    'pesan_kunci' => (string) ($row->pesan_kunci ?? 'Halaman ini sedang dikunci sementara oleh pengelola.'),
                ];
            }

            return $hasil;
        });
    }

    /** @return array{kunci: string, nama_halaman: string, grup: string, path_url: string, terkunci: bool, pesan_kunci: string}|null */
    public function ambilDetail(string $kunci): ?array
    {
        return $this->petaStatus()[$kunci] ?? null;
    }

    public function adalahTerkunci(string $kunci): bool
    {
        return (bool) ($this->ambilDetail($kunci)['terkunci'] ?? false);
    }

    /** @return array<int, array{kunci: string, nama_halaman: string, grup: string, path_url: string, terkunci: bool, pesan_kunci: string, updated_at: ?string, pengubah: ?string}> */
    public function daftarSemua(): array
    {
        $this->sinkronkanDefault();

        $urutan = array_column(self::DAFTAR_DEFAULT, 'kunci');

        return KunciHalamanPublik::query()
            ->with('diperbaruiOleh:id,name')
            ->get()
            ->sortBy(fn (KunciHalamanPublik $r): int => array_search($r->kunci, $urutan, true) !== false ? (int) array_search($r->kunci, $urutan, true) : 999)
            ->values()
            ->map(fn (KunciHalamanPublik $r): array => [
                'kunci' => (string) $r->kunci,
                'nama_halaman' => (string) $r->nama_halaman,
                'grup' => (string) $r->grup,
                'path_url' => (string) $r->path_url,
                'terkunci' => (bool) $r->terkunci,
                'pesan_kunci' => (string) ($r->pesan_kunci ?? ''),
                'updated_at' => $r->updated_at?->translatedFormat('d M Y, H:i'),
                'pengubah' => $r->diperbaruiOleh?->name,
            ])
            ->all();
    }

    public function ubahStatus(string $kunci, bool $terkunci, ?string $pesan, User $actor, string $ip): KunciHalamanPublik
    {
        $this->sinkronkanDefault();

        $item = KunciHalamanPublik::query()->where('kunci', $kunci)->firstOrFail();
        $item->update([
            'terkunci' => $terkunci,
            'pesan_kunci' => filled($pesan) ? trim((string) $pesan) : $item->pesan_kunci,
            'diperbarui_oleh' => $actor->id,
        ]);

        LogAktivitas::create([
            'actor_id' => $actor->id,
            'role_aktif' => $actor->role_slug->value,
            'aksi' => 'admin_kunci_halaman',
            'objek_tipe' => 'halaman_publik',
            'objek_id' => $item->id,
            'ringkasan_json' => [
                'kunci' => $item->kunci,
                'nama_halaman' => $item->nama_halaman,
                'terkunci' => $terkunci,
                'status' => 'berhasil',
            ],
            'ip_address' => $ip,
            'dibuat_pada' => now(),
        ]);

        $this->invalidateCache();

        return $item;
    }

    public function ubahStatusGrup(string $grup, bool $terkunci, User $actor, string $ip): int
    {
        $this->sinkronkanDefault();

        $jumlah = KunciHalamanPublik::query()
            ->where('grup', $grup)
            ->update([
                'terkunci' => $terkunci,
                'diperbarui_oleh' => $actor->id,
                'updated_at' => now(),
            ]);

        LogAktivitas::create([
            'actor_id' => $actor->id,
            'role_aktif' => $actor->role_slug->value,
            'aksi' => 'admin_kunci_halaman',
            'objek_tipe' => 'grup_halaman_publik',
            'objek_id' => null,
            'ringkasan_json' => [
                'grup' => $grup,
                'terkunci' => $terkunci,
                'jumlah_diubah' => $jumlah,
                'status' => 'berhasil',
            ],
            'ip_address' => $ip,
            'dibuat_pada' => now(),
        ]);

        $this->invalidateCache();

        return $jumlah;
    }

    public function invalidateCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
