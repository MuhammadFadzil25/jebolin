@extends('layouts.dashboard')

@section('judul', ($soal ? 'Edit Soal '.$soal->kode_internal : 'Input Soal Baru').' — Admin')
@section('judul_halaman', $soal ? 'Edit Soal' : 'Input Soal Baru')

@section('konten')
@php
    $isEdit = $soal !== null;
    $opsiMap = $isEdit ? $soal->opsiJawaban->keyBy('label') : collect();
    $kunciAwal = old('kunci_label', $isEdit ? ($soal->opsiJawaban->firstWhere('is_benar', true)?->label ?? 'A') : 'A');
    $metodeAwal = old('metode_skoring', $isEdit ? $soal->metode_skoring->value : \App\Enums\MetodeSkoring::BinerBkn->value);
@endphp

<div x-data="{ metode: '{{ $metodeAwal }}', kunci: '{{ $kunciAwal }}', tambahTopik: false }" class="mx-auto max-w-4xl space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <h1 class="font-display text-2xl font-bold text-[#0B1F42]">{{ $isEdit ? 'Edit Soal '.$soal->kode_internal : 'Input Soal Baru' }}</h1>
        <div class="flex gap-2">
            <button type="button" @click="tambahTopik = !tambahTopik" class="rounded-xl border border-[#D9C7A3] bg-[#FEF9EC] px-3.5 py-2 text-xs font-semibold text-[#78350F]">+ Topik Baru</button>
            <a href="{{ route('admin.soal.index') }}" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3.5 py-2 text-xs font-semibold text-[#0B1F42]">← Bank Soal</a>
        </div>
    </div>

    <form x-show="tambahTopik" x-cloak method="POST" action="{{ route('admin.topik.store') }}" class="flex flex-wrap items-end gap-3 rounded-2xl border border-amber-300 bg-[#FEF9EC] p-4">
        @csrf
        <div class="flex-1 min-w-[180px]">
            <label class="block text-xs font-semibold text-[#0B1F42]">Subtes</label>
            <select name="subtes_ujian_id" required class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
                @foreach ($daftarSubtes as $sub)
                    <option value="{{ $sub->id }}">{{ $sub->jalurUjian?->label }} — {{ $sub->kode }} ({{ $sub->nama }})</option>
                @endforeach
            </select>
        </div>
        <div class="flex-1 min-w-[200px]">
            <label class="block text-xs font-semibold text-[#0B1F42]">Nama Topik Materi</label>
            <input type="text" name="nama" required placeholder="Contoh: Deret Fibonacci" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
        </div>
        <button type="submit" class="rounded-xl bg-[#0B1F42] px-4 py-2 text-xs font-semibold text-white">Simpan Topik</button>
    </form>

    <form method="POST" action="{{ $isEdit ? route('admin.soal.update', $soal) : route('admin.soal.store') }}" class="space-y-5 rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-6">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="grid gap-4 sm:grid-cols-3">
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-[#0B1F42]">Subtes &amp; Topik Materi</label>
                <select name="topik_materi_id" required class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2.5 text-xs">
                    @foreach ($daftarTopik as $t)
                        <option value="{{ $t->id }}" @selected((string) old('topik_materi_id', $soal?->topik_materi_id) === (string) $t->id)>
                            [{{ $t->subtesUjian?->jalurUjian?->label }} · {{ $t->subtesUjian?->kode }}] {{ $t->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Kode Soal (opsional)</label>
                <input type="text" name="kode_internal" value="{{ old('kode_internal', $soal?->kode_internal) }}" placeholder="Otomatis jika kosong"
                    class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2.5 font-mono-tech text-xs">
            </div>
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Metode Penilaian</label>
                <select name="metode_skoring" x-model="metode" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2.5 text-xs font-semibold">
                    <option value="{{ \App\Enums\MetodeSkoring::BinerBkn->value }}">Biner BKN (Benar +5, Salah/Kosong 0 — TWK/TIU)</option>
                    <option value="{{ \App\Enums\MetodeSkoring::SkalaTkp->value }}">Skala TKP (Bobot 1–5 per Opsi — TKP/AKHLAK)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Kunci Jawaban Utama (Tertinggi)</label>
                <select name="kunci_label" x-model="kunci" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2.5 text-xs font-bold text-emerald-700">
                    @foreach (['A', 'B', 'C', 'D', 'E'] as $l)
                        <option value="{{ $l }}">Opsi {{ $l }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div>
            <label class="block text-xs font-semibold text-[#0B1F42]">Pertanyaan</label>
            <textarea name="pertanyaan_html" rows="3" required placeholder="Tulis naskah soal secara lengkap dan jelas..."
                class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3.5 py-2.5 text-sm">{{ old('pertanyaan_html', $soal?->pertanyaan_html) }}</textarea>
        </div>

        <div>
            <label class="block text-xs font-semibold text-[#0B1F42]">Pertanyaan dengan Sorotan Kata Kunci (Opsional)</label>
            <textarea name="pertanyaan_sorot_html" rows="2" placeholder='Kosongkan jika sama. Gunakan &lt;mark class="sorotan"&gt;kata kunci&lt;/mark&gt;'
                class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3.5 py-2 text-xs">{{ old('pertanyaan_sorot_html', $soal?->pertanyaan_sorot_html) }}</textarea>
        </div>

        <div class="space-y-3 border-t border-[#EDE8DC] pt-4">
            <h2 class="font-display text-sm font-bold text-[#0B1F42]">Pilihan Jawaban A–E &amp; Penjelasan Per Opsi (Gaya UWorld)</h2>
            @foreach (['A', 'B', 'C', 'D', 'E'] as $label)
                @php
                    $opsi = $opsiMap->get($label);
                    $defaultPoin = $opsi ? $opsi->poin_opsi : ($label === 'A' ? 5 : 1);
                @endphp
                <div class="rounded-2xl border p-4" :class="kunci === '{{ $label }}' ? 'border-emerald-300 bg-emerald-50/50' : 'border-[#EDE8DC] bg-[#F8F6F0]'">
                    <div class="flex flex-wrap items-center gap-3">
                        <span class="flex h-7 w-7 items-center justify-center rounded-lg text-xs font-bold"
                            :class="kunci === '{{ $label }}' ? 'bg-emerald-700 text-white' : 'bg-[#0B1F42] text-white'">{{ $label }}</span>
                        <input type="text" name="opsi[{{ $label }}][isi]" value="{{ old("opsi.$label.isi", $opsi?->isi_html) }}" required
                            placeholder="Teks opsi {{ $label }}"
                            class="min-w-[200px] flex-1 rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
                        <div x-show="metode === '{{ \App\Enums\MetodeSkoring::SkalaTkp->value }}'" class="flex items-center gap-1.5">
                            <span class="text-[11px] font-semibold text-slate-600">Poin:</span>
                            <input type="number" name="opsi[{{ $label }}][poin]" value="{{ old("opsi.$label.poin", $defaultPoin) }}" min="0" max="5"
                                class="w-14 rounded-lg border border-[#DDD7C8] bg-[#FCFBF8] px-2 py-1.5 text-center text-xs font-bold tabular">
                        </div>
                    </div>
                    <input type="text" name="opsi[{{ $label }}][penjelasan]" value="{{ old("opsi.$label.penjelasan", $opsi?->penjelasan_opsi) }}"
                        placeholder="Penjelasan mengapa opsi {{ $label }} benar / kurang tepat (opsional)"
                        class="mt-2 w-full rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] px-3 py-1.5 text-[11px] text-slate-700">
                </div>
            @endforeach
        </div>

        <div>
            <label class="block text-xs font-semibold text-[#0B1F42]">Pembahasan Utama / Kesimpulan</label>
            <textarea name="pembahasan_html" rows="3" required placeholder="Jelaskan alasan utama kunci jawaban..."
                class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3.5 py-2.5 text-sm">{{ old('pembahasan_html', $soal?->pembahasan_html) }}</textarea>
        </div>

        <div class="space-y-4 border-t border-[#EDE8DC] pt-4">
            <h2 class="font-display text-sm font-bold text-[#0B1F42]">Kalibrasi Kesulitan, Sumber Referensi &amp; Arsip</h2>
            <div class="grid gap-4 sm:grid-cols-3">
                <div>
                    <label class="block text-xs font-semibold text-[#0B1F42]">Level Kesulitan</label>
                    @php
                        $levelAwal = old('level_kesulitan', $soal?->level_kesulitan?->value ?? \App\Enums\LevelKesulitanSoal::Menengah->value);
                    @endphp
                    <select name="level_kesulitan" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2.5 text-xs font-semibold text-[#0B1F42]">
                        @foreach (\App\Enums\LevelKesulitanSoal::cases() as $lvl)
                            <option value="{{ $lvl->value }}" @selected($levelAwal === $lvl->value)>{{ $lvl->label() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#0B1F42]">Jenis Ujian Referensi</label>
                    @php $jenisAwal = old('jenis_ujian_referensi', $soal?->jenis_ujian_referensi ?? ''); @endphp
                    <select name="jenis_ujian_referensi" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2.5 text-xs text-[#0B1F42]">
                        <option value="">— Opsional —</option>
                        <option value="cpns" @selected($jenisAwal === 'cpns')>CPNS / SKD</option>
                        <option value="kedinasan" @selected($jenisAwal === 'kedinasan')>Sekolah Kedinasan</option>
                        <option value="bumn" @selected($jenisAwal === 'bumn')>BUMN</option>
                        <option value="pppk" @selected($jenisAwal === 'pppk')>PPPK</option>
                        <option value="utbk" @selected($jenisAwal === 'utbk')>UTBK</option>
                        <option value="umum" @selected($jenisAwal === 'umum')>Umum</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#0B1F42]">Tahun Referensi</label>
                    <input type="number" name="tahun_referensi" min="2018" max="2030" value="{{ old('tahun_referensi', $soal?->tahun_referensi) }}" placeholder="Contoh: 2024"
                        class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2.5 text-xs tabular text-[#0B1F42]">
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-3">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-[#0B1F42]">Label Sumber Referensi</label>
                    <input type="text" name="sumber_referensi" list="opsi-sumber-referensi" maxlength="120"
                        value="{{ old('sumber_referensi', $soal?->sumber_referensi) }}"
                        placeholder="Contoh: Adaptasi Pola FR SKD ASN 2024"
                        class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2.5 text-xs text-[#0B1F42]">
                    <datalist id="opsi-sumber-referensi">
                        <option value="Adaptasi Pola FR SKD ASN 2024">
                        <option value="Adaptasi Pola FR TIU Kedinasan 2025">
                        <option value="Adaptasi Pola FR TWK Kedinasan 2025">
                        <option value="Adaptasi Pola FR TKP SKD 2024">
                        <option value="Kisi-Kisi KepmenPANRB 321/2024">
                    </datalist>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#0B1F42]">Status Arsip</label>
                    @php
                        $statusAwal = old('status_arsip', $soal?->status_arsip?->value ?? \App\Enums\StatusArsipSoal::Aktif->value);
                    @endphp
                    <select name="status_arsip" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2.5 text-xs font-semibold text-[#0B1F42]">
                        @foreach (\App\Enums\StatusArsipSoal::cases() as $st)
                            <option value="{{ $st->value }}" @selected($statusAwal === $st->value)>{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Catatan Kurasi / Audit (Opsional)</label>
                <input type="text" name="catatan_kurasi" maxlength="500"
                    value="{{ old('catatan_kurasi', $soal?->catatan_kurasi) }}"
                    placeholder="Contoh: Diadaptasi ulang dari pola soal silogisme 3 premis yang sering keluar di SKD 2024."
                    class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs text-[#0B1F42]">
            </div>
        </div>

        <div class="border-t border-[#EDE8DC] pt-4">
            <div class="text-xs font-bold text-[#0B1F42]">Pasang ke Paket Tryout (opsional)</div>
            <div class="mt-2 grid gap-2 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($daftarPaket as $pkt)
                    <label class="flex cursor-pointer items-center gap-2 rounded-xl border border-[#EDE8DC] bg-[#F4F2EC] px-3 py-2 text-xs">
                        <input type="checkbox" name="paket_ids[]" value="{{ $pkt->id }}" @checked(in_array($pkt->id, old('paket_ids', $paketTerpilihIds), true))
                            class="h-4 w-4 rounded border-[#DDD7C8] text-[#1D4ED8]">
                        <span class="truncate font-medium text-[#0B1F42]">{{ $pkt->judul }}</span>
                    </label>
                @endforeach
            </div>
        </div>

        <div class="flex items-center justify-between border-t border-[#EDE8DC] pt-4">
            <label class="flex items-center gap-2 text-xs font-semibold text-[#0B1F42]">
                <input type="hidden" name="is_aktif" value="0">
                <input type="checkbox" name="is_aktif" value="1" @checked(old('is_aktif', $soal?->is_aktif ?? true)) class="h-4 w-4 rounded border-[#DDD7C8] text-[#1D4ED8]">
                <span>Soal Aktif</span>
            </label>
            <button type="submit" class="rounded-xl bg-[#0B1F42] px-6 py-2.5 text-sm font-semibold text-white hover:bg-[#1D4ED8]">
                {{ $isEdit ? 'Simpan Perubahan Soal' : 'Simpan Soal Baru' }}
            </button>
        </div>
    </form>
</div>
@endsection
