@extends('layouts.dashboard')

@section('judul', 'Edit Paket — '.$paket->judul)
@section('judul_halaman', 'Edit Paket')

@section('konten')
<div x-data="{ isGratis: {{ $paket->is_gratis ? 'true' : 'false' }}, kategori: '{{ $paket->kategori_produk }}' }" class="mx-auto max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <h1 class="font-display text-2xl font-bold text-[#0B1F42]">Edit Paket Tryout</h1>
        <a href="{{ route('admin.paket.index') }}" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-4 py-2 text-xs font-semibold text-[#0B1F42]">← Kembali</a>
    </div>

    <form method="POST" action="{{ route('admin.paket.update', $paket) }}" class="space-y-4 rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-6">
        @csrf
        @method('PUT')
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Jalur Ujian</label>
                <select name="jalur_ujian_id" required class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-sm">
                    @foreach ($daftarJalur as $j)
                        <option value="{{ $j->id }}" @selected($paket->jalur_ujian_id === $j->id)>{{ $j->nama_sub_brand }} ({{ $j->label }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Kategori Produk</label>
                <select name="kategori_produk" x-model="kategori" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-sm">
                    <option value="tryout">Tryout Reguler</option>
                    <option value="bank_soal">Bank Soal Berbayar</option>
                    <option value="tryout_akbar">Event Tryout Akbar (1× ikut)</option>
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-[#0B1F42]">Judul Paket</label>
                <input type="text" name="judul" value="{{ old('judul', $paket->judul) }}" required
                    class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-sm">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Durasi (menit)</label>
                <input type="number" name="durasi_menit" value="{{ old('durasi_menit', $paket->durasi_menit) }}" min="5" max="300" required
                    class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-sm tabular">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Status Tayang</label>
                <select name="status" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-sm">
                    <option value="aktif" @selected($paket->status === 'aktif')>Aktif</option>
                    <option value="draft" @selected($paket->status === 'draft')>Draft</option>
                </select>
            </div>
            <div class="flex items-center gap-2 pt-4">
                <input type="checkbox" id="is_gratis" name="is_gratis" value="1" x-model="isGratis" class="h-4 w-4 rounded border-[#DDD7C8] text-[#1D4ED8]">
                <label for="is_gratis" class="text-xs font-semibold text-[#0B1F42]">Paket Gratis (Rp0)</label>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Harga (Rp)</label>
                <input type="number" name="harga_rupiah" value="{{ old('harga_rupiah', $paket->harga_rupiah) }}" min="0" :disabled="isGratis"
                    class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-sm tabular disabled:opacity-50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Batas Ikut Gratis / Akun</label>
                <input type="number" name="batas_gratis_per_user" value="{{ old('batas_gratis_per_user', $paket->batas_gratis_per_user) }}" min="1" max="99" required
                    class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-sm tabular">
            </div>
            <template x-if="kategori === 'tryout_akbar'">
                <div>
                    <label class="block text-xs font-semibold text-[#0B1F42]">Jadwal Mulai Event</label>
                    <input type="datetime-local" name="event_mulai_pada" value="{{ $paket->event_mulai_pada?->format('Y-m-d\TH:i') }}"
                        class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-sm">
                </div>
            </template>
            <template x-if="kategori === 'tryout_akbar'">
                <div>
                    <label class="block text-xs font-semibold text-[#0B1F42]">Jadwal Selesai Event</label>
                    <input type="datetime-local" name="event_selesai_pada" value="{{ $paket->event_selesai_pada?->format('Y-m-d\TH:i') }}"
                        class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-sm">
                </div>
            </template>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-[#0B1F42]">Ringkasan</label>
                <textarea name="ringkasan" rows="3" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-sm">{{ old('ringkasan', $paket->ringkasan) }}</textarea>
            </div>
        </div>
        <div class="flex items-center justify-between border-t border-[#EDE8DC] pt-4">
            <a href="{{ route('admin.paket.soal', $paket) }}" class="text-xs font-semibold text-[#1D4ED8] underline">Kelola Soal Paket Ini →</a>
            <button type="submit" class="rounded-xl bg-[#0B1F42] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#1D4ED8]">Simpan Perubahan</button>
        </div>
    </form>
</div>
@endsection
