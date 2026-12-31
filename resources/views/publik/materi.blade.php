@extends('layouts.utama')

@section('judul', 'Yuk Intip Materi Tahun 2024 dan 2026 — jebolin.com')

@section('konten')
@include('partials.navbar-utama')

<div x-data="{
    tab: 'TIU',
    cari: '',
    barisTerbuka: 'TIU-Deret Angka & Pola Bilangan',
    toggleBaris(kunci) {
        this.barisTerbuka = this.barisTerbuka === kunci ? '' : kunci;
    },
    cocokCari(teks) {
        const q = this.cari.trim().toLowerCase();
        if (!q) return true;
        return teks.toLowerCase().includes(q);
    }
}">
    {{-- HERO RINGKAS & BIRU CERAH --}}
    <section class="border-b border-blue-100 bg-gradient-to-br from-[#EDF4FF] via-[#F7FAFF] to-[#E4F1FF] py-12 text-slate-900 dark:border-slate-800 dark:from-[#060D1C] dark:via-[#0B1B3B] dark:to-[#0A2C38] dark:text-white sm:py-14">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div>
                    <h1 class="font-hero text-3xl font-bold leading-tight tracking-[-0.03em] sm:text-4xl lg:text-5xl">
                        Yuk Intip Materi Tahun 2024 dan 2026
                    </h1>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                        {{ $passingGradeCpns['regulasi'] }} · {{ $passingGradeCpns['total_soal'] }} soal · {{ $passingGradeCpns['durasi_menit'] }} menit · Min. {{ $passingGradeCpns['skor_min_kumulatif'] }} / {{ $passingGradeCpns['skor_maks'] }}
                    </p>
                </div>
                <a href="{{ route('daftar', ['fokus' => 'cpns']) }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-blue-600 px-5 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-700 dark:bg-sky-400 dark:text-slate-950">
                    <span>Coba 3 Paket Gratis</span>
                    <i data-lucide="arrow-right" class="h-4 w-4"></i>
                </a>
            </div>

            {{-- 3 Kartu Visual Passing Grade 2026 --}}
            <div class="mt-7 grid gap-4 md:grid-cols-3">
                @php
                    $gayaPg = [
                        0 => ['bar' => 'bg-blue-600', 'badge' => 'bg-blue-600 text-white', 'angka' => 'text-blue-700 dark:text-sky-300'],
                        1 => ['bar' => 'bg-sky-500', 'badge' => 'bg-sky-600 text-white', 'angka' => 'text-sky-700 dark:text-sky-300'],
                        2 => ['bar' => 'bg-emerald-600', 'badge' => 'bg-emerald-600 text-white', 'angka' => 'text-emerald-700 dark:text-emerald-300'],
                    ];
                @endphp
                @foreach ($passingGradeCpns['subtes'] as $idx => $sub)
                    @php
                        $g = $gayaPg[$idx] ?? $gayaPg[0];
                        $persen = $sub['maks'] > 0 ? min(100, (int) round(($sub['pg'] / $sub['maks']) * 100)) : 0;
                    @endphp
                    <div class="rounded-2xl border border-blue-200/80 bg-white p-5 shadow-xs dark:border-white/15 dark:bg-[#0B162C]/90">
                        <div class="flex items-center justify-between">
                            <span class="rounded-lg px-2.5 py-1 font-space text-xs font-extrabold {{ $g['badge'] }}">{{ $sub['kode'] }}</span>
                            <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ $sub['soal'] }} soal</span>
                        </div>
                        <div class="mt-2 text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $sub['nama'] }}</div>
                        <div class="mt-2.5 flex items-baseline justify-between gap-2">
                            <div class="flex items-baseline gap-1.5">
                                <span class="font-display text-3xl font-bold tabular {{ $g['angka'] }}">{{ $sub['pg'] }}</span>
                                <span class="text-xs text-slate-500 dark:text-slate-400">/ {{ $sub['maks'] }}</span>
                            </div>
                            <span class="rounded-md bg-blue-50 px-2 py-0.5 text-[11px] font-bold tabular text-blue-800 dark:bg-white/10 dark:text-sky-200">{{ $persen }}%</span>
                        </div>
                        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-white/10">
                            <div class="h-full rounded-full {{ $g['bar'] }}" style="width: {{ $persen }}%"></div>
                        </div>
                        <div class="mt-2 text-[11px] text-slate-500 dark:text-slate-400">{{ $sub['skoring'] }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- TABEL INTERAKTIF LENGKAP 2024 vs 2026 --}}
    <section class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap items-center gap-2">
                @foreach (['TIU', 'TWK', 'TKP', 'BANDING'] as $t)
                    <button type="button" @click="tab = '{{ $t }}'; if ('{{ $t }}' === 'TIU') barisTerbuka = 'TIU-Deret Angka & Pola Bilangan';"
                        class="rounded-xl px-4 py-2 text-sm font-semibold transition"
                        :class="tab === '{{ $t }}'
                            ? 'bg-blue-600 text-white shadow-xs dark:bg-sky-400 dark:text-slate-950'
                            : 'border border-blue-200 bg-white text-blue-900 hover:bg-blue-50 dark:border-white/15 dark:bg-[#0D1A33] dark:text-slate-200 dark:hover:bg-white/10'">
                        @if ($t === 'BANDING')
                            Perbandingan 2024 vs 2026
                        @else
                            {{ $t }} · PG {{ $kurikulum[$t]['pg'] ?? '' }}
                        @endif
                    </button>
                @endforeach
            </div>

            <div class="relative w-full sm:w-64">
                <input x-model="cari" type="text" placeholder="Cari topik (mis. Fibonacci, Matriks)..."
                    class="w-full rounded-xl border border-blue-200 bg-white py-2 pl-3.5 pr-9 text-xs text-slate-900 focus:border-blue-600 focus:outline-none dark:border-white/15 dark:bg-[#0D1A33] dark:text-white">
                <i data-lucide="search" class="pointer-events-none absolute right-3 top-2.5 h-3.5 w-3.5 text-slate-400"></i>
            </div>
        </div>

        {{-- Tabel Interaktif Per Subtes (TIU / TWK / TKP) --}}
        @foreach (['TIU', 'TWK', 'TKP'] as $kode)
            @php $sub = $kurikulum[$kode] ?? null; @endphp
            @if ($sub)
                <div x-show="tab === '{{ $kode }}'" x-cloak class="mt-6 overflow-x-auto rounded-2xl border border-blue-200/80 bg-white shadow-xs dark:border-white/10 dark:bg-[#0D1A33]">
                    <table class="w-full min-w-[700px] text-left text-sm">
                        <thead>
                            <tr class="bg-gradient-to-r from-[#0B2358] to-[#1D4ED8] text-xs font-semibold text-white">
                                <th class="px-5 py-3.5">Materi {{ $kode }}</th>
                                <th class="px-5 py-3.5 text-center">2024</th>
                                <th class="px-5 py-3.5 text-center">2026</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5 text-right">Rincian</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                            @foreach ($sub['kategori'] as $kat)
                                @foreach ($kat['topik'] as $topik)
                                    @php
                                        $status = $topik['status_2026'] ?? 'tetap';
                                        $kunciBaris = $kode.'-'.$topik['nama'];
                                        $teksCari = $topik['nama'].' '.$kat['judul'].' '.implode(' ', $topik['poin'] ?? []).' '.implode(' ', array_column($topik['sub_jenis'] ?? [], 'nama'));
                                        $badge = match ($status) {
                                            'baru' => ['Baru 2026', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300'],
                                            'diperluas' => ['Diperluas', 'bg-blue-100 text-blue-800 dark:bg-sky-500/20 dark:text-sky-300'],
                                            'dihapus' => ['Dihapus', 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300'],
                                            default => ['Tetap', 'bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300'],
                                        };
                                    @endphp
                                    <tr x-show="cocokCari(@js($teksCari))"
                                        @click="toggleBaris(@js($kunciBaris))"
                                        class="cursor-pointer transition hover:bg-blue-50/60 dark:hover:bg-white/[0.04] {{ $status === 'dihapus' ? 'bg-rose-50/30 dark:bg-rose-500/5' : '' }}">
                                        <td class="px-5 py-3.5">
                                            <div class="font-semibold text-slate-900 dark:text-white">{{ $topik['nama'] }}</div>
                                            <div class="text-[11px] font-medium text-blue-700/80 dark:text-sky-300/80">{{ $kat['judul'] }}</div>
                                        </td>
                                        <td class="px-5 py-3.5 text-center">
                                            @if ($status !== 'baru')
                                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-200"><i data-lucide="check" class="h-3.5 w-3.5"></i></span>
                                            @else
                                                <span class="text-slate-300 dark:text-slate-600">—</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5 text-center">
                                            @if ($status !== 'dihapus')
                                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-blue-100 text-blue-700 dark:bg-sky-500/20 dark:text-sky-300"><i data-lucide="check" class="h-3.5 w-3.5"></i></span>
                                            @else
                                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-rose-100 text-rose-700 dark:bg-rose-500/20 dark:text-rose-300"><i data-lucide="x" class="h-3.5 w-3.5"></i></span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3.5">
                                            <span class="inline-flex rounded-md px-2.5 py-1 text-xs font-semibold {{ $badge[1] }}">{{ $badge[0] }}</span>
                                        </td>
                                        <td class="px-5 py-3.5 text-right">
                                            <span class="inline-flex items-center gap-1 text-xs font-semibold text-blue-700 dark:text-sky-300">
                                                <span x-text="barisTerbuka === @js($kunciBaris) ? 'Tutup' : 'Buka'"></span>
                                                <i data-lucide="chevron-down" class="h-3.5 w-3.5 transition-transform" :class="barisTerbuka === @js($kunciBaris) ? 'rotate-180' : ''"></i>
                                            </span>
                                        </td>
                                    </tr>
                                    <tr x-show="cocokCari(@js($teksCari)) && barisTerbuka === @js($kunciBaris)" x-cloak class="bg-blue-50/40 dark:bg-[#071126]">
                                        <td colspan="5" class="px-5 py-4">
                                            @if (isset($topik['sub_jenis']))
                                                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                                                    @foreach ($topik['sub_jenis'] as $jenis)
                                                        <div class="rounded-xl border border-blue-200/70 bg-white p-3.5 dark:border-white/10 dark:bg-[#0D1A33]">
                                                            <div class="font-display text-sm font-bold text-slate-900 dark:text-white">{{ $jenis['nama'] }}</div>
                                                            <div class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $jenis['pola'] }}</div>
                                                            <div class="mt-2 rounded-lg bg-blue-50 px-2.5 py-1.5 font-mono-tech text-[11px] font-semibold text-blue-800 dark:bg-sky-500/15 dark:text-sky-300">
                                                                {{ $jenis['contoh'] }}
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @elseif (isset($topik['poin']))
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($topik['poin'] as $poin)
                                                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-blue-200/70 bg-white px-3 py-1.5 text-xs font-medium text-slate-800 dark:border-white/10 dark:bg-[#0D1A33] dark:text-slate-200">
                                                            <span class="h-1.5 w-1.5 rounded-full bg-blue-600 dark:bg-sky-400"></span>
                                                            <span>{{ $poin }}</span>
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        @endforeach

        {{-- Tab Perbandingan Ringkas 2024 vs 2026 --}}
        <div x-show="tab === 'BANDING'" x-cloak class="mt-6 overflow-x-auto rounded-2xl border border-blue-200/80 bg-white shadow-xs dark:border-white/10 dark:bg-[#0D1A33]">
            <table class="w-full min-w-[780px] text-left text-sm">
                <thead>
                    <tr class="bg-gradient-to-r from-[#0B2358] to-[#1D4ED8] text-xs font-semibold text-white">
                        <th class="px-5 py-3.5">Subtes &amp; Modul</th>
                        <th class="px-5 py-3.5">2024</th>
                        <th class="px-5 py-3.5">2026</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Fokus</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/10">
                    @foreach ($perbandingan as $row)
                        @php
                            $b = match ($row->status_perubahan) {
                                'baru' => ['bg-emerald-100 text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300', 'Baru 2026'],
                                'diperluas' => ['bg-blue-100 text-blue-800 dark:bg-sky-500/20 dark:text-sky-300', 'Diperluas'],
                                'dihapus' => ['bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300', 'Dihapus'],
                                default => ['bg-slate-100 text-slate-700 dark:bg-white/10 dark:text-slate-300', 'Tetap'],
                            };
                        @endphp
                        <tr x-show="cocokCari(@js($row->subtes_kode.' '.$row->nama_modul.' '.$row->materi_baru))"
                            class="{{ $row->status_perubahan === 'dihapus' ? 'bg-rose-50/40 dark:bg-rose-500/5' : '' }}">
                            <td class="px-5 py-3.5">
                                <span class="font-space text-xs font-extrabold text-blue-700 dark:text-sky-300">{{ $row->subtes_kode }}</span>
                                <div class="font-semibold text-slate-900 dark:text-white">{{ $row->nama_modul }}</div>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600 dark:text-slate-400">{{ $row->materi_lama }}</td>
                            <td class="px-5 py-3.5 font-medium text-slate-900 dark:text-slate-100">{{ $row->materi_baru }}</td>
                            <td class="px-5 py-3.5"><span class="inline-flex whitespace-nowrap rounded-md px-2.5 py-1 text-xs font-semibold {{ $b[0] }}">{{ $b[1] }}</span></td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300">{{ $row->catatan_analis }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    @include('partials.footer-utama')
</div>
@endsection
