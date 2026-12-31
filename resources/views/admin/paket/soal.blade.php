@extends('layouts.dashboard')

@section('judul', 'Atur Soal Paket — '.$paket->judul)
@section('judul_halaman', 'Atur Soal Paket')

@section('konten')
@php
    $targetBkn = ['TWK' => 30, 'TIU' => 35, 'TKP' => 45];
@endphp
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="font-display text-2xl font-bold text-[#0B1F42]">{{ $paket->judul }}</h1>
            <p class="text-xs text-slate-600">{{ $paket->daftarSoal->count() }} soal terpasang · {{ $paket->durasi_menit }} menit · {{ $paket->is_gratis ? 'Gratis' : 'Rp'.number_format($paket->harga_rupiah, 0, ',', '.') }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.soal.create', ['paket_id' => $paket->id]) }}"
                class="inline-flex items-center gap-1.5 rounded-xl bg-[#D97706] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#B45309]">
                <i data-lucide="plus" class="h-4 w-4"></i>
                <span>Input Soal Baru ke Paket Ini</span>
            </a>
            <a href="{{ route('admin.paket.index') }}" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-4 py-2.5 text-xs font-semibold text-[#0B1F42]">← Semua Paket</a>
        </div>
    </div>

    {{-- Progress Komposisi Resmi BKN --}}
    <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5">
        <div class="text-xs font-bold text-[#0B1F42]">Progres Komposisi Standar SKD CPNS BKN (110 Soal = 30 TWK + 35 TIU + 45 TKP)</div>
        <div class="mt-3 grid gap-3 sm:grid-cols-3">
            @foreach ($targetBkn as $kode => $target)
                @php $jml = $rekapSubtes[$kode] ?? 0; $pct = min(100, (int) round(($jml / $target) * 100)); @endphp
                <div class="rounded-xl border border-[#EDE8DC] bg-[#F4F2EC] p-3.5 text-xs">
                    <div class="flex justify-between font-semibold">
                        <span class="text-[#0B1F42]">{{ $kode }}</span>
                        <span class="tabular {{ $jml >= $target ? 'text-emerald-700' : 'text-[#1D4ED8]' }}">{{ $jml }} / {{ $target }}</span>
                    </div>
                    <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-[#DDD7C8]">
                        <div class="h-full rounded-full {{ $jml >= $target ? 'bg-emerald-600' : 'bg-[#1D4ED8]' }}" style="width: {{ $pct }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    <div class="grid gap-6 lg:grid-cols-12">
        {{-- Daftar Soal Terpasang --}}
        <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 lg:col-span-7">
            <h2 class="font-display text-base font-bold text-[#0B1F42]">Soal Terpasang ({{ $paket->daftarSoal->count() }})</h2>
            <div class="mt-3 divide-y divide-[#EDE8DC]">
                @forelse ($paket->daftarSoal as $idx => $s)
                    <div class="flex items-start justify-between gap-3 py-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                                <span class="rounded bg-[#0B1F42] px-1.5 py-0.5 text-amber-300">#{{ $idx + 1 }}</span>
                                <span class="rounded bg-[#E8EFFA] px-1.5 py-0.5 text-[#1D4ED8]">{{ $s->topikMateri?->subtesUjian?->kode ?? '-' }}</span>
                                <span class="text-slate-500">{{ $s->kode_internal }}</span>
                            </div>
                            <p class="mt-1 line-clamp-2 text-xs text-slate-800">{{ strip_tags($s->pertanyaan_html) }}</p>
                        </div>
                        <div class="flex shrink-0 items-center gap-1.5">
                            <a href="{{ route('admin.soal.edit', $s) }}" class="rounded-lg border border-[#DDD7C8] px-2.5 py-1 text-[11px] font-semibold text-[#0B1F42] hover:bg-[#ECE8DE]">Edit</a>
                            <form method="POST" action="{{ route('admin.paket.soal.lepas', [$paket, $s]) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-rose-200 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-50">Lepas</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <div class="py-8 text-center text-xs text-slate-500">Belum ada soal terpasang di paket ini.</div>
                @endforelse
            </div>
        </section>

        {{-- Pasang Soal dari Bank Soal --}}
        <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 lg:col-span-5">
            <h2 class="font-display text-base font-bold text-[#0B1F42]">Tambah dari Bank Soal</h2>
            <form method="GET" action="{{ route('admin.paket.soal', $paket) }}" class="mt-3 flex gap-2">
                <select name="subtes_id" class="rounded-lg border border-[#DDD7C8] bg-[#F4F2EC] px-2 py-1.5 text-xs">
                    <option value="">Semua Subtes</option>
                    @foreach ($daftarSubtes as $sub)
                        <option value="{{ $sub->id }}" @selected((string) $subtesFilter === (string) $sub->id)>{{ $sub->kode }}</option>
                    @endforeach
                </select>
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari soal..." class="min-w-0 flex-1 rounded-lg border border-[#DDD7C8] bg-[#FCFBF8] px-2.5 py-1.5 text-xs">
                <button type="submit" class="rounded-lg bg-[#0B1F42] px-3 py-1.5 text-xs font-semibold text-white">Cari</button>
            </form>

            <form method="POST" action="{{ route('admin.paket.soal.pasang', $paket) }}" class="mt-4 space-y-2">
                @csrf
                <div class="max-h-[420px] space-y-2 overflow-y-auto pr-1">
                    @forelse ($kandidatSoal as $k)
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-xl border border-[#EDE8DC] bg-[#F8F6F0] p-3 text-xs hover:border-[#1D4ED8]/50">
                            <input type="checkbox" name="soal_ids[]" value="{{ $k->id }}" class="mt-0.5 h-4 w-4 rounded border-[#DDD7C8] text-[#1D4ED8]">
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold text-[#1D4ED8]">{{ $k->topikMateri?->subtesUjian?->kode ?? '-' }} · {{ $k->kode_internal }}</span>
                                <span class="line-clamp-2 text-slate-700">{{ strip_tags($k->pertanyaan_html) }}</span>
                            </span>
                        </label>
                    @empty
                        <div class="py-6 text-center text-xs text-slate-500">Semua soal pada filter ini sudah terpasang.</div>
                    @endforelse
                </div>
                @if ($kandidatSoal->isNotEmpty())
                    <button type="submit" class="mt-3 w-full rounded-xl bg-[#1D4ED8] py-2.5 text-xs font-semibold text-white hover:bg-[#0B1F42]">
                        Pasang Soal Terpilih ke Paket
                    </button>
                @endif
            </form>
        </section>
    </div>
</div>
@endsection
