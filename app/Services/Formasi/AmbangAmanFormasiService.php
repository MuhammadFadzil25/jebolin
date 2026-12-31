<?php

namespace App\Services\Formasi;

use App\Models\FormasiSeleksi;
use App\Models\StatistikInstansiCasn;
use App\Models\User;

class AmbangAmanFormasiService
{
    private readonly ReferensiDataCasnService $referensiService;

    public function __construct(
        ?ReferensiDataCasnService $referensiService = null,
    ) {
        $this->referensiService = $referensiService ?? app(ReferensiDataCasnService::class);
    }

    /**
     * Hitung Ambang Aman Formasi berbasis data P/L 2024 asli, snapshot BKN 2026, & proyeksi 2027.
     *
     * @return array<string, mixed>
     */
    public function hitung(
        FormasiSeleksi $formasi,
        ?User $user = null,
        ?float $rataSkorLive = null,
        int $totalPesaingLive = 0,
    ): array {
        $formasi->loadMissing('jalurUjian:id,slug');
        $jalurSlug = strtolower((string) ($formasi->jalurUjian?->slug ?? 'cpns'));

        $pgConfig = config('jebolin.passing_grade.'.$jalurSlug, config('jebolin.passing_grade.cpns'));
        $pgDasar = (int) ($pgConfig['skor_min_kumulatif'] ?? 311);
        $skorMaks = (int) ($pgConfig['skor_maks'] ?? 550);

        $jumlahJurusan = $this->hitungJumlahJurusan((string) $formasi->kualifikasi_pendidikan);
        $isEksklusif = $jumlahJurusan > 0 && $jumlahJurusan <= 2;

        $kuota = max(1, (int) $formasi->kuota);
        $boostKuota = match (true) {
            $kuota === 1 => 42,
            $kuota <= 3 => 34,
            $kuota <= 9 => 25,
            $kuota <= 25 => 18,
            default => 12,
        };

        $infoInstansi = $this->profilKeketatanInstansi2024($formasi->nama_instansi);
        $statInstansi = ($jalurSlug === 'cpns' || $jalurSlug === 'kedinasan')
            ? $this->referensiService->cariStatistikInstansi($formasi->nama_instansi)
            : null;
        $riwayatJabatan = ($jalurSlug === 'cpns' || $jalurSlug === 'kedinasan')
            ? $this->referensiService->cariRiwayatSkor2024($formasi)
            : null;

        $boostJurusan = match (true) {
            $jumlahJurusan >= 8 => 18,
            $jumlahJurusan >= 5 => 10,
            $isEksklusif => -12,
            default => 0,
        };

        $jenisUpper = strtoupper((string) ($formasi->jenis_formasi ?? 'UMUM'));
        $boostJenis = 0;
        if (str_contains($jenisUpper, 'DISABILITAS') || $formasi->is_disabilitas) {
            $boostJenis = -25;
        } elseif (str_contains($jenisUpper, 'PAPUA') || str_contains($jenisUpper, 'TERPENCIL') || str_contains($jenisUpper, 'KALIMANTAN')) {
            $boostJenis = -20;
        } elseif (str_contains($jenisUpper, 'CUMLAUDE') || str_contains($jenisUpper, 'LULUSAN TERBAIK')) {
            $boostJenis = 14;
        }

        $rasioEstimasi = max(4, (int) round(
            $infoInstansi['rasio']
            * match (true) {
                $kuota === 1 => 1.35,
                $kuota <= 3 => 1.15,
                $kuota >= 20 => 0.72,
                default => 1.0,
            }
            * match (true) {
                $isEksklusif => 0.55,
                $jumlahJurusan >= 6 => 1.25,
                default => 1.0,
            }
            * ($boostJenis < 0 ? 0.45 : 1.0)
        ));

        $tipeData = 'estimasi_model';
        $riwayatPayload = null;
        $bkn2026Payload = null;
        $proyeksi2027 = null;

        if ($jalurSlug === 'cpns' || $jalurSlug === 'kedinasan') {
            if ($riwayatJabatan !== null) {
                $tipeData = 'pengumuman_resmi_2024';
                $ambang2024 = (int) $riwayatJabatan->skor_pl_median + ($boostJenis < 0 ? $boostJenis : 0);
                $ambang2024 = max(312, min(490, $ambang2024));
                if ($riwayatJabatan->rasio_2024 !== null && $riwayatJabatan->rasio_2024 > 0) {
                    $rasioEstimasi = max(3, (int) round($riwayatJabatan->rasio_2024));
                }
                $sumberAcuan = $riwayatJabatan->sumber_dokumen;
                $riwayatPayload = [
                    'jabatan_acuan' => $riwayatJabatan->nama_jabatan_acuan,
                    'jenjang' => $riwayatJabatan->jenjang,
                    'kuota_2024' => $riwayatJabatan->kuota_2024,
                    'peserta_skd_2024' => $riwayatJabatan->peserta_skd_2024,
                    'rasio_2024' => $riwayatJabatan->rasio_2024,
                    'pl_terendah' => $riwayatJabatan->skor_pl_terendah,
                    'pl_median' => $riwayatJabatan->skor_pl_median,
                    'pl_tertinggi' => $riwayatJabatan->skor_pl_tertinggi,
                    'integrasi_terendah' => $riwayatJabatan->skor_integrasi_terendah,
                    'sumber' => $riwayatJabatan->sumber_dokumen,
                ];
            } elseif ($statInstansi !== null && $statInstansi->pl_median_2024 !== null) {
                $tipeData = 'statistik_instansi_bkn';
                $ambang2024 = (int) $statInstansi->pl_median_2024 + ($boostJenis < 0 ? $boostJenis : 0);
                $ambang2024 = max(315, min(485, $ambang2024));
                if ($statInstansi->rasio_2024 !== null && $statInstansi->rasio_2024 > 0) {
                    $rasioEstimasi = max(3, (int) round($statInstansi->rasio_2024));
                }
                $sumberAcuan = (string) ($statInstansi->sumber_2024 ?: 'Statistik BKN 2024');
                $riwayatPayload = [
                    'jabatan_acuan' => $statInstansi->singkatan ?: $statInstansi->nama_instansi,
                    'jenjang' => 'Lintas Jenjang',
                    'kuota_2024' => $statInstansi->kuota_2024,
                    'peserta_skd_2024' => $statInstansi->pelamar_2024,
                    'rasio_2024' => $statInstansi->rasio_2024,
                    'pl_terendah' => $statInstansi->pl_min_2024,
                    'pl_median' => $statInstansi->pl_median_2024,
                    'pl_tertinggi' => $statInstansi->pl_max_2024,
                    'integrasi_terendah' => null,
                    'sumber' => $sumberAcuan,
                ];
            } else {
                $ambang2024 = max(315, min(485, $pgDasar + $boostKuota + $infoInstansi['boost'] + $boostJurusan + $boostJenis));
                $sumberAcuan = 'Estimasi Model (basis PG 2024 + kuota + jumlah jurusan)';
            }

            if ($totalPesaingLive >= 3 && $rataSkorLive !== null && $rataSkorLive > 0) {
                $ambang = (int) round(($ambang2024 * 0.7) + ($rataSkorLive * 0.3));
                $ambang = max(315, min(490, $ambang));
                $sumberAcuan .= " + Live jebolin.com ({$totalPesaingLive} peserta, 30%)";
            } else {
                $ambang = $ambang2024;
            }

            if ($statInstansi !== null) {
                $trenPersen = ($statInstansi->kuota_2024 && $statInstansi->kuota_2024 > 0 && $statInstansi->kuota_2026 > 0)
                    ? (int) round((($statInstansi->kuota_2026 - $statInstansi->kuota_2024) / $statInstansi->kuota_2024) * 100)
                    : null;

                $bkn2026Payload = [
                    'singkatan' => $statInstansi->singkatan,
                    'kuota_2024' => $statInstansi->kuota_2024,
                    'pelamar_2024' => $statInstansi->pelamar_2024,
                    'rasio_2024' => $statInstansi->rasio_2024,
                    'formasi_2026' => $statInstansi->formasi_2026,
                    'kuota_2026' => $statInstansi->kuota_2026,
                    'pelamar_submit_2026' => $statInstansi->pelamar_submit_2026,
                    'rasio_2026' => $statInstansi->rasio_2026,
                    'tren_kuota_persen' => $trenPersen,
                    'tanggal_snapshot' => $statInstansi->tanggal_snapshot_2026,
                    'format_skb' => $statInstansi->format_skb,
                    'format_skb_label' => $statInstansi->labelFormatSkb(),
                    'skb_menggugurkan' => (bool) $statInstansi->skb_menggugurkan,
                    'sumber_2026' => $statInstansi->sumber_2026,
                ];

                $koreksi2027 = 10;
                if ($trenPersen !== null) {
                    $koreksi2027 = match (true) {
                        $trenPersen >= 100 => -8,
                        $trenPersen >= 25 => 0,
                        $trenPersen <= -40 => 18,
                        default => 10,
                    };
                }
                if ($statInstansi->rasio_2026 !== null && $statInstansi->rasio_2026 >= 60) {
                    $koreksi2027 = max($koreksi2027, 20);
                }

                $target2027 = max($ambang, min($skorMaks - 20, $statInstansi->proyeksi_ambang_2027 ?: ($ambang + $koreksi2027)));
                if ($riwayatJabatan !== null) {
                    $target2027 = max($pgDasar + 15, min($skorMaks - 20, $ambang + $koreksi2027));
                }

                $proyeksi2027 = [
                    'skor_target' => (int) $target2027,
                    'selisih_vs_2024' => (int) ($target2027 - $ambang2024),
                    'tren_kuota_persen' => $trenPersen,
                    'penjelasan' => (string) ($statInstansi->catatan_proyeksi_2027 ?: 'Target aman disesuaikan berdasarkan tren kuota 2024 → 2026 dan keketatan BKN.'),
                ];
            } else {
                $proyeksi2027 = [
                    'skor_target' => min($skorMaks - 20, $ambang + 12),
                    'selisih_vs_2024' => 12,
                    'tren_kuota_persen' => null,
                    'penjelasan' => 'Buffer +12 poin di atas estimasi 2024 untuk mengantisipasi persaingan 2027.',
                ];
            }
        } else {
            $ambang = $formasi->skor_aman_estimasi > 0
                ? (int) round($formasi->skor_aman_estimasi)
                : $pgDasar;
            $sumberAcuan = 'Acuan Standar '.$jalurSlug;
            $proyeksi2027 = [
                'skor_target' => min($skorMaks, $ambang + 5),
                'selisih_vs_2024' => 5,
                'tren_kuota_persen' => null,
                'penjelasan' => 'Target buffer di atas ambang standar jalur '.$jalurSlug.'.',
            ];
        }

        $rasioLabelSumber = ($bkn2026Payload !== null && ($bkn2026Payload['rasio_2026'] ?? null) !== null)
            ? '~1 : '.round((float) $bkn2026Payload['rasio_2026']).' (BKN '.$bkn2026Payload['tanggal_snapshot'].')'
            : "~1 : {$rasioEstimasi} (acuan 2024)";

        $levelKeketatan = match (true) {
            $rasioEstimasi >= 45 || (($bkn2026Payload['rasio_2026'] ?? 0) >= 60) => 'Sangat Ketat',
            $rasioEstimasi >= 28 || (($bkn2026Payload['rasio_2026'] ?? 0) >= 35) => 'Tinggi',
            $rasioEstimasi >= 15 => 'Menengah',
            default => 'Relatif Longgar',
        };

        $alasan = [
            "Kuota {$kuota} kursi → batas SKB resmi 3× kuota ({$kuota} × 3 = ".($kuota * 3).' peserta).',
        ];
        if ($riwayatPayload !== null && $riwayatPayload['pl_terendah'] !== null) {
            $alasan[] = "P/L 2024 acuan ({$riwayatPayload['jabatan_acuan']}): terendah {$riwayatPayload['pl_terendah']} · median {$riwayatPayload['pl_median']} · tertinggi {$riwayatPayload['pl_tertinggi']}.";
        } else {
            $alasan[] = "Profil instansi ({$infoInstansi['label']}) pada statistik BKN 2024.";
        }
        $alasan[] = $isEksklusif
            ? "Eksklusif {$jumlahJurusan} jurusan → potensi persaingan lebih terfokus."
            : ($jumlahJurusan > 0 ? "Terbuka untuk ±{$jumlahJurusan} jurusan/prodi." : 'Kualifikasi mengikuti pengumuman instansi.');

        $redFlags = $this->deteksiRedFlags($formasi, $user, $statInstansi);

        return [
            'ambang_aman' => $ambang,
            'passing_grade_dasar' => $pgDasar,
            'skor_maks' => $skorMaks,
            'level_keketatan' => $levelKeketatan,
            'rasio_estimasi' => $rasioEstimasi,
            'rasio_label' => $rasioLabelSumber,
            'jumlah_jurusan' => $jumlahJurusan,
            'is_eksklusif_jurusan' => $isEksklusif,
            'tipe_data' => $tipeData,
            'sumber_acuan' => $sumberAcuan,
            'riwayat_2024' => $riwayatPayload,
            'statistik_bkn_2026' => $bkn2026Payload,
            'proyeksi_2027' => $proyeksi2027,
            'alasan' => $alasan,
            'red_flags' => $redFlags,
        ];
    }

