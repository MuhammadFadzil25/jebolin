<?php

namespace App\Http\Controllers\Admin;

use App\Enums\LevelKesulitanSoal;
use App\Enums\MetodeSkoring;
use App\Enums\StatusArsipSoal;
use App\Helpers\SanitizerHtmlSoal;
use App\Http\Controllers\Controller;
use App\Models\JalurUjian;
use App\Models\LogAktivitas;
use App\Models\OpsiJawaban;
use App\Models\PaketTryout;
use App\Models\Soal;
use App\Models\StatistikSoalGlobal;
use App\Models\SubtesUjian;
use App\Models\TopikMateri;
use App\Services\BankSoal\ImportSoalSpreadsheetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;

class BankSoalAdminController extends Controller
{
    public function __construct(
        private readonly PaketTryoutAdminController $paketAdminController,
    ) {}

    public function index(Request $request): View
    {
        $jalurId = $request->query('jalur_id');
        $subtesId = $request->query('subtes_id');
        $topikId = $request->query('topik_id');
        $levelFilter = strtolower(trim((string) $request->query('level_kesulitan', '')));
        $tahunFilter = trim((string) $request->query('tahun_referensi', ''));
        $jenisFilter = strtolower(trim((string) $request->query('jenis_ujian_referensi', '')));
        $statusFilter = strtolower(trim((string) $request->query('status_arsip', 'semua')));
        $hanyaReferensi = (string) $request->query('hanya_referensi', '') === '1';
        $q = trim((string) $request->query('q', ''));

        $levelValid = array_map(fn (LevelKesulitanSoal $l): string => $l->value, LevelKesulitanSoal::cases());
        if ($levelFilter !== '' && ! in_array($levelFilter, $levelValid, true)) {
            $levelFilter = '';
        }

        $statusValid = array_merge(['semua'], array_map(fn (StatusArsipSoal $s): string => $s->value, StatusArsipSoal::cases()));
        if (! in_array($statusFilter, $statusValid, true)) {
            $statusFilter = 'semua';
        }

        $jenisValid = ['cpns', 'kedinasan', 'bumn', 'pppk', 'utbk', 'umum'];
        if ($jenisFilter !== '' && ! in_array($jenisFilter, $jenisValid, true)) {
            $jenisFilter = '';
        }

        $tahunFilterInt = (is_numeric($tahunFilter) && (int) $tahunFilter >= 2018 && (int) $tahunFilter <= 2030)
            ? (int) $tahunFilter
            : null;

        $daftarJalur = JalurUjian::where('is_aktif', true)->orderBy('urutan')->get();

        $daftarPaketRingkas = PaketTryout::query()
            ->with('jalurUjian:id,slug,label,nama_sub_brand')
            ->withCount('daftarSoal')
            ->where('status', '!=', 'auto_drill')
            ->when($jalurId, fn ($query) => $query->where('jalur_ujian_id', $jalurId))
            ->orderBy('jalur_ujian_id')
            ->orderByDesc('is_gratis')
            ->orderBy('id')
            ->get();

        $daftarSoal = Soal::query()
            ->with(['topikMateri.subtesUjian.jalurUjian', 'opsiJawaban', 'paketTryout:id,judul,slug'])
            ->when($jalurId, fn ($query) => $query->whereHas('topikMateri.subtesUjian', fn ($s) => $s->where('jalur_ujian_id', $jalurId)))
            ->when($subtesId, fn ($query) => $query->whereHas('topikMateri', fn ($t) => $t->where('subtes_ujian_id', $subtesId)))
            ->when($topikId, fn ($query) => $query->where('topik_materi_id', $topikId))
            ->when($levelFilter !== '', fn ($query) => $query->where('level_kesulitan', $levelFilter))
            ->when($tahunFilterInt !== null, fn ($query) => $query->where('tahun_referensi', $tahunFilterInt))
            ->when($jenisFilter !== '', fn ($query) => $query->where('jenis_ujian_referensi', $jenisFilter))
            ->when($statusFilter !== 'semua', fn ($query) => $query->where('status_arsip', $statusFilter))
            ->when($hanyaReferensi, fn ($query) => $query->whereNotNull('sumber_referensi')->whereIn('tahun_referensi', [2024, 2025]))
            ->when($q !== '', fn ($query) => $query->where(function ($sub) use ($q): void {
                $sub->where('pertanyaan_html', 'like', '%'.$q.'%')
                    ->orWhere('kode_internal', 'like', '%'.$q.'%')
                    ->orWhere('sumber_referensi', 'like', '%'.$q.'%')
                    ->orWhere('catatan_kurasi', 'like', '%'.$q.'%');
            }))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $daftarSubtes = SubtesUjian::query()
            ->with('jalurUjian:id,slug,label')
            ->when($jalurId, fn ($query) => $query->where('jalur_ujian_id', $jalurId))
            ->orderBy('jalur_ujian_id')
            ->orderBy('urutan')
            ->get();

        $daftarTopik = TopikMateri::query()->orderBy('nama')->get();

        $basisStat = Soal::query()
            ->when($jalurId, fn ($query) => $query->whereHas('topikMateri.subtesUjian', fn ($s) => $s->where('jalur_ujian_id', $jalurId)));

        $statLevel = (clone $basisStat)
            ->selectRaw('level_kesulitan, COUNT(*) as total')
            ->groupBy('level_kesulitan')
            ->pluck('total', 'level_kesulitan');

        $statStatus = (clone $basisStat)
            ->selectRaw('status_arsip, COUNT(*) as total')
            ->groupBy('status_arsip')
            ->pluck('total', 'status_arsip');

        $statTahun = (clone $basisStat)
            ->whereNotNull('tahun_referensi')
            ->selectRaw('tahun_referensi, COUNT(*) as total')
            ->groupBy('tahun_referensi')
            ->pluck('total', 'tahun_referensi');

        $daftarTahunReferensi = Soal::query()
            ->whereNotNull('tahun_referensi')
            ->distinct()
            ->orderByDesc('tahun_referensi')
            ->pluck('tahun_referensi')
            ->map(fn ($t): int => (int) $t)
            ->all();

        $ringkasan = [
            'total' => (int) $statStatus->sum(),
            'mudah' => (int) ($statLevel['mudah'] ?? 0),
            'menengah' => (int) ($statLevel['menengah'] ?? 0),
            'susah' => (int) ($statLevel['susah'] ?? 0),
            'aktif' => (int) ($statStatus['aktif'] ?? 0),
            'draft' => (int) ($statStatus['draft'] ?? 0),
            'revisi' => (int) ($statStatus['revisi'] ?? 0),
            'arsip' => (int) ($statStatus['arsip'] ?? 0),
            'ref_2024' => (int) ($statTahun[2024] ?? 0),
            'ref_2025' => (int) ($statTahun[2025] ?? 0),
        ];

        return view('admin.soal.index', [
            'daftarJalur' => $daftarJalur,
            'jalurIdFilter' => $jalurId,
            'daftarPaketRingkas' => $daftarPaketRingkas,
            'daftarSoal' => $daftarSoal,
            'daftarSubtes' => $daftarSubtes,
            'daftarTopik' => $daftarTopik,
            'daftarTahunReferensi' => $daftarTahunReferensi,
            'subtesFilter' => $subtesId,
            'topikFilter' => $topikId,
            'levelFilter' => $levelFilter,
            'tahunFilter' => $tahunFilterInt,
            'jenisFilter' => $jenisFilter,
            'statusFilter' => $statusFilter,
            'hanyaReferensi' => $hanyaReferensi,
            'ringkasan' => $ringkasan,
            'q' => $q,
        ]);
    }

