@extends('layouts.dashboard')

@section('judul', 'Konten & Banner — Admin')
@section('judul_halaman', 'Konten & Banner')

@section('konten')
<div x-data="{ tab: '{{ $tab }}' }" class="space-y-6">
    {{-- Hero Navy Blue --}}
    <section class="overflow-hidden rounded-[24px] border border-[#0B1F42]/20 bg-gradient-to-br from-[#081733] via-[#0B1F42] to-[#133A85] px-6 py-6 text-white shadow-[0_18px_45px_-26px_rgba(8,23,51,0.5)]">
        <h1 class="font-display text-2xl font-bold text-white">Manajemen Konten, Kata Alumni &amp; Mitra Lulusan</h1>
        <p class="mt-1 text-xs text-sky-100/90 sm:text-sm">Atur pengumuman dashboard peserta, ulasan &amp; foto alumni, daftar mitra/instansi tujuan lulusan, jadwal seleksi, perbandingan materi, dan aksi nyata.</p>
    </section>

    {{-- Tab Besar Filter Jalur --}}
    <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-6">
        <a href="{{ route('admin.konten.index', ['tab' => $tab, 'jalur' => 'semua']) }}"
            class="rounded-2xl border p-3.5 text-center font-display text-xs font-bold transition {{ $jalurSlugFilter === 'semua' ? 'border-[#0B1F42] bg-[#0B1F42] text-white' : 'border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#1D4ED8]' }}">
            Semua Jalur
        </a>
        @foreach ($daftarJalur as $j)
            @php $aktifJalur = $jalurSlugFilter === $j->slug; @endphp
            <a href="{{ route('admin.konten.index', ['tab' => $tab, 'jalur' => $j->slug]) }}"
                class="rounded-2xl border p-3.5 text-center font-display text-xs font-bold transition {{ $aktifJalur ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white' : 'border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#1D4ED8]' }}">
                {{ $j->label }}
            </a>
        @endforeach
    </div>

    {{-- Sub-Tab Section --}}
    <div class="flex flex-wrap gap-2">
        @foreach (['pengumuman' => 'Pengumuman Dashboard', 'alumni' => 'Kata Alumni & Foto', 'mitra' => 'Mitra Lulusan', 'jadwal' => 'Jadwal Seleksi', 'materi' => 'Materi 2024 vs 2026', 'aksi' => 'Aksi Nyata'] as $k => $lbl)
            <button type="button" @click="tab = '{{ $k }}'"
                class="rounded-xl px-4 py-2 text-xs font-semibold transition"
                :class="tab === '{{ $k }}' ? 'bg-[#C27803] text-white' : 'border border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:bg-[#ECE8DE]'">
                {{ $lbl }}
            </button>
        @endforeach
    </div>

    {{-- SECTION 1: Pengumuman Dashboard Peserta --}}
    <section x-show="tab === 'pengumuman'" class="space-y-5">
        <form method="POST" action="{{ route('admin.konten.pengumuman.store') }}" class="grid gap-3 rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <input type="text" name="judul" required placeholder="Judul pengumuman" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs sm:col-span-2">
            <select name="jalur_slug" class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs">
                <option value="semua">Semua Jalur</option>
                @foreach ($daftarJalur as $j)
                    <option value="{{ $j->slug }}" @selected($jalurSlugFilter === $j->slug)>{{ $j->label }}</option>
                @endforeach
            </select>
            <select name="tipe" class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs">
                <option value="info">Info (Biru)</option>
                <option value="event">Event (Amber)</option>
                <option value="penting">Penting (Merah)</option>
            </select>
            <textarea name="isi" rows="2" required placeholder="Isi pengumuman singkat yang muncul di atas dashboard peserta..." class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs sm:col-span-2 lg:col-span-4"></textarea>
            <input type="text" name="tautan_label" placeholder="Label tombol (opsional)" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <input type="text" name="tautan_url" placeholder="URL tujuan, mis. /paket-tryout" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs sm:col-span-2">
            <button type="submit" class="rounded-xl bg-[#0B1F42] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8]">Terbitkan Pengumuman</button>
        </form>

        <div class="space-y-3">
            @forelse ($daftarPengumuman as $info)
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4 text-xs">
                    <div>
                        <div class="font-bold text-[#0B1F42]">{{ $info->judul }} <span class="ml-1 rounded bg-[#EEF3FB] px-2 py-0.5 text-[10px] text-[#1D4ED8]">{{ strtoupper($info->jalur_slug) }}</span></div>
                        <p class="mt-0.5 text-slate-600">{{ $info->isi }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <form method="POST" action="{{ route('admin.konten.pengumuman.update', $info) }}">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="rounded-lg border px-3 py-1 font-semibold {{ $info->is_aktif ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-[#DDD7C8] bg-[#F4F2EC] text-slate-600' }}">
                                {{ $info->is_aktif ? 'Ditampilkan' : 'Disembunyikan' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.konten.pengumuman.destroy', $info) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1 font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                        </form>
                    </div>
                </div>
            @empty
                <p class="rounded-2xl border border-dashed border-[#D8D1C2] bg-[#FCFBF8] p-6 text-center text-xs text-slate-500">Belum ada pengumuman.</p>
            @endforelse
        </div>
    </section>

    {{-- SECTION 2: Kata Alumni & Rekomendasi Foto --}}
    <section x-show="tab === 'alumni'" x-cloak class="space-y-5">
        <div class="rounded-2xl border border-[#D9E4F5] bg-[#EEF3FB] p-4 text-xs text-[#0B1F42]">
            <div class="font-bold">Rekomendasi Foto Alumni agar Tampilan Beranda Maksimal:</div>
            <p class="mt-1 leading-relaxed text-slate-700">
                Gunakan potret <strong>setengah badan (sepinggang ke atas)</strong>, menghadap kamera dengan pencahayaan terang dan jelas.
                Format terbaik adalah <strong>PNG atau WebP berlatar transparan (cutout)</strong> ukuran 600×800 px (maks 2 MB), agar potret tampil menyatu di sisi luar kartu testimoni.
            </p>
        </div>

        <form method="POST" action="{{ route('admin.konten.ulasan.store') }}" enctype="multipart/form-data" class="grid gap-3 rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <select name="jalur_ujian_id" required class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs">
                @foreach ($daftarJalur as $j)
                    <option value="{{ $j->id }}" @selected($jalurSlugFilter === $j->slug)>{{ $j->nama_sub_brand }} ({{ $j->label }})</option>
                @endforeach
            </select>
            <input type="text" name="nama_tampil" required placeholder="Nama alumni" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <input type="text" name="instansi_tujuan" required placeholder="Instansi / PTN tujuan lulus" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <input type="number" name="rating" value="5" min="1" max="5" required placeholder="Rating 1-5" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs tabular">
            <input type="number" name="skor_awal" placeholder="Skor awal (opsional)" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs tabular">
            <input type="number" name="skor_akhir" placeholder="Skor akhir (opsional)" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs tabular">
            <input type="number" name="tahun_lulus" value="{{ now()->year }}" placeholder="Tahun lulus" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs tabular">
            <input type="file" name="foto_cutout" accept="image/png,image/webp,image/jpeg" class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-1.5 text-xs">
            <textarea name="komentar" rows="2" required placeholder="Cerita/testimoni asli dari alumni (min 12 karakter)..." class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs sm:col-span-2 lg:col-span-3"></textarea>
            <button type="submit" class="rounded-xl bg-[#0B1F42] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8]">Simpan Kata Alumni</button>
        </form>

        <div class="grid gap-3 md:grid-cols-2">
            @forelse ($daftarUlasan as $u)
                <article class="flex items-start justify-between gap-3 rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4 text-xs">
                    <div class="flex min-w-0 items-start gap-3">
                        @if ($u->foto_cutout_path)
                            <img src="{{ $u->foto_cutout_path }}" alt="{{ $u->nama_tampil }}" class="h-16 w-14 shrink-0 rounded-xl border border-[#EDE8DC] bg-[#F4F2EC] object-cover object-top">
                        @else
                            <div class="flex h-16 w-14 shrink-0 items-center justify-center rounded-xl border border-dashed border-[#D8D1C2] bg-[#F4F2EC] text-[10px] font-semibold text-slate-500">Tanpa Foto</div>
                        @endif
                        <div class="min-w-0">
                            <div class="font-bold text-[#0B1F42]">{{ $u->nama_tampil }} <span class="font-normal text-[#1D4ED8]">· {{ $u->jalurUjian?->label }}</span></div>
                            <div class="text-[11px] text-slate-500">{{ $u->instansi_tujuan }} · {{ $u->rating }}★</div>
                            <p class="mt-1 line-clamp-2 text-slate-700">"{{ $u->komentar }}"</p>
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-col gap-1.5">
                        <form method="POST" action="{{ route('admin.konten.ulasan.toggle', $u) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="w-full rounded-lg border px-2.5 py-1 text-[11px] font-semibold {{ $u->is_tampil ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-[#DDD7C8] bg-[#F4F2EC] text-slate-600' }}">
                                {{ $u->is_tampil ? 'Ditampilkan' : 'Disembunyikan' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.konten.ulasan.destroy', $u) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full rounded-lg border border-rose-200 px-2.5 py-1 text-[11px] font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-[#D8D1C2] bg-[#FCFBF8] p-6 text-center text-xs text-slate-500 md:col-span-2">Belum ada kata alumni tersimpan.</p>
            @endforelse
        </div>
    </section>

    {{-- SECTION 3: Mitra Lulusan Kami (Instansi, BUMN, Kedinasan, PTN) --}}
    <section x-show="tab === 'mitra'" x-cloak class="space-y-5">
        <form method="POST" action="{{ route('admin.konten.mitra.store') }}" enctype="multipart/form-data" class="grid gap-3 rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 sm:grid-cols-2 lg:grid-cols-5">
            @csrf
            <select name="jalur_ujian_id" required class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs">
                @foreach ($daftarJalur as $j)
                    <option value="{{ $j->id }}" @selected($jalurSlugFilter === $j->slug)>{{ $j->label }}</option>
                @endforeach
            </select>
            <input type="text" name="nama_instansi" required placeholder="Nama instansi / PTN / BUMN" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs lg:col-span-2">
            <select name="kategori" required class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs">
                <option value="Instansi">Instansi ASN</option>
                <option value="BUMN">BUMN</option>
                <option value="PTN">PTN</option>
                <option value="Kedinasan">Kedinasan</option>
            </select>
            <input type="number" name="jumlah_lulusan" value="0" min="0" placeholder="Jml lulusan (opsional)" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs tabular">
            <input type="file" name="logo" accept="image/png,image/webp,image/jpeg" class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-1.5 text-xs sm:col-span-2 lg:col-span-3">
            <button type="submit" class="rounded-xl bg-[#0B1F42] px-4 py-2 text-xs font-semibold text-white hover:bg-[#1D4ED8] sm:col-span-2">Tambah Mitra Lulusan</button>
        </form>

        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($daftarMitra as $m)
                <article class="flex items-center justify-between gap-3 rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4 text-xs">
                    <div class="flex min-w-0 items-center gap-3">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl border border-[#EDE8DC] bg-[#F4F2EC] p-1">
                            @if ($m->logo_path)
                                <img src="{{ $m->logo_path }}" alt="{{ $m->nama_instansi }}" class="max-h-full max-w-full object-contain">
                            @else
                                <i data-lucide="building-2" class="h-5 w-5 text-[#1D4ED8]"></i>
                            @endif
                        </div>
                        <div class="min-w-0">
                            <div class="truncate font-bold text-[#0B1F42]">{{ $m->nama_instansi }}</div>
                            <div class="text-[11px] text-slate-500">{{ $m->kategori }} · {{ $m->jalurUjian?->label }} @if ($m->jumlah_lulusan > 0) · {{ $m->jumlah_lulusan }} lulus @endif</div>
                        </div>
                    </div>
                    <div class="flex shrink-0 flex-col gap-1">
                        <form method="POST" action="{{ route('admin.konten.mitra.toggle', $m) }}">
                            @csrf
                            @method('PATCH')
                            <button type="submit" class="rounded-lg border px-2 py-1 text-[10px] font-semibold {{ $m->is_tampil ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : 'border-[#DDD7C8] bg-[#F4F2EC] text-slate-600' }}">
                                {{ $m->is_tampil ? 'Tampil' : 'Sembunyi' }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('admin.konten.mitra.destroy', $m) }}">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="rounded-lg border border-rose-200 px-2 py-1 text-[10px] font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                        </form>
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-[#D8D1C2] bg-[#FCFBF8] p-6 text-center text-xs text-slate-500 sm:col-span-2 lg:col-span-3">Belum ada mitra lulusan kustom. Beranda akan menampilkan daftar logo instansi/PTN/BUMN resmi sementara hingga Anda menambahkannya di sini.</p>
            @endforelse
        </div>
    </section>

    {{-- SECTION 4: Jadwal Seleksi --}}
    <section x-show="tab === 'jadwal'" x-cloak class="space-y-5">
        <form method="POST" action="{{ route('admin.konten.jadwal.store') }}" class="grid gap-3 rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <select name="jalur_ujian_id" required class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs">
                @foreach ($daftarJalur as $j)
                    <option value="{{ $j->id }}">{{ $j->label }}</option>
                @endforeach
            </select>
            <input type="text" name="judul_tahap" required placeholder="Nama tahap seleksi" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <input type="date" name="mulai_pada" required class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <button type="submit" class="rounded-xl bg-[#0B1F42] px-4 py-2 text-xs font-semibold text-white">Tambah Jadwal</button>
            <input type="text" name="keterangan" placeholder="Keterangan singkat..." class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs sm:col-span-2 lg:col-span-4">
        </form>

        <div class="space-y-2.5">
            @foreach ($daftarJadwal as $jdw)
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4 text-xs">
                    <div>
                        <span class="font-bold text-[#0B1F42]">{{ $jdw->judul_tahap }}</span> · <span class="text-[#1D4ED8]">{{ $jdw->jalurUjian?->label }}</span>
                        <div class="text-slate-500">{{ $jdw->mulai_pada?->translatedFormat('d M Y') }} · {{ $jdw->keterangan }}</div>
                    </div>
                    <form method="POST" action="{{ route('admin.konten.jadwal.destroy', $jdw) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1 font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                    </form>
                </div>
            @endforeach
        </div>
    </section>

    {{-- SECTION 5: Perbandingan Materi 2024 vs 2026 --}}
    <section x-show="tab === 'materi'" x-cloak class="space-y-5">
        <form method="POST" action="{{ route('admin.konten.materi.store') }}" class="grid gap-3 rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <select name="jalur_ujian_id" required class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs">
                @foreach ($daftarJalur as $j)
                    <option value="{{ $j->id }}">{{ $j->label }}</option>
                @endforeach
            </select>
            <input type="text" name="subtes_kode" required placeholder="Subtes (TWK/TIU/TKP)" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <input type="text" name="nama_modul" required placeholder="Nama modul" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <select name="status_perubahan" class="rounded-xl border border-[#DDD7C8] bg-[#F4F2EC] px-3 py-2 text-xs">
                <option value="tetap">Tetap</option>
                <option value="diperluas">Diperluas</option>
                <option value="baru">Baru</option>
                <option value="dihapus">Dihapus</option>
            </select>
            <input type="text" name="materi_lama" required placeholder="Cakupan 2024" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs sm:col-span-2">
            <input type="text" name="materi_baru" required placeholder="Cakupan 2026" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs sm:col-span-2">
            <input type="text" name="catatan_analis" placeholder="Catatan analis singkat..." class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs sm:col-span-3">
            <button type="submit" class="rounded-xl bg-[#0B1F42] px-4 py-2 text-xs font-semibold text-white">Tambah Materi</button>
        </form>

        <div class="overflow-x-auto rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8]">
            <table class="w-full min-w-[700px] text-left text-xs">
                <thead class="border-b border-[#E6E1D6] bg-[#F4F2EC] font-semibold text-slate-600">
                    <tr>
                        <th class="px-4 py-3">Modul</th>
                        <th class="px-4 py-3">2024</th>
                        <th class="px-4 py-3">2026</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EDE8DC]">
                    @foreach ($daftarMateri as $m)
                        <tr>
                            <td class="px-4 py-3 font-semibold text-[#0B1F42]">{{ $m->subtes_kode }} · {{ $m->nama_modul }}</td>
                            <td class="px-4 py-3 text-slate-600">{{ $m->materi_lama }}</td>
                            <td class="px-4 py-3 text-slate-800">{{ $m->materi_baru }}</td>
                            <td class="px-4 py-3 uppercase font-bold text-[#1D4ED8]">{{ $m->status_perubahan }}</td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('admin.konten.materi.destroy', $m) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="text-rose-700 hover:underline">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </section>

    {{-- SECTION 6: Aksi Nyata --}}
    <section x-show="tab === 'aksi'" x-cloak class="space-y-5">
        <form method="POST" action="{{ route('admin.konten.aksi.store') }}" class="grid gap-3 rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 sm:grid-cols-2 lg:grid-cols-3">
            @csrf
            <input type="text" name="judul" required placeholder="Judul kegiatan aksi nyata" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <input type="text" name="kategori" required placeholder="Kategori (Riset, Event, Sosial)" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <input type="text" name="dampak_angka" required placeholder="Hasil nyata (mis. 500 peserta)" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <input type="date" name="tanggal_kegiatan" required class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <input type="text" name="lokasi" required placeholder="Lokasi kegiatan" class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs">
            <button type="submit" class="rounded-xl bg-[#0B1F42] px-4 py-2 text-xs font-semibold text-white">Tambah Aksi Nyata</button>
            <textarea name="ringkasan" rows="2" required placeholder="Ringkasan kegiatan nyata..." class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2 text-xs sm:col-span-2 lg:col-span-3"></textarea>
        </form>

        <div class="space-y-2.5">
            @forelse ($daftarAksi as $ak)
                <div class="flex items-center justify-between gap-3 rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4 text-xs">
                    <div>
                        <span class="font-bold text-[#0B1F42]">{{ $ak->judul }}</span> · <span class="text-[#C27803]">{{ $ak->dampak_angka }}</span>
                        <div class="text-slate-500">{{ $ak->tanggal_kegiatan?->translatedFormat('d M Y') }} · {{ $ak->lokasi }}</div>
                    </div>
                    <form method="POST" action="{{ route('admin.konten.aksi.destroy', $ak) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1 font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                    </form>
                </div>
            @empty
                <p class="rounded-2xl border border-dashed border-[#D8D1C2] bg-[#FCFBF8] p-6 text-center text-xs text-slate-500">Belum ada catatan aksi nyata.</p>
            @endforelse
        </div>
    </section>
</div>
@endsection
