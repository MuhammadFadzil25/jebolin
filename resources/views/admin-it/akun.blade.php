@extends('layouts.dashboard')

@section('judul', 'Manajemen Akun — jebolin.com')
@section('judul_halaman', 'Manajemen Akun')

@section('konten')
<div x-data="{ bukaTambah: false }" class="space-y-6">
    <section class="overflow-hidden rounded-[24px] border border-[#0B1F42]/20 bg-gradient-to-br from-[#081733] via-[#0B1F42] to-[#133A85] px-6 py-6 text-white">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-bold text-white">Manajemen Akun &amp; Role</h1>
                <p class="mt-1 text-xs text-sky-100/90 sm:text-sm">Kelola akun Admin IT, Admin pengelola konten/soal, dan peserta aktif. Akses eksklusif Admin IT.</p>
            </div>
            <button type="button" @click="bukaTambah = !bukaTambah"
                class="inline-flex items-center gap-1.5 rounded-xl bg-[#D97706] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#B45309]">
                <i data-lucide="user-plus" class="h-4 w-4"></i>
                <span>Tambah Akun Baru</span>
            </button>
        </div>
    </section>

    <section class="grid grid-cols-2 gap-4 sm:grid-cols-5">
        <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4">
            <div class="text-[11px] font-medium text-slate-500">Total Akun</div>
            <div class="mt-1 font-display text-2xl font-bold tabular text-[#0B1F42]">{{ $ringkasanRole['semua'] }}</div>
        </div>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4">
            <div class="text-[11px] font-medium text-emerald-800">Akun Aktif</div>
            <div class="mt-1 font-display text-2xl font-bold tabular text-emerald-900">{{ $ringkasanRole['aktif'] }}</div>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-[#FEF9EC] p-4">
            <div class="text-[11px] font-medium text-[#8B5E15]">Admin IT</div>
            <div class="mt-1 font-display text-2xl font-bold tabular text-[#C27803]">{{ $ringkasanRole['admin_it'] }}</div>
        </div>
        <div class="rounded-2xl border border-[#D9E4F5] bg-[#EEF3FB] p-4">
            <div class="text-[11px] font-medium text-[#1D4ED8]">Admin Konten</div>
            <div class="mt-1 font-display text-2xl font-bold tabular text-[#0B1F42]">{{ $ringkasanRole['admin'] }}</div>
        </div>
        <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4">
            <div class="text-[11px] font-medium text-slate-500">Peserta</div>
            <div class="mt-1 font-display text-2xl font-bold tabular text-[#0B1F42]">{{ $ringkasanRole['peserta'] }}</div>
        </div>
    </section>

    <section x-show="bukaTambah" x-cloak class="rounded-[22px] border border-[#D9C7A3] bg-[#FEF9EC] p-6">
        <h2 class="font-display text-base font-bold text-[#0B1F42]">Buat Akun Pengelola / Peserta</h2>
        <form method="POST" action="{{ route('admin.akun.store') }}" class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @csrf
            <input type="text" name="name" placeholder="Nama lengkap" required class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3.5 py-2.5 text-xs">
            <input type="email" name="email" placeholder="email@domain.com" required class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3.5 py-2.5 text-xs">
            <input type="password" name="password" placeholder="Kata sandi (min 8)" required class="rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3.5 py-2.5 text-xs">
            <div class="flex gap-2">
                <select name="role_slug" class="flex-1 rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3 py-2.5 text-xs font-semibold">
                    <option value="admin">Admin</option>
                    <option value="admin_it">Admin IT</option>
                    <option value="tim_konten">Tim Konten</option>
                    <option value="peserta">Peserta</option>
                </select>
                <button type="submit" class="rounded-xl bg-[#0B1F42] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#1D4ED8]">Simpan</button>
            </div>
        </form>
    </section>

    <form method="GET" action="{{ route('admin.akun.index') }}" class="flex flex-wrap gap-2 rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4">
        @foreach (['semua' => 'Semua Role', 'admin_it' => 'Admin IT', 'admin' => 'Admin', 'tim_konten' => 'Tim Konten', 'peserta' => 'Peserta'] as $rKey => $rLbl)
            <a href="{{ route('admin.akun.index', ['role' => $rKey, 'q' => $q]) }}"
                class="rounded-xl px-3.5 py-2 text-xs font-semibold transition {{ $roleFilter === $rKey ? 'bg-[#0B1F42] text-white' : 'border border-[#DDD7C8] bg-[#F4F2EC] text-[#0B1F42] hover:bg-[#ECE8DE]' }}">
                {{ $rLbl }}
            </a>
        @endforeach
        <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama atau email..."
            class="min-w-[200px] flex-1 rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] px-3.5 py-2 text-xs">
        <input type="hidden" name="role" value="{{ $roleFilter }}">
        <button type="submit" class="rounded-xl bg-[#1D4ED8] px-4 py-2 text-xs font-semibold text-white">Cari</button>
    </form>

    <section class="overflow-hidden rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8]">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px] text-left text-xs">
                <thead class="border-b border-[#E6E1D6] bg-[#F4F2EC] font-semibold text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Pengguna</th>
                        <th class="px-5 py-3.5">Role</th>
                        <th class="px-5 py-3.5">Jalur Fokus</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EDE8DC]">
                    @forelse ($daftarAkun as $akun)
                        <tr>
                            <td class="px-5 py-3.5">
                                <div class="font-bold text-[#0B1F42]">{{ $akun->name }}</div>
                                <div class="text-[11px] text-slate-500">{{ $akun->email }}</div>
                            </td>
                            <td class="px-5 py-3.5">
                                @if ($akun->id === auth()->id())
                                    <span class="rounded-md bg-[#EEF3FB] px-2.5 py-1 font-semibold text-[#1D4ED8]">{{ $akun->labelRole() }}</span>
                                @else
                                    <form method="POST" action="{{ route('admin.akun.role', $akun) }}" class="inline-flex items-center gap-1.5">
                                        @csrf
                                        @method('PATCH')
                                        <select name="role_slug" onchange="this.form.submit()" class="rounded-lg border border-[#DDD7C8] bg-[#F4F2EC] px-2.5 py-1 text-xs font-semibold text-[#0B1F42]">
                                            <option value="admin_it" @selected($akun->role_slug->value === 'admin_it')>Admin IT</option>
                                            <option value="admin" @selected($akun->role_slug->value === 'admin')>Admin</option>
                                            <option value="tim_konten" @selected($akun->role_slug->value === 'tim_konten')>Tim Konten</option>
                                            <option value="peserta" @selected($akun->role_slug->value === 'peserta')>Peserta</option>
                                        </select>
                                    </form>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $akun->jalurFokus?->nama_sub_brand ?? '-' }}</td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-md px-2 py-0.5 font-semibold {{ $akun->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                                    {{ $akun->is_active ? 'Aktif' : 'Nonaktif' }}
                                </span>
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                @if ($akun->id !== auth()->id())
                                    <form method="POST" action="{{ route('admin.akun.status', $akun) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="rounded-lg border px-3 py-1.5 font-semibold {{ $akun->is_active ? 'border-rose-200 text-rose-700 hover:bg-rose-50' : 'border-emerald-300 text-emerald-700 hover:bg-emerald-50' }}">
                                            {{ $akun->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-8 text-center text-slate-500">Tidak ada akun yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($daftarAkun->hasPages())
            <div class="border-t border-[#E6E1D6] px-5 py-3">{{ $daftarAkun->links() }}</div>
        @endif
    </section>
</div>
@endsection