    public function create(Request $request): View
    {
        $daftarTopik = TopikMateri::query()
            ->with('subtesUjian.jalurUjian')
            ->orderBy('subtes_ujian_id')
            ->orderBy('nama')
            ->get();
        $daftarSubtes = SubtesUjian::query()->with('jalurUjian:id,label')->orderBy('jalur_ujian_id')->orderBy('urutan')->get();
        $daftarPaket = PaketTryout::query()->where('status', '!=', 'auto_drill')->orderBy('judul')->get();

        $paketTerpilihId = $request->query('paket_id') ? [(int) $request->query('paket_id')] : [];

        return view('admin.soal.form', [
            'soal' => null,
            'daftarTopik' => $daftarTopik,
            'daftarSubtes' => $daftarSubtes,
            'daftarPaket' => $daftarPaket,
            'paketTerpilihIds' => $paketTerpilihId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasiSoal($request);

        $soal = DB::transaction(function () use ($data): Soal {
            $kode = trim((string) ($data['kode_internal'] ?? ''));
            if ($kode === '') {
                $kode = 'SOAL-'.strtoupper(Str::random(6));
            }

            $pertanyaanBersih = SanitizerHtmlSoal::bersihkan($data['pertanyaan_html']);
            $sorotRaw = ($data['pertanyaan_sorot_html'] ?? '') !== '' ? $data['pertanyaan_sorot_html'] : $data['pertanyaan_html'];
            $sorotBersih = SanitizerHtmlSoal::bersihkan($sorotRaw);
            $pembahasanBersih = SanitizerHtmlSoal::bersihkan($data['pembahasan_html']);

            $level = LevelKesulitanSoal::tryFrom((string) ($data['level_kesulitan'] ?? '')) ?? LevelKesulitanSoal::Menengah;
            $isAktifInput = (bool) ($data['is_aktif'] ?? true);
            $statusArsip = StatusArsipSoal::tryFrom((string) ($data['status_arsip'] ?? ''))
                ?? ($isAktifInput ? StatusArsipSoal::Aktif : StatusArsipSoal::Arsip);
            $isAktifFinal = $statusArsip === StatusArsipSoal::Aktif ? true : ($statusArsip === StatusArsipSoal::Arsip ? false : $isAktifInput);
            $sumber = trim((string) ($data['sumber_referensi'] ?? ''));
            $catatan = trim((string) ($data['catatan_kurasi'] ?? ''));

            $soal = Soal::create([
                'topik_materi_id' => $data['topik_materi_id'],
                'kode_internal' => $kode,
                'pertanyaan_html' => $pertanyaanBersih,
                'pertanyaan_sorot_html' => $sorotBersih !== '' ? $sorotBersih : $pertanyaanBersih,
                'pembahasan_html' => $pembahasanBersih,
                'metode_skoring' => MetodeSkoring::from($data['metode_skoring']),
                'bobot_benar' => 5.00,
                'bobot_salah' => 0.00,
                'level_kesulitan' => $level,
                'tahun_referensi' => isset($data['tahun_referensi']) && $data['tahun_referensi'] !== '' ? (int) $data['tahun_referensi'] : null,
                'sumber_referensi' => $sumber !== '' ? $sumber : null,
                'jenis_ujian_referensi' => ($data['jenis_ujian_referensi'] ?? '') !== '' ? (string) $data['jenis_ujian_referensi'] : null,
                'status_arsip' => $statusArsip,
                'diarsipkan_pada' => $statusArsip === StatusArsipSoal::Arsip ? now() : null,
                'catatan_kurasi' => $catatan !== '' ? $catatan : null,
                'is_aktif' => $isAktifFinal,
            ]);

            $this->simpanOpsi($soal, $data);

            StatistikSoalGlobal::firstOrCreate(
                ['soal_id' => $soal->id],
                [
                    'total_sampel' => 0,
                    'persen_benar' => 0,
                    'persen_lewati' => 0,
                    'rata_waktu_detik' => 45,
                    'rata_waktu_topper_detik' => 30,
                    'diperbarui_pada' => now(),
                ]
            );

            foreach ($data['paket_ids'] ?? [] as $paketId) {
                $paket = PaketTryout::find((int) $paketId);
                if ($paket) {
                    $urutan = (int) ($paket->daftarSoal()->max('paket_soal.nomor_urut') ?? 0) + 1;
                    $paket->daftarSoal()->syncWithoutDetaching([$soal->id => ['nomor_urut' => $urutan]]);
                    $this->paketAdminController->sinkronkanRingkasanPaket($paket);
                }
            }

            return $soal;
        });

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => 'admin_buat_soal',
            'objek_tipe' => 'soal',
            'objek_id' => $soal->id,
            'ringkasan_json' => ['kode' => $soal->kode_internal, 'status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return redirect()
            ->route('admin.soal.index')
            ->with('sukses', "Soal {$soal->kode_internal} berhasil ditambahkan.");
    }

    public function edit(Soal $soal): View
    {
        $soal->load('opsiJawaban');
        $daftarTopik = TopikMateri::query()
            ->with('subtesUjian.jalurUjian')
            ->orderBy('subtes_ujian_id')
            ->orderBy('nama')
            ->get();
        $daftarSubtes = SubtesUjian::query()->with('jalurUjian:id,label')->orderBy('jalur_ujian_id')->orderBy('urutan')->get();
        $daftarPaket = PaketTryout::query()->where('status', '!=', 'auto_drill')->orderBy('judul')->get();
        $paketTerpilihIds = DB::table('paket_soal')->where('soal_id', $soal->id)->pluck('paket_tryout_id')->map(fn ($i): int => (int) $i)->all();

        return view('admin.soal.form', [
            'soal' => $soal,
            'daftarTopik' => $daftarTopik,
            'daftarSubtes' => $daftarSubtes,
            'daftarPaket' => $daftarPaket,
            'paketTerpilihIds' => $paketTerpilihIds,
        ]);
    }

    public function update(Request $request, Soal $soal): RedirectResponse
    {
        $data = $this->validasiSoal($request, $soal->id);

        DB::transaction(function () use ($soal, $data): void {
            $pertanyaanBersih = SanitizerHtmlSoal::bersihkan($data['pertanyaan_html']);
            $sorotRaw = ($data['pertanyaan_sorot_html'] ?? '') !== '' ? $data['pertanyaan_sorot_html'] : $data['pertanyaan_html'];
            $sorotBersih = SanitizerHtmlSoal::bersihkan($sorotRaw);
            $pembahasanBersih = SanitizerHtmlSoal::bersihkan($data['pembahasan_html']);

            $level = LevelKesulitanSoal::tryFrom((string) ($data['level_kesulitan'] ?? ''))
                ?? ($soal->level_kesulitan ?? LevelKesulitanSoal::Menengah);
            $isAktifInput = (bool) ($data['is_aktif'] ?? true);
            $statusArsip = StatusArsipSoal::tryFrom((string) ($data['status_arsip'] ?? ''))
                ?? ($isAktifInput ? StatusArsipSoal::Aktif : StatusArsipSoal::Arsip);
            $isAktifFinal = $statusArsip === StatusArsipSoal::Aktif ? true : ($statusArsip === StatusArsipSoal::Arsip ? false : $isAktifInput);
            $sumber = trim((string) ($data['sumber_referensi'] ?? ''));
            $catatan = trim((string) ($data['catatan_kurasi'] ?? ''));

            $soal->update([
                'topik_materi_id' => $data['topik_materi_id'],
                'kode_internal' => ($data['kode_internal'] ?? '') !== '' ? $data['kode_internal'] : $soal->kode_internal,
                'pertanyaan_html' => $pertanyaanBersih,
                'pertanyaan_sorot_html' => $sorotBersih !== '' ? $sorotBersih : $pertanyaanBersih,
                'pembahasan_html' => $pembahasanBersih,
                'metode_skoring' => MetodeSkoring::from($data['metode_skoring']),
                'level_kesulitan' => $level,
                'tahun_referensi' => array_key_exists('tahun_referensi', $data) && $data['tahun_referensi'] !== null && $data['tahun_referensi'] !== ''
                    ? (int) $data['tahun_referensi']
                    : null,
                'sumber_referensi' => $sumber !== '' ? $sumber : null,
                'jenis_ujian_referensi' => ($data['jenis_ujian_referensi'] ?? '') !== '' ? (string) $data['jenis_ujian_referensi'] : null,
                'status_arsip' => $statusArsip,
                'diarsipkan_pada' => $statusArsip === StatusArsipSoal::Arsip ? ($soal->diarsipkan_pada ?? now()) : null,
                'catatan_kurasi' => $catatan !== '' ? $catatan : null,
                'is_aktif' => $isAktifFinal,
            ]);

            $this->simpanOpsi($soal, $data);

            $paketLamaIds = DB::table('paket_soal')->where('soal_id', $soal->id)->pluck('paket_tryout_id')->map(fn ($i): int => (int) $i)->all();
            $paketBaruIds = array_map('intval', $data['paket_ids'] ?? []);
            $semuaTerdampak = array_unique(array_merge($paketLamaIds, $paketBaruIds));

            foreach (array_diff($paketLamaIds, $paketBaruIds) as $lepasId) {
                DB::table('paket_soal')->where('paket_tryout_id', $lepasId)->where('soal_id', $soal->id)->delete();
            }
            foreach (array_diff($paketBaruIds, $paketLamaIds) as $tambahId) {
                $paket = PaketTryout::find($tambahId);
                if ($paket) {
                    $urutan = (int) ($paket->daftarSoal()->max('paket_soal.nomor_urut') ?? 0) + 1;
                    $paket->daftarSoal()->syncWithoutDetaching([$soal->id => ['nomor_urut' => $urutan]]);
                }
            }
            foreach ($semuaTerdampak as $pid) {
                if ($p = PaketTryout::find($pid)) {
                    $this->paketAdminController->sinkronkanRingkasanPaket($p);
                }
            }
        });

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => 'admin_ubah_soal',
            'objek_tipe' => 'soal',
            'objek_id' => $soal->id,
            'ringkasan_json' => ['kode' => $soal->kode_internal, 'status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return redirect()
            ->route('admin.soal.index')
            ->with('sukses', "Soal {$soal->kode_internal} berhasil diperbarui.");
    }

    public function destroy(Request $request, Soal $soal): RedirectResponse
    {
        return $this->arsipkan($request, $soal);
    }

    public function arsipkan(Request $request, Soal $soal): RedirectResponse
    {
        $soal->update([
            'is_aktif' => false,
            'status_arsip' => StatusArsipSoal::Arsip,
            'diarsipkan_pada' => now(),
        ]);

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => 'admin_arsipkan_soal',
            'objek_tipe' => 'soal',
            'objek_id' => $soal->id,
            'ringkasan_json' => ['kode' => $soal->kode_internal, 'status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return back()->with('sukses', "Soal {$soal->kode_internal} dipindahkan ke arsip agar riwayat ujian lama tetap utuh.");
    }

    public function pulihkan(Request $request, Soal $soal): RedirectResponse
    {
        $soal->update([
            'is_aktif' => true,
            'status_arsip' => StatusArsipSoal::Aktif,
            'diarsipkan_pada' => null,
        ]);

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => 'admin_pulihkan_soal',
            'objek_tipe' => 'soal',
            'objek_id' => $soal->id,
            'ringkasan_json' => ['kode' => $soal->kode_internal, 'status' => 'berhasil'],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        return back()->with('sukses', "Soal {$soal->kode_internal} dipulihkan kembali ke status aktif.");
    }

    public function simpanTopik(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'subtes_ujian_id' => ['required', 'integer', 'exists:subtes_ujian,id'],
            'nama' => ['required', 'string', 'min:2', 'max:120'],
        ]);

        $slug = Str::slug($data['nama']);
        TopikMateri::firstOrCreate(
            ['subtes_ujian_id' => $data['subtes_ujian_id'], 'slug' => $slug],
            ['nama' => $data['nama']]
        );

        return back()->with('sukses', "Topik materi \"{$data['nama']}\" siap digunakan.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validasiSoal(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'topik_materi_id' => ['required', 'integer', 'exists:topik_materi,id'],
            'kode_internal' => ['nullable', 'string', 'max:60', 'unique:soal,kode_internal'.($ignoreId ? ','.$ignoreId : '')],
            'metode_skoring' => ['required', 'string', 'in:'.MetodeSkoring::BinerBkn->value.','.MetodeSkoring::SkalaTkp->value],
            'pertanyaan_html' => ['required', 'string', 'min:10'],
            'pertanyaan_sorot_html' => ['nullable', 'string'],
            'pembahasan_html' => ['required', 'string', 'min:5'],
            'kunci_label' => ['required', 'string', 'in:A,B,C,D,E'],
            'opsi' => ['required', 'array', 'size:5'],
            'opsi.A.isi' => ['required', 'string'],
            'opsi.B.isi' => ['required', 'string'],
            'opsi.C.isi' => ['required', 'string'],
            'opsi.D.isi' => ['required', 'string'],
            'opsi.E.isi' => ['required', 'string'],
            'opsi.*.poin' => ['nullable', 'integer', 'min:0', 'max:5'],
            'opsi.*.penjelasan' => ['nullable', 'string', 'max:1000'],
            'paket_ids' => ['nullable', 'array'],
            'paket_ids.*' => ['integer', 'exists:paket_tryout,id'],
            'level_kesulitan' => ['nullable', 'string', 'in:mudah,menengah,susah'],
            'tahun_referensi' => ['nullable', 'integer', 'min:2018', 'max:2030'],
            'sumber_referensi' => ['nullable', 'string', 'max:120'],
            'jenis_ujian_referensi' => ['nullable', 'string', 'in:cpns,kedinasan,bumn,pppk,utbk,umum'],
            'status_arsip' => ['nullable', 'string', 'in:aktif,draft,revisi,arsip'],
            'catatan_kurasi' => ['nullable', 'string', 'max:500'],
            'is_aktif' => ['nullable', 'boolean'],
        ]);
    }

    public function unduhTemplateImport(ImportSoalSpreadsheetService $importService): Response
    {
        return response($importService->buatTemplateCsv(), 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="template-import-soal-jebolin.csv"',
        ]);
    }

    public function importSpreadsheet(Request $request, ImportSoalSpreadsheetService $importService): RedirectResponse
    {
        $data = $request->validate([
            'file_soal' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
            'paket_id' => ['nullable', 'integer', 'exists:paket_tryout,id'],
        ], [
            'file_soal.required' => 'Pilih file .csv atau .xlsx terlebih dahulu.',
            'file_soal.mimes' => 'Format file harus .csv atau .xlsx.',
        ]);

        $paket = ! empty($data['paket_id']) ? PaketTryout::find((int) $data['paket_id']) : null;

        try {
            $hasil = $importService->import($request->file('file_soal'), $paket);
        } catch (RuntimeException $e) {
            return back()->with('galat', $e->getMessage());
        }

        if ($paket) {
            $this->paketAdminController->sinkronkanRingkasanPaket($paket);
        }

        $request->attributes->set('aktivitas_dicatat', true);
        LogAktivitas::create([
            'actor_id' => $request->user()->id,
            'role_aktif' => $request->user()->role_slug->value,
            'aksi' => 'admin_soal_import',
            'objek_tipe' => 'paket_tryout',
            'objek_id' => $paket?->id,
            'ringkasan_json' => [
                'berhasil' => $hasil['berhasil'],
                'dilewati' => $hasil['dilewati'],
                'paket' => $paket?->judul ?? 'Bank Soal Umum',
                'status' => 'berhasil',
            ],
            'ip_address' => $request->ip(),
            'dibuat_pada' => now(),
        ]);

        $pesan = "Import selesai: {$hasil['berhasil']} soal ditambahkan".($hasil['dilewati'] > 0 ? ", {$hasil['dilewati']} baris dilewati." : '.');
        if ($hasil['berhasil'] === 0 && ! empty($hasil['galat'])) {
            return back()->with('galat', $pesan.' '.implode(' ', array_slice($hasil['galat'], 0, 3)));
        }

        return back()->with('sukses', $pesan);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function simpanOpsi(Soal $soal, array $data): void
    {
        $isTkp = $data['metode_skoring'] === MetodeSkoring::SkalaTkp->value;
        $kunci = $data['kunci_label'];

        foreach (['A', 'B', 'C', 'D', 'E'] as $label) {
            $item = $data['opsi'][$label] ?? [];
            $isBenar = $label === $kunci;
            $poin = $isTkp
                ? (int) ($item['poin'] ?? ($isBenar ? 5 : 1))
                : ($isBenar ? 5 : 0);

            OpsiJawaban::updateOrCreate(
                ['soal_id' => $soal->id, 'label' => $label],
                [
                    'isi_html' => SanitizerHtmlSoal::bersihkan((string) ($item['isi'] ?? '')),
                    'is_benar' => $isBenar,
                    'poin_opsi' => $poin,
                    'penjelasan_opsi' => isset($item['penjelasan']) && trim((string) $item['penjelasan']) !== ''
                        ? trim((string) $item['penjelasan'])
                        : null,
                ]
            );
        }
    }
}
