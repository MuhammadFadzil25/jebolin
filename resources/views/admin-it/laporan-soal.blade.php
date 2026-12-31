@extends('layouts.dashboard')

@section('judul', 'Laporan Soal — Admin IT')
@section('judul_halaman', 'Laporan Soal')

@section('konten')
<div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap gap-2">
            @foreach (['semua' => 'Semua', 'menunggu' => 'Menunggu', 'ditinjau' => 'Ditinjau', 'selesai' => 'Selesai', 'ditolak' => 'Ditolak'] as $key => $label)
                <a href="{{ route('admin.laporan-soal', ['status' => $key]) }}"
                    class="rounded-xl px-4 py-2 text-xs font-semibold transition {{ $statusFilter === $key ? 'bg-[#0B1F42] text-white' : 'border border-[#E6E1D6] bg-[#FCFBF8] text-slate-700 hover:bg-[#ECE8DE]' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
        <span class="rounded-xl bg-amber-100 px-3 py-1.5 text-xs font-bold text-[#8B5E15]">{{ $jumlahMenunggu }} menunggu tinjauan</span>
    </div>

    <div class="space-y-4">
        @forelse ($daftarLaporan as $laporan)
            <article class="rounded-[20px] border border-[#E6E1D6] bg-[#FCFBF8] p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                            <span class="rounded-md bg-[#E8EFFA] px-2.5 py-0.5 text-[#1D4ED8]">{{ $laporan->labelKategori() }}</span>
                            <span class="text-slate-500">Soal #{{ $laporan->soal_id }} · {{ $laporan->soal?->topikMateri?->subtesUjian?->kode ?? '-' }}</span>
                            <span class="text-slate-400">{{ $laporan->created_at?->translatedFormat('d M Y, H:i') }} WIB</span>
                        </div>
                        <p class="mt-2 text-sm font-semibold text-[#0B1F42]">{{ $laporan->soal?->pertanyaan_html ?? '-' }}</p>
                        <p class="mt-1.5 rounded-xl border border-[#EDE8DC] bg-[#F4F2EC] p-3 text-xs text-slate-700">
                            <strong class="text-[#0B1F42]">{{ $laporan->user?->name ?? 'Peserta' }}:</strong> {{ $laporan->catatan }}
                        </p>
                    </div>
                    <span class="rounded-md px-2.5 py-1 text-xs font-semibold {{ $laporan->status === 'selesai' ? 'bg-emerald-50 text-emerald-800' : ($laporan->status === 'menunggu' ? 'bg-amber-50 text-amber-800' : 'bg-[#F4F2EC] text-slate-600') }}">
                        {{ ucfirst($laporan->status) }}
                    </span>
                </div>

                <form method="POST" action="{{ route('admin.laporan-soal.tindak', $laporan) }}" class="mt-4 flex flex-wrap items-center gap-2 border-t border-[#EDE8DC] pt-4">
                    @csrf
                    @method('PATCH')
                    <input type="text" name="catatan_admin" value="{{ $laporan->catatan_admin }}" placeholder="Catatan koreksi tim konten..."
                        class="min-w-[220px] flex-1 rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs text-[#0B1F42]">
                    <button type="submit" name="status" value="selesai" class="rounded-xl bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Tandai Selesai</button>
                    <button type="submit" name="status" value="ditolak" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-[#ECE8DE]">Abaikan</button>
                    @if ($laporan->soal_id)
                        <a href="{{ route('admin.soal.edit', $laporan->soal_id) }}" class="rounded-xl bg-[#0B1F42] px-3.5 py-2 text-xs font-semibold text-amber-300 hover:bg-[#1D4ED8]">Edit Soal Ini</a>
                    @endif
                </form>
            </article>
        @empty
            <div class="rounded-[20px] border border-[#E6E1D6] bg-[#FCFBF8] p-10 text-center text-sm text-slate-500">
                Belum ada laporan soal dari peserta.
            </div>
        @endforelse
    </div>
</div>
@endsection
