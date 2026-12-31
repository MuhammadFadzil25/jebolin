@extends('layouts.dashboard')

@section('judul', 'Manajemen Paket — Admin')
@section('judul_halaman', 'Manajemen Paket')

@section('konten')
<div x-data="{ bukaFormBaru: false, isGratisBaru: false, kategoriBaru: 'tryout' }" class="space-y-6">
    {{-- Hero Gaya Dashboard dengan tombol Buat Paket Baru di dalam --}}
    <section class="overflow-hidden rounded-[24px] border border-[#0B1F42]/20 bg-gradient-to-br from-[#081733] via-[#0B1F42] to-[#133A85] px-6 py-6 text-white shadow-[0_18px_45px_-26px_rgba(8,23,51,0.5)]">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-bold text-white">Manajemen Paket Tryout &amp; Harga</h1>
                <p class="mt-1 text-xs text-sky-100/90 sm:text-sm">Diurutkan otomatis dari paket gratis hingga berbayar. Atur harga, batas ikut, dan jadwal Tryout Akbar per jalur.</p>
            </div>
            <button type="button" @click="bukaFormBaru = !bukaFormBaru"
                class="inline-flex items-center gap-1.5 rounded-xl bg-[#D97706] px-5 py-2.5 text-xs font-semibold text-white transition hover:bg-[#B45309]">
                <i data-lucide="plus" class="h-4 w-4"></i>
                <span>Buat Paket Baru</span>
            </button>
        </div>
    </section>

    {{-- Tab Besar Filter Jalur --}}
    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-6">
        <a href="{{ route('admin.paket.index') }}"
            class="flex flex-col justify-between rounded-2xl border p-4 text-left transition {{ ! $jalurIdFilter ? 'border-[#0B1F42] bg-[#0B1F42] text-white shadow-xs' : 'border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#1D4ED8]' }}">
            <span class="font-display text-sm font-bold">Semua Jalur</span>
            <span class="mt-1 text-[11px] font-medium {{ ! $jalurIdFilter ? 'text-sky-200' : 'text-slate-500' }}">{{ $totalSemuaPaket }} paket</span>
        </a>
        @foreach ($daftarJalur as $j)
            @php $aktif = (string) $jalurIdFilter === (string) $j->id; @endphp
            <a href="{{ route('admin.paket.index', ['jalur_id' => $j->id]) }}"
                class="flex flex-col justify-between rounded-2xl border p-4 text-left transition {{ $aktif ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white shadow-xs' : 'border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#1D4ED8]' }}">
                <span class="font-display text-sm font-bold">{{ $j->label }}</span>
                <span class="mt-1 text-[11px] font-medium {{ $aktif ? 'text-sky-100' : 'text-slate-500' }}">{{ $jumlahPerJalur[$j->id] ?? 0 }} paket</span>
            </a>
        @endforeach
    </div>

    {{-- Form Buat Paket Baru --}}
    <section x-show="bukaFormBaru" x-cloak class="rounded-[22px] border border-[#D9C7A3] bg-[#FEF9EC] p-6">
        <h2 class="font-display text-base font-bold text-[#0B1F42]">Tambah Paket Tryout / Bank Soal / Tryout Akbar</h2>
        <form method="POST" action="{{ route('admin.paket.store') }}" class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Jalur Ujian</label>
                <select name="jalur_ujian_id" required class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
                    @foreach ($daftarJalur as $j)
                        <option value="{{ $j->id }}" @selected((string) $jalurIdFilter === (string) $j->id)>{{ $j->nama_sub_brand }} ({{ $j->label }})</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="block text-xs font-semibold text-[#0B1F42]">Judul Paket</label>
                <input type="text" name="judul" required placeholder="Contoh: Simulasi SKD CPNS Penuh 110 Soal"
                    class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Kategori Produk</label>
                <select name="kategori_produk" x-model="kategoriBaru" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
                    <option value="tryout">Tryout Reguler</option>
                    <option value="bank_soal">Bank Soal Berbayar</option>
                    <option value="tryout_akbar">Event Tryout Akbar (1× ikut)</option>
                </select>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Durasi (menit)</label>
                <input type="number" name="durasi_menit" value="100" min="5" max="300" required
                    class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs tabular">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Status Tayang</label>
                <select name="status" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
                    <option value="aktif">Aktif (tampil ke peserta)</option>
                    <option value="draft">Draft (disembunyikan)</option>
                </select>
            </div>
            <div class="flex items-center gap-2 pt-5">
                <input type="checkbox" id="is_gratis_baru" name="is_gratis" value="1" x-model="isGratisBaru" class="h-4 w-4 rounded border-[#DDD7C8] text-[#1D4ED8]">
                <label for="is_gratis_baru" class="text-xs font-semibold text-[#0B1F42]">Paket Gratis (Rp0)</label>
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Harga (Rp)</label>
                <input type="number" name="harga_rupiah" value="5000" min="0" :disabled="isGratisBaru"
                    class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs tabular disabled:opacity-50">
            </div>
            <div>
                <label class="block text-xs font-semibold text-[#0B1F42]">Batas Ikut Gratis / Akun</label>
                <input type="number" name="batas_gratis_per_user" value="1" min="1" max="99" required
                    class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs tabular">
            </div>
            <template x-if="kategoriBaru === 'tryout_akbar'">
                <div>
                    <label class="block text-xs font-semibold text-[#0B1F42]">Jadwal Mulai Event</label>
                    <input type="datetime-local" name="event_mulai_pada" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
                </div>
            </template>
            <template x-if="kategoriBaru === 'tryout_akbar'">
                <div>
                    <label class="block text-xs font-semibold text-[#0B1F42]">Jadwal Selesai Event</label>
                    <input type="datetime-local" name="event_selesai_pada" class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
                </div>
            </template>
            <div class="sm:col-span-2 lg:col-span-3">
                <label class="block text-xs font-semibold text-[#0B1F42]">Ringkasan Paket</label>
                <textarea name="ringkasan" rows="2" placeholder="Penjelasan singkat isi paket untuk kartu peserta..."
                    class="mt-1 w-full rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs"></textarea>
            </div>
            <div class="flex justify-end gap-2 sm:col-span-2 lg:col-span-3">
                <button type="button" @click="bukaFormBaru = false" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-4 py-2 text-xs font-semibold text-[#0B1F42]">Batal</button>
                <button type="submit" class="rounded-xl bg-[#0B1F42] px-5 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8]">Simpan Paket</button>
            </div>
        </form>
    </section>

    {{-- Grid Kartu Paket (Gratis di atas, lalu Berbayar) --}}
    @php
        $paketGratisList = $daftarPaket->where('is_gratis', true)->values();
        $paketBerbayarList = $daftarPaket->where('is_gratis', false)->values();
    @endphp

    @if ($paketGratisList->isNotEmpty())
        <section class="space-y-3">
            <h2 class="font-display text-base font-bold text-[#0B1F42]">Paket Gratis ({{ $paketGratisList->count() }})</h2>
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($paketGratisList as $p)
                    <article class="flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#D9E4F5] bg-[#FCFBF8] shadow-xs">
                        <div>
                            <div class="flex items-center justify-between gap-2 bg-[#0B1F42] px-5 py-3 text-white">
                                <span class="text-xs font-semibold text-sky-100">{{ $p->jalurUjian?->label }}</span>
                                <span class="rounded-lg bg-emerald-500 px-2.5 py-0.5 text-[11px] font-bold text-white">GRATIS · {{ $p->batas_gratis_per_user }}×</span>
                            </div>
                            <div class="p-5">
                                <h3 class="font-display text-base font-bold text-[#0B1F42]">{{ $p->judul }}</h3>
                                <p class="mt-1 line-clamp-2 text-xs text-slate-600">{{ $p->ringkasan ?: 'Belum ada ringkasan paket.' }}</p>
                                <div class="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-[#F4F2EC] p-3 text-center text-[11px]">
                                    <div>
                                        <div class="font-bold tabular text-[#0B1F42]">{{ $p->daftar_soal_count }}</div>
                                        <div class="text-slate-500">Soal</div>
                                    </div>
                                    <div>
                                        <div class="font-bold tabular text-[#0B1F42]">{{ $p->durasi_menit }}m</div>
                                        <div class="text-slate-500">Durasi</div>
                                    </div>
                                    <div>
                                        <div class="font-bold {{ $p->status === 'aktif' ? 'text-emerald-700' : 'text-amber-700' }}">{{ ucfirst($p->status) }}</div>
                                        <div class="text-slate-500">Status</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 border-t border-[#EDE8DC] px-5 py-3.5 text-xs">
                            <a href="{{ route('admin.paket.edit', $p) }}" class="flex-1 rounded-xl bg-[#1D4ED8] py-2 text-center font-semibold text-white hover:bg-[#0B1F42]">Edit Harga &amp; Info</a>
                            <form method="POST" action="{{ route('admin.paket.destroy', $p) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 font-semibold text-rose-700 hover:bg-rose-50">Draft</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($paketBerbayarList->isNotEmpty())
        <section class="space-y-3">
            <h2 class="font-display text-base font-bold text-[#0B1F42]">Paket Berbayar &amp; Event ({{ $paketBerbayarList->count() }})</h2>
            <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                @foreach ($paketBerbayarList as $p)
                    <article class="flex flex-col justify-between overflow-hidden rounded-[22px] border border-[#D9C7A3] bg-[#FCFBF8] shadow-xs">
                        <div>
                            <div class="flex items-center justify-between gap-2 bg-gradient-to-r from-[#0B1F42] to-[#3B2E1E] px-5 py-3 text-white">
                                <span class="text-xs font-semibold text-sky-100">{{ $p->jalurUjian?->label }} · {{ ucfirst(str_replace('_', ' ', $p->kategori_produk)) }}</span>
                                <span class="rounded-lg bg-[#FEF3C7] px-2.5 py-0.5 text-[11px] font-bold tabular text-[#78350F]">Rp{{ number_format($p->harga_rupiah, 0, ',', '.') }}</span>
                            </div>
                            <div class="p-5">
                                <h3 class="font-display text-base font-bold text-[#0B1F42]">{{ $p->judul }}</h3>
                                <p class="mt-1 line-clamp-2 text-xs text-slate-600">{{ $p->ringkasan ?: 'Belum ada ringkasan paket.' }}</p>
                                <div class="mt-4 grid grid-cols-3 gap-2 rounded-xl bg-[#F4F2EC] p-3 text-center text-[11px]">
                                    <div>
                                        <div class="font-bold tabular text-[#0B1F42]">{{ $p->daftar_soal_count }}</div>
                                        <div class="text-slate-500">Soal</div>
                                    </div>
                                    <div>
                                        <div class="font-bold tabular text-[#0B1F42]">{{ $p->durasi_menit }}m</div>
                                        <div class="text-slate-500">Durasi</div>
                                    </div>
                                    <div>
                                        <div class="font-bold {{ $p->status === 'aktif' ? 'text-emerald-700' : 'text-amber-700' }}">{{ ucfirst($p->status) }}</div>
                                        <div class="text-slate-500">Status</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 border-t border-[#EDE8DC] px-5 py-3.5 text-xs">
                            <a href="{{ route('admin.paket.edit', $p) }}" class="flex-1 rounded-xl bg-[#0B1F42] py-2 text-center font-semibold text-white hover:bg-[#C27803]">Edit Harga &amp; Info</a>
                            <form method="POST" action="{{ route('admin.paket.destroy', $p) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 font-semibold text-rose-700 hover:bg-rose-50">Draft</button>
                            </form>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($daftarPaket->isEmpty())
        <div class="rounded-[22px] border border-dashed border-[#D8D1C2] bg-[#FCFBF8] p-10 text-center text-sm text-slate-500">
            Belum ada paket pada jalur ini. Klik <strong>Buat Paket Baru</strong> di bagian atas untuk menambahkan paket.
        </div>
    @endif
</div>
@endsection
