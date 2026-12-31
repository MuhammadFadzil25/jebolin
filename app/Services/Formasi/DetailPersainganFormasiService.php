<?php

namespace App\Services\Formasi;

use App\Models\FormasiSeleksi;
use App\Models\StatistikInstansiCasn;
use App\Models\User;
use App\Services\Peringkat\PapanPeringkatService;
use Illuminate\Support\Facades\Cache;

class DetailPersainganFormasiService
{
    private readonly ReferensiDataCasnService $referensiService;

    public function __construct(
        private readonly PapanPeringkatService $papanPeringkatService,
        private readonly AmbangAmanFormasiService $ambangAmanService,
        ?ReferensiDataCasnService $referensiService = null,
    ) {
        $this->referensiService = $referensiService ?? app(ReferensiDataCasnService::class);
    }

    /**
     * @return array<string, mixed>
     */
    public function ambilUntukFormasi(FormasiSeleksi $formasi, ?User $userAktif = null): array
    {
        $formasi->loadMissing('jalurUjian:id,slug,label');

        $versi = (int) Cache::get("jebolin:detail_persaingan_formasi:{$formasi->id}:versi", 1);
        $cacheKey = "jebolin:detail_persaingan_formasi:{$formasi->id}:v{$versi}";

        /** @var array{total_pemilih: int, total_pemilih_instansi: int, total_pemilih_provinsi: int, sebaran_provinsi: list<array{provinsi: string, jumlah: int, persen: int}>} $agregat */
        $agregat = Cache::remember($cacheKey, now()->addMinutes(5), function () use ($formasi): array {
            $totalPemilih = User::query()
                ->where('formasi_pilihan_id', $formasi->id)
                ->where('is_active', true)
                ->count();

            $totalPemilihInstansi = User::query()
                ->where('is_active', true)
                ->whereHas('formasiPilihan', fn ($q) => $q->where('nama_instansi', $formasi->nama_instansi))
                ->count();

            $totalPemilihProvinsi = filled($formasi->provinsi)
                ? User::query()
                    ->where('is_active', true)
                    ->where(function ($q) use ($formasi): void {
                        $q->where('provinsi_domisili', $formasi->provinsi)
                            ->orWhereHas('formasiPilihan', fn ($fq) => $fq->where('provinsi', $formasi->provinsi));
                    })
                    ->count()
                : 0;

            $rawSebaran = User::query()
                ->selectRaw("COALESCE(NULLIF(provinsi_domisili, ''), 'Belum Mengisi Provinsi') as provinsi, COUNT(*) as jumlah")
                ->where('formasi_pilihan_id', $formasi->id)
                ->where('is_active', true)
                ->groupByRaw("COALESCE(NULLIF(provinsi_domisili, ''), 'Belum Mengisi Provinsi')")
                ->orderByDesc('jumlah')
                ->limit(15)
                ->get();

            $pembagi = max(1, $totalPemilih);
            $sebaranProvinsi = $rawSebaran->map(fn ($row): array => [
                'provinsi' => (string) $row->provinsi,
                'jumlah' => (int) $row->jumlah,
                'persen' => (int) round(((int) $row->jumlah / $pembagi) * 100),
            ])->values()->all();

            return [
                'total_pemilih' => $totalPemilih,
                'total_pemilih_instansi' => $totalPemilihInstansi,
                'total_pemilih_provinsi' => $totalPemilihProvinsi,
                'sebaran_provinsi' => $sebaranProvinsi,
            ];
        });

        $leaderboard = $this->papanPeringkatService->ambilPeringkatFormasi($formasi, $userAktif, 10);
        // Rata-rata SELURUH peserta sesi bersih di formasi ini (bukan hanya Top 10!)
        $statistikRata = $this->papanPeringkatService->ambilRataSkorFormasi($formasi);
        $ambangAman = $this->ambangAmanService->hitung(
            $formasi,
            $userAktif,
            $statistikRata['rata'],
            $statistikRata['total'],
        );

        $statInstansi = $this->referensiService->cariStatistikInstansi($formasi->nama_instansi);
        $simulasiThpBps = $this->referensiService->hitungSimulasiThpBps($formasi, $statInstansi);
        $totalPemilih = $agregat['total_pemilih'];

        return [
            'statistik_persaingan' => [
                'total_pemilih' => $totalPemilih,
                'total_pemilih_instansi' => $agregat['total_pemilih_instansi'],
                'total_pemilih_provinsi' => $agregat['total_pemilih_provinsi'],
                'sebaran_provinsi' => $agregat['sebaran_provinsi'],
                'leaderboard' => $leaderboard,
                'rata_skor_seluruh_peserta' => $statistikRata['rata'],
                'total_sampel_skor' => $statistikRata['total'],
                'label_sumber_data' => $totalPemilih > 0
                    ? "Live Internal jebolin.com ({$totalPemilih} pemilih) · Acuan BKN 2024 & 2026"
                    : 'Acuan BKN 2024 & 2026 · Komunitas jebolin.com (belum ada pemilih di jabatan persis ini)',
            ],
            'ambang_aman_2024' => $ambangAman,
            'riwayat_2024' => $ambangAman['riwayat_2024'] ?? null,
            'statistik_bkn_2026' => $ambangAman['statistik_bkn_2026'] ?? null,
            'proyeksi_2027' => $ambangAman['proyeksi_2027'] ?? null,
            'simulasi_thp_bps' => $simulasiThpBps,
            'kisi_skb' => $this->bangunKisiSkb($formasi, $statInstansi),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function bangunKisiSkb(FormasiSeleksi $formasi, ?StatistikInstansiCasn $statInstansi = null): array
    {
        $jalurSlug = strtolower((string) ($formasi->jalurUjian?->slug ?? 'cpns'));
        $instansiLower = strtolower($formasi->nama_instansi);
        $jabatanLower = strtolower($formasi->nama_jabatan);

        if ($jalurSlug === 'bumn') {
            return [
                'ringkasan' => 'Setelah Tahap 1 (TKD & AKHLAK), peserta umumnya menghadapi Tes Bahasa Inggris, Learning Agility, serta Wawancara/User Test sesuai BUMN tujuan.',
                'bobot_label' => 'Tahapan Gugur Berjenjang',
                'format_skb' => 'tahapan_bumn',
                'format_skb_label' => 'TKD + AKHLAK + TBI + User',
                'skb_menggugurkan' => true,
                'nomor_surat' => null,
                'komponen' => [
                    ['judul' => 'Bahasa Inggris & Learning Agility', 'keterangan' => 'Fokus reading comprehension, structure, dan adaptabilitas situasi kerja.'],
                    ['judul' => 'Tes Teknis / Kemampuan Bidang', 'keterangan' => 'Menyesuaikan rumpun fungsi jabatan (IT, Keuangan, Engineering, ODP).'],
                    ['judul' => 'Wawancara User & HC', 'keterangan' => 'Menggali pengalaman nyata dengan kerangka STAR dan keselarasan AKHLAK.'],
                ],
                'langkah_persiapan' => [
                    'Siapkan 5 cerita pengalaman pencapaian menggunakan metode STAR.',
                    'Pelajari laporan tahunan dan program strategis terbaru '.$formasi->nama_instansi.'.',
                    'Latih kecepatan reading Bahasa Inggris 20–30 menit setiap hari.',
                    'Tinjau ulang kompetensi dasar sesuai jabatan '.$formasi->nama_jabatan.'.',
                ],
                'kemampuan_umum' => [],
                'kemampuan_khusus' => [],
                'regulasi_utama' => [],
            ];
        }

        if ($jalurSlug === 'pppk') {
            return [
                'ringkasan' => 'Seleksi PPPK menekankan nilai Kompetensi Teknis Jabatan serta pemenuhan ambang batas Manajerial, Sosiokultural, dan Wawancara.',
                'bobot_label' => 'Fokus Utama Teknis Jabatan',
                'format_skb' => 'full_cat',
                'format_skb_label' => 'Full CAT PPPK',
                'skb_menggugurkan' => false,
                'nomor_surat' => null,
                'komponen' => [
                    ['judul' => 'CAT Kompetensi Teknis', 'keterangan' => '90 butir soal sesuai standar jabatan fungsional atau pelaksana.'],
                    ['judul' => 'Manajerial & Sosiokultural', 'keterangan' => 'Studi kasus kepemimpinan, koordinasi tim, dan keberagaman.'],
                    ['judul' => 'Wawancara Integritas', 'keterangan' => 'Penilaian moralitas, kejujuran, dan komitmen layanan publik.'],
                ],
                'langkah_persiapan' => [
                    'Kuasai regulasi & SOP utama jabatan '.$formasi->nama_jabatan.'.',
                    'Latih soal studi kasus pelayanan publik berbasis skala nilai 1–4.',
                    'Pastikan dokumen wajib (seperti STR bila disyaratkan) masih berlaku.',
                    'Review kembali hasil subtes terlemah di Klinik Evaluasi.',
                ],
                'kemampuan_umum' => [],
                'kemampuan_khusus' => [],
                'regulasi_utama' => [],
            ];
        }

        $kisiPanrb = $this->referensiService->cariKisiSkbPanrb($formasi->nama_jabatan);

        $komponen = [];
        if ($statInstansi !== null && ! empty($statInstansi->komponen_skb_json)) {
            foreach ($statInstansi->komponen_skb_json as $idx => $teks) {
                $komponen[] = [
                    'judul' => $idx === 0 ? 'Komponen Utama' : 'Komponen Tambahan '.$idx,
                    'keterangan' => (string) $teks,
                ];
            }
        } else {
            $komponen[] = ['judul' => 'CAT SKB Jabatan (BKN)', 'keterangan' => 'Mengukur penguasaan teknis, regulasi, dan tugas pokok '.$formasi->nama_jabatan.'.'];
            $isKesamaptaan = str_contains($instansiLower, 'hukum')
                || str_contains($instansiLower, 'imigrasi')
                || str_contains($instansiLower, 'kejaksaan')
                || str_contains($instansiLower, 'intelijen')
                || str_contains($instansiLower, 'kepolisian')
                || str_contains($jabatanLower, 'penjaga tahanan')
                || str_contains($jabatanLower, 'pemeriksa keimigrasian');
            if ($isKesamaptaan) {
                $komponen[] = ['judul' => 'Kesamaptaan / Kesehatan Fisik', 'keterangan' => 'Formasi di '.$formasi->nama_instansi.' umumnya menyertakan pemeriksaan kesehatan & kebugaran fisik.'];
            } else {
                $komponen[] = ['judul' => 'Wawancara & Psikotes (bila disyaratkan)', 'keterangan' => 'Cek pengumuman resmi instansi apakah Full CAT atau disertai tambahan non-CAT.'];
            }
        }

        $langkah = [
            'Amankan skor SKD di atas target 2027 agar masuk 3× kuota.',
            'Pelajari seluruh poin Kemampuan Umum & Khusus sesuai rumpun jabatan.',
        ];
        if ($statInstansi?->skb_menggugurkan) {
            $langkah[] = 'Siapkan fisik, kesehatan, & psikotes jauh sebelum pengumuman SKD karena bersifat menggugurkan (MS/TMS).';
        }
        if ($kisiPanrb !== null && ! empty($kisiPanrb->regulasi_utama_json)) {
            $langkah[] = 'Prioritaskan regulasi inti: '.implode(' · ', $kisiPanrb->regulasi_utama_json).'.';
        }

        return [
            'ringkasan' => 'Setelah lolos 3× kuota SKD, penentuan kelulusan akhir menggabungkan skor SKD dan SKB dengan komposisi resmi 40% : 60%.',
            'bobot_label' => 'SKD 40% : SKB 60%',
            'format_skb' => $statInstansi?->format_skb ?? 'cat_plus_non_cat',
            'format_skb_label' => $statInstansi?->labelFormatSkb() ?? 'Cek Pengumuman Instansi',
            'skb_menggugurkan' => (bool) ($statInstansi?->skb_menggugurkan ?? false),
            'nomor_surat' => $kisiPanrb?->nomor_surat,
            'nama_jabatan_panrb' => $kisiPanrb?->nama_jabatan_resmi,
            'sumber_panrb' => $kisiPanrb?->sumber_dokumen,
            'kemampuan_umum' => $kisiPanrb?->kemampuan_umum_json ?? [],
            'kemampuan_khusus' => $kisiPanrb?->kemampuan_khusus_json ?? [],
            'regulasi_utama' => $kisiPanrb?->regulasi_utama_json ?? [],
            'komponen' => $komponen,
            'langkah_persiapan' => $langkah,
        ];
    }
}