    public function hitungJumlahJurusan(string $kualifikasi): int
    {
        $teks = trim($kualifikasi);
        if ($teks === '' || stripos($teks, 'semua jurusan') !== false) {
            return 10;
        }

        $pecahan = preg_split('/\s*(?:,|;|\/|\bdan\b|\batau\b)\s*/i', $teks) ?: [];
        $bersih = [];

        foreach ($pecahan as $item) {
            $item = trim($item, " .-()[]\t\n\r\0\x0B");
            if (mb_strlen($item) >= 4) {
                $bersih[strtolower($item)] = true;
            }
        }

        return max(1, count($bersih));
    }

    /**
     * @return array{boost: int, rasio: int, label: string}
     */
    private function profilKeketatanInstansi2024(string $namaInstansi): array
    {
        $lower = strtolower($namaInstansi);
        /** @var array<string, array{boost: int, rasio: int, label: string}> $peta */
        $peta = config('jebolin.riset_bkn_2024.keketatan_instansi', []);

        foreach ($peta as $kataKunci => $nilai) {
            if (str_contains($lower, $kataKunci)) {
                return $nilai;
            }
        }

        return ['boost' => 24, 'rasio' => 26, 'label' => 'Menengah'];
    }

    /**
     * @return list<array{kode: string, tingkat: string, judul: string, keterangan: string}>
     */
    private function deteksiRedFlags(FormasiSeleksi $formasi, ?User $user, ?StatistikInstansiCasn $statInstansi = null): array
    {
        $flags = [];
        $lokasiLower = strtolower((string) $formasi->lokasi_penempatan);
        $instansiLower = strtolower($formasi->nama_instansi);
        $jabatanLower = strtolower($formasi->nama_jabatan);

        if (str_contains($lokasiLower, 'ikn') || str_contains($lokasiLower, 'nusantara') || str_contains($lokasiLower, 'otorita')) {
            $flags[] = [
                'kode' => 'penempatan_ikn',
                'tingkat' => 'peringatan',
                'judul' => 'Potensi Penempatan IKN',
                'keterangan' => 'Lokasi penempatan memuat referensi IKN / Ibu Kota Nusantara. Pastikan kesiapan domisili jangka panjang.',
            ];
        }

        if ($user && filled($user->provinsi_domisili) && filled($formasi->provinsi)) {
            $dom = strtolower(trim($user->provinsi_domisili));
            $prov = strtolower(trim($formasi->provinsi));
            if ($prov !== 'pusat / nasional' && ! str_contains($prov, $dom) && ! str_contains($dom, $prov)) {
                $flags[] = [
                    'kode' => 'luar_domisili',
                    'tingkat' => 'info',
                    'judul' => 'Di Luar Provinsi Domisili',
                    'keterangan' => "Penempatan di {$formasi->provinsi} berbeda dari domisili Anda ({$user->provinsi_domisili}). Pertimbangkan biaya hidup & adaptasi.",
                ];
            }
        }

        if ($formasi->is_butuh_str) {
            $flags[] = [
                'kode' => 'wajib_str',
                'tingkat' => 'penting',
                'judul' => 'Wajib STR Aktif',
                'keterangan' => 'Jabatan ini mensyaratkan Surat Tanda Registrasi (STR) aktif saat seleksi instansi.',
            ];
        }

        if ($statInstansi !== null && $statInstansi->skb_menggugurkan) {
            $komponen = implode(', ', $statInstansi->komponen_skb_json ?? []);
            $flags[] = [
                'kode' => 'skb_non_cat_gugur',
                'tingkat' => 'tinggi',
                'judul' => 'SKB Non-CAT Bersifat Menggugurkan',
                'keterangan' => $komponen !== '' ? "Komponen: {$komponen}." : 'Instansi menerapkan tahapan tambahan dengan sistem gugur (MS/TMS).',
            ];
        } elseif ($statInstansi !== null && $statInstansi->format_skb === 'full_cat') {
            $flags[] = [
                'kode' => 'skb_full_cat',
                'tingkat' => 'positif',
                'judul' => 'Format SKB Full CAT BKN',
                'keterangan' => 'Mayoritas jabatan dinilai 100% dari CAT BKN tanpa tes fisik/psikotes menggugurkan.',
            ];
        } elseif (
            str_contains($instansiLower, 'kementerian luar negeri')
            || str_contains($instansiLower, 'intelijen')
            || str_contains($instansiLower, 'hukum')
            || str_contains($instansiLower, 'imigrasi')
            || str_contains($instansiLower, 'kejaksaan')
            || str_contains($jabatanLower, 'penjaga tahanan')
        ) {
            $flags[] = [
                'kode' => 'skb_non_cat',
                'tingkat' => 'info',
                'judul' => 'Potensi SKB Non-CAT',
                'keterangan' => 'Instansi ini umumnya menerapkan tahapan tambahan (wawancara, bahasa asing, psikotes, atau kesamaptaan).',
            ];
        }

        return $flags;
    }
}
