@extends('layouts.dashboard')

@section('judul', 'Bank Soal — Admin')
@section('judul_halaman', 'Bank Soal')

@section('konten')
<div class="space-y-6" x-data="{ bukaImport: false }">
    {{-- Hero Navy Blue --}}
    <section class="overflow-hidden rounded-[24px] border border-[#0B1F42]/20 bg-gradient-to-br from-[#081733] via-[#0B1F42] to-[#133A85] px-6 py-6 text-white shadow-[0_18px_45px_-26px_rgba(8,23,51,0.5)]">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-bold text-white">Bank Soal &amp; Status Kesiapan Paket</h1>
                <p class="mt-1 text-xs text-sky-100/90 sm:text-sm">Cek paket mana yang soalnya masih kosong atau sudah terisi, input satu per satu, atau import massal via CSV / Excel (`.xlsx`).</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" @click="bukaImport = !bukaImport"
                    class="inline-flex items-center gap-1.5 rounded-xl border border-white/25 bg-white/12 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-white/20">
                    <i data-lucide="upload" class="h-4 w-4"></i>
                    <span>Import CSV / XLSX</span>
                </button>
                <a href="{{ route('admin.soal.create') }}"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-[#D97706] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#B45309]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Input Soal Baru</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Panel Import Massal CSV / XLSX --}}
    <section x-show="bukaImport" x-cloak x-transition class="rounded-2xl border border-[#C9D8EE] bg-[#FCFBF8] p-5 shadow-xs">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <h2 class="font-display text-base font-bold text-[#0B1F42]">Import Massal Bank Soal (.csv / .xlsx)</h2>
                <p class="mt-0.5 text-xs text-slate-600">Gunakan template resmi agar kolom `subtes_kode`, kunci, poin TKP (1–5), dan pembahasan per opsi terbaca otomatis.</p>
            </div>
            <a href="{{ route('admin.soal.template') }}"
                class="inline-flex items-center gap-1.5 rounded-xl border border-[#1D4ED8]/30 bg-[#EEF3FB] px-3.5 py-2 text-xs font-semibold text-[#1D4ED8] hover:bg-[#E1EAFA]">
                <i data-lucide="download" class="h-3.5 w-3.5"></i>
                <span>Unduh Template CSV</span>
            </a>
        </div>
        <form method="POST" action="{{ route('admin.soal.import') }}" enctype="multipart/form-data" class="mt-4 grid gap-3 sm:grid-cols-12">
            @csrf
            <div class="sm:col-span-5">
                <label class="block text-[11px] font-semibold text-[#0B1F42]">File Spreadsheet (.csv / .xlsx, maks 10MB)</label>
                <input type="file" name="file_soal" accept=".csv,.txt,.xlsx" required
                    class="mt-1 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3 py-2 text-xs text-[#0B1F42] file:mr-3 file:rounded-lg file:border-0 file:bg-[#0B1F42] file:px-3 file:py-1 file:text-xs file:font-semibold file:text-white">
            </div>
            <div class="sm:col-span-4">
                <label class="block text-[11px] font-semibold text-[#0B1F42]">Pasang Langsung ke Paket (Opsional)</label>
                <select name="paket_id" class="mt-1 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3 py-2.5 text-xs font-medium text-[#0B1F42]">
                    <option value="">— Simpan ke Bank Soal Umum saja —</option>
                    @foreach ($daftarPaketRingkas as $pktOpt)
                        <option value="{{ $pktOpt->id }}">{{ $pktOpt->jalurUjian?->label }} — {{ $pktOpt->judul }} ({{ $pktOpt->daftar_soal_count }} soal)</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end sm:col-span-3">
                <button type="submit" class="w-full rounded-xl bg-[#D97706] px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-[#B45309]">
                    Proses Import Soal
                </button>
            </div>
        </form>
    </section>

    {{-- Tab Besar Per Jalur --}}
    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-6">
        <a href="{{ route('admin.soal.index') }}"
            class="rounded-2xl border p-4 text-left transition {{ ! $jalurIdFilter ? 'border-[#0B1F42] bg-[#0B1F42] text-white' : 'border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#1D4ED8]' }}">
            <span class="font-display text-sm font-bold">Semua Jalur</span>
        </a>
        @foreach ($daftarJalur as $j)
            @php $aktif = (string) $jalurIdFilter === (string) $j->id; @endphp
            <a href="{{ route('admin.soal.index', ['jalur_id' => $j->id]) }}"
                class="rounded-2xl border p-4 text-left transition {{ $aktif ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white' : 'border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#1D4ED8]' }}">
                <span class="font-display text-sm font-bold">{{ $j->label }}</span>
            </a>
        @endforeach
    </div>

    {{-- Bagian 1: Grid Kartu Status Kesiapan Soal Per Paket --}}
    <section class="space-y-3">
        <h2 class="font-display text-base font-bold text-[#0B1F42]">Status Soal per Paket ({{ $daftarPaketRingkas->count() }})</h2>
        <div class="grid gap-3.5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($daftarPaketRingkas as $pkt)
                @php
                    $jml = (int) $pkt->daftar_soal_count;
                    $target = str_contains($pkt->slug, '110') ? 110 : max(5, $jml);
                    $persen = $jml === 0 ? 0 : min(100, (int) round(($jml / $target) * 100));
                    if ($jml === 0) {
                        $statusBadge = 'bg-rose-100 text-rose-800';
                        $statusTeks = 'Masih Kosong';
                        $barColor = 'bg-rose-500';
                    } elseif ($jml < $target) {
                        $statusBadge = 'bg-amber-100 text-[#8B5E15]';
                        $statusTeks = 'Terisi Sebagian';
                        $barColor = 'bg-[#C27803]';
                    } else {
                        $statusBadge = 'bg-emerald-100 text-emerald-800';
                        $statusTeks = 'Siap Digunakan';
                        $barColor = 'bg-emerald-600';
                    }
                @endphp
                <article class="flex flex-col justify-between rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4 shadow-xs">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <span class="rounded-md bg-[#EEF3FB] px-2 py-0.5 text-[10px] font-bold text-[#1D4ED8]">
                                {{ $pkt->jalurUjian?->label }} · {{ $pkt->is_gratis ? 'Gratis' : 'Rp'.number_format($pkt->harga_rupiah, 0, ',', '.') }}
                            </span>
                            <span class="rounded-md px-2 py-0.5 text-[10px] font-bold {{ $statusBadge }}">{{ $statusTeks }}</span>
                        </div>
                        <h3 class="mt-2 line-clamp-1 font-display text-sm font-bold text-[#0B1F42]">{{ $pkt->judul }}</h3>
                        <div class="mt-3 flex items-center justify-between text-[11px] font-semibold">
                            <span class="text-slate-600">Jumlah soal</span>
                            <span class="tabular text-[#0B1F42]">{{ $jml }} soal</span>
                        </div>
                        <div class="mt-1.5 h-2 w-full overflow-hidden rounded-full bg-[#ECE8DE]">
                            <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $persen }}%"></div>
                        </div>
                    </div>
                    <div class="mt-3.5 flex gap-2 text-xs">
                        <a href="{{ route('admin.paket.soal', $pkt) }}" class="flex-1 rounded-xl bg-[#0B1F42] py-2 text-center font-semibold text-white hover:bg-[#1D4ED8]">Kelola Soal</a>
                        <a href="{{ route('admin.soal.create', ['paket_id' => $pkt->id]) }}" class="rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3 py-2 font-semibold text-[#0B1F42] hover:bg-[#ECE8DE]">+ Soal</a>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-dashed border-[#D8D1C2] bg-[#FCFBF8] p-6 text-center text-xs text-slate-500 sm:col-span-2 lg:col-span-3">
                    Belum ada paket pada jalur ini.
                </div>
            @endforelse
        </div>
    </section>

    {{-- Bagian 2: Manajemen Bank Soal & Arsip Referensi SKD --}}
    <section class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-display text-base font-bold text-[#0B1F42]">Daftar &amp; Arsip Referensi Bank Soal ({{ $ringkasan['total'] }})</h2>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('admin.soal.index', array_filter(['jalur_id' => $jalurIdFilter, 'hanya_referensi' => $hanyaReferensi ? null : 1])) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl border px-3.5 py-2 text-xs font-semibold transition {{ $hanyaReferensi ? 'border-[#D97706] bg-[#D97706] text-white' : 'border-amber-300 bg-[#FEF9EC] text-[#8B5E15] hover:bg-amber-100' }}">
                    <i data-lucide="archive" class="h-3.5 w-3.5"></i>
                    <span>Arsip Referensi SKD 2024–2025</span>
                </a>
            </div>
        </div>

        {{-- KPI Kalibrasi & Referensi --}}
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
            <a href="{{ route('admin.soal.index', array_filter(['jalur_id' => $jalurIdFilter, 'level_kesulitan' => 'mudah'])) }}"
                class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-3.5 transition hover:border-emerald-400">
                <div class="text-[11px] font-medium text-emerald-800">Mudah</div>
                <div class="mt-1 font-display text-xl font-bold tabular text-emerald-950">{{ $ringkasan['mudah'] }}</div>
            </a>
            <a href="{{ route('admin.soal.index', array_filter(['jalur_id' => $jalurIdFilter, 'level_kesulitan' => 'menengah'])) }}"
                class="rounded-2xl border border-[#C9D8EE] bg-[#EEF3FB] p-3.5 transition hover:border-[#1D4ED8]">
                <div class="text-[11px] font-medium text-[#1D4ED8]">Menengah</div>
                <div class="mt-1 font-display text-xl font-bold tabular text-[#0B1F42]">{{ $ringkasan['menengah'] }}</div>
            </a>
            <a href="{{ route('admin.soal.index', array_filter(['jalur_id' => $jalurIdFilter, 'level_kesulitan' => 'susah'])) }}"
                class="rounded-2xl border border-amber-300 bg-[#FEF9EC] p-3.5 transition hover:border-[#D97706]">
                <div class="text-[11px] font-medium text-[#8B5E15]">Susah (HOTS)</div>
                <div class="mt-1 font-display text-xl font-bold tabular text-[#0B1F42]">{{ $ringkasan['susah'] }}</div>
            </a>
            <a href="{{ route('admin.soal.index', array_filter(['jalur_id' => $jalurIdFilter, 'tahun_referensi' => 2024])) }}"
                class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-3.5 transition hover:border-[#1D4ED8]">
                <div class="text-[11px] font-medium text-slate-600">Referensi 2024</div>
                <div class="mt-1 font-display text-xl font-bold tabular text-[#0B1F42]">{{ $ringkasan['ref_2024'] }}</div>
            </a>
            <a href="{{ route('admin.soal.index', array_filter(['jalur_id' => $jalurIdFilter, 'tahun_referensi' => 2025])) }}"
                class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-3.5 transition hover:border-[#1D4ED8]">
                <div class="text-[11px] font-medium text-slate-600">Referensi 2025</div>
                <div class="mt-1 font-display text-xl font-bold tabular text-[#0B1F42]">{{ $ringkasan['ref_2025'] }}</div>
            </a>
            <a href="{{ route('admin.soal.index', array_filter(['jalur_id' => $jalurIdFilter, 'status_arsip' => 'arsip'])) }}"
                class="rounded-2xl border border-rose-200 bg-rose-50/70 p-3.5 transition hover:border-rose-400">
                <div class="text-[11px] font-medium text-rose-800">Arsip</div>
                <div class="mt-1 font-display text-xl font-bold tabular text-rose-950">{{ $ringkasan['arsip'] }}</div>
            </a>
        </div>

        {{-- Tab Status Arsip --}}
        @php
            $tabStatus = [
                'semua' => ['label' => 'Semua', 'count' => $ringkasan['total']],
                'aktif' => ['label' => 'Aktif', 'count' => $ringkasan['aktif']],
                'draft' => ['label' => 'Draft', 'count' => $ringkasan['draft']],
                'revisi' => ['label' => 'Perlu Revisi', 'count' => $ringkasan['revisi']],
                'arsip' => ['label' => 'Arsip', 'count' => $ringkasan['arsip']],
            ];
            $queryDasar = array_filter([
                'jalur_id' => $jalurIdFilter,
                'subtes_id' => $subtesFilter,
                'level_kesulitan' => $levelFilter !== '' ? $levelFilter : null,
                'tahun_referensi' => $tahunFilter,
                'jenis_ujian_referensi' => $jenisFilter !== '' ? $jenisFilter : null,
                'hanya_referensi' => $hanyaReferensi ? 1 : null,
                'q' => $q !== '' ? $q : null,
            ]);
        @endphp
        <div class="flex flex-wrap gap-2 border-b border-[#E6E1D6] pb-3 text-xs font-semibold">
            @foreach ($tabStatus as $key => $info)
                @php
                    $isAktifTab = $statusFilter === $key;
                    $paramsTab = array_merge($queryDasar, $key === 'semua' ? [] : ['status_arsip' => $key]);
                @endphp
                <a href="{{ route('admin.soal.index', $paramsTab) }}"
                    class="inline-flex items-center gap-1.5 rounded-xl px-3.5 py-2 transition {{ $isAktifTab ? 'bg-[#0B1F42] text-white' : 'bg-[#FCFBF8] text-[#0B1F42] border border-[#DDD7C8] hover:border-[#1D4ED8]' }}">
                    <span>{{ $info['label'] }}</span>
                    <span class="rounded-md px-1.5 py-0.5 text-[10px] tabular {{ $isAktifTab ? 'bg-white/20 text-white' : 'bg-[#F4F2EC] text-slate-600' }}">{{ $info['count'] }}</span>
                </a>
            @endforeach
        </div>

        <form method="GET" action="{{ route('admin.soal.index') }}" class="grid gap-2.5 rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4 sm:grid-cols-12">
            @if ($jalurIdFilter)
                <input type="hidden" name="jalur_id" value="{{ $jalurIdFilter }}">
            @endif
            @if ($statusFilter !== 'semua')
                <input type="hidden" name="status_arsip" value="{{ $statusFilter }}">
            @endif
            @if ($hanyaReferensi)
                <input type="hidden" name="hanya_referensi" value="1">
            @endif
            <div class="sm:col-span-2">
                <select name="subtes_id" class="w-full rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs font-medium text-[#0B1F42]">
                    <option value="">Semua Subtes</option>
                    @foreach ($daftarSubtes as $sub)
                        <option value="{{ $sub->id }}" @selected((string) $subtesFilter === (string) $sub->id)>{{ $sub->jalurUjian?->label }} — {{ $sub->kode }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="level_kesulitan" class="w-full rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs font-medium text-[#0B1F42]">
                    <option value="">Semua Level</option>
                    @foreach (\App\Enums\LevelKesulitanSoal::cases() as $lvl)
                        <option value="{{ $lvl->value }}" @selected($levelFilter === $lvl->value)>{{ $lvl->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="tahun_referensi" class="w-full rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs font-medium text-[#0B1F42]">
                    <option value="">Semua Tahun</option>
                    @foreach ($daftarTahunReferensi as $thn)
                        <option value="{{ $thn }}" @selected($tahunFilter === $thn)>Referensi {{ $thn }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <select name="jenis_ujian_referensi" class="w-full rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs font-medium text-[#0B1F42]">
                    <option value="">Semua Jenis</option>
                    <option value="cpns" @selected($jenisFilter === 'cpns')>CPNS / SKD</option>
                    <option value="kedinasan" @selected($jenisFilter === 'kedinasan')>Kedinasan</option>
                    <option value="bumn" @selected($jenisFilter === 'bumn')>BUMN</option>
                    <option value="pppk" @selected($jenisFilter === 'pppk')>PPPK</option>
                    <option value="utbk" @selected($jenisFilter === 'utbk')>UTBK</option>
                    <option value="umum" @selected($jenisFilter === 'umum')>Umum</option>
                </select>
            </div>
            <div class="flex gap-2 sm:col-span-4">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari kode, pertanyaan, sumber FR..."
                    class="min-w-0 flex-1 rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs text-[#0B1F42]">
                <button type="submit" class="rounded-xl bg-[#0B1F42] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8]">Filter</button>
                <a href="{{ route('admin.soal.index', array_filter(['jalur_id' => $jalurIdFilter])) }}"
                    class="inline-flex items-center rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs font-semibold text-[#0B1F42] hover:bg-[#E6E1D6]">Reset</a>
            </div>
        </form>

        <div class="overflow-hidden rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8]">
            <div class="overflow-x-auto">
                <table class="w-full min-w-[920px] text-left text-xs">
                    <thead class="border-b border-[#E6E1D6] bg-[#F4F2EC] font-semibold text-slate-600">
                        <tr>
                            <th class="px-5 py-3.5">Kode &amp; Subtes</th>
                            <th class="px-5 py-3.5">Pertanyaan &amp; Paket</th>
                            <th class="px-5 py-3.5">Level &amp; Referensi</th>
                            <th class="px-5 py-3.5">Skoring / Kunci</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EDE8DC]">
                        @forelse ($daftarSoal as $s)
                            @php
                                $kunci = $s->opsiJawaban->firstWhere('is_benar', true);
                                $levelEnum = $s->level_kesulitan ?? \App\Enums\LevelKesulitanSoal::Menengah;
                                $statusEnum = $s->status_arsip ?? \App\Enums\StatusArsipSoal::Aktif;
                            @endphp
                            <tr>
                                <td class="px-5 py-4 align-top">
                                    <div class="font-mono-tech font-bold text-[#1D4ED8]">{{ $s->kode_internal }}</div>
                                    <div class="mt-0.5 text-[11px] text-slate-500">{{ $s->topikMateri?->subtesUjian?->kode ?? '-' }} · {{ $s->topikMateri?->nama ?? '-' }}</div>
                                </td>
                                <td class="max-w-md px-5 py-4 align-top">
                                    <p class="line-clamp-2 text-slate-800">{{ strip_tags($s->pertanyaan_html) }}</p>
                                    @if ($s->paketTryout->isNotEmpty())
                                        <div class="mt-1.5 flex flex-wrap gap-1">
                                            @foreach ($s->paketTryout->take(3) as $pktRel)
                                                <span class="rounded bg-[#F4F2EC] px-1.5 py-0.5 text-[10px] font-medium text-slate-600">{{ $pktRel->judul }}</span>
                                            @endforeach
                                        </div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <span class="inline-block rounded-md px-2 py-0.5 text-[10.5px] font-semibold {{ $levelEnum->badgeClass() }}">
                                        {{ $levelEnum->label() }}
                                    </span>
                                    @if ($s->sumber_referensi || $s->tahun_referensi)
                                        <div class="mt-1 text-[11px] font-medium text-[#0B1F42]">
                                            {{ $s->sumber_referensi ?: 'Referensi SKD' }}
                                            @if ($s->tahun_referensi && ! str_contains((string) $s->sumber_referensi, (string) $s->tahun_referensi))
                                                <span class="text-slate-500">· {{ $s->tahun_referensi }}</span>
                                            @endif
                                        </div>
                                    @else
                                        <div class="mt-1 text-[11px] text-slate-400">Belum berlabel referensi</div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <span class="rounded bg-[#EEF3FB] px-2 py-0.5 font-semibold text-[#0B1F42]">
                                        {{ $s->metode_skoring === \App\Enums\MetodeSkoring::SkalaTkp ? 'Skala TKP' : 'Biner +5' }}
                                    </span>
                                    <div class="mt-1 font-bold text-emerald-700">Kunci {{ $kunci?->label ?? '-' }}</div>
                                </td>
                                <td class="px-5 py-4 align-top">
                                    <span class="rounded-md px-2 py-0.5 font-semibold {{ $statusEnum->badgeClass() }}">
                                        {{ $statusEnum->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-right align-top">
                                    <div class="flex justify-end gap-1.5">
                                        <a href="{{ route('admin.soal.edit', $s) }}" class="rounded-lg bg-[#0B1F42] px-3 py-1.5 font-semibold text-white hover:bg-[#1D4ED8]">Edit</a>
                                        @if ($statusEnum === \App\Enums\StatusArsipSoal::Arsip)
                                            <form method="POST" action="{{ route('admin.soal.pulihkan', $s) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-lg border border-emerald-300 bg-emerald-50 px-2.5 py-1.5 font-semibold text-emerald-800 hover:bg-emerald-100">Pulihkan</button>
                                            </form>
                                        @else
                                            <form method="POST" action="{{ route('admin.soal.arsip', $s) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 font-semibold text-rose-700 hover:bg-rose-100">Arsipkan</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-10 text-center text-slate-500">Belum ada soal yang cocok dengan filter ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($daftarSoal->hasPages())
                <div class="border-t border-[#E6E1D6] px-5 py-3">
                    {{ $daftarSoal->links() }}
                </div>
            @endif
        </div>
    </section>
</div>
@endsection
