@extends('layouts.dashboard')

@section('judul', 'Log Aktivitas Sistem — Admin IT')
@section('judul_halaman', 'Log Aktivitas')

@section('konten')
<div x-data="adminLogViewer()" class="space-y-6">

    {{-- BANNER + RINGKASAN LOG LINTAS ROLE GAYA KWARDA (Navy Blue + Warm Amber) --}}
    <section class="overflow-hidden rounded-[24px] border border-[#0B1F42]/15 bg-gradient-to-r from-[#081733] via-[#0B1F42] to-[#13316B] p-6 text-white shadow-[0_20px_50px_-28px_rgba(11,31,66,0.45)] sm:p-7">
        <div class="flex flex-col justify-between gap-4 border-b border-white/10 pb-5 lg:flex-row lg:items-center">
            <div>
                <h2 class="font-display text-2xl font-bold text-white">Log Aktivitas Sistem</h2>
                <p class="mt-0.5 text-xs font-medium text-sky-100/80">
                    Rekaman aksi Admin IT, Tim Konten, dan Peserta beserta waktu WIB dan status.
                </p>
            </div>

            <div class="relative w-full lg:w-72">
                <i data-lucide="search" class="pointer-events-none absolute left-3 top-1/2 h-3.5 w-3.5 -translate-y-1/2 text-sky-100/60"></i>
                <input type="text" x-model="search" placeholder="Cari aktor, aktivitas, IP..."
                    class="h-10 w-full rounded-xl border border-white/15 bg-black/20 pl-9 pr-3 text-xs font-semibold text-white placeholder:text-sky-100/60 focus:border-[#D97706] focus:outline-none">
            </div>
        </div>

        <div class="mt-5 grid grid-cols-3 gap-3">
            <div class="rounded-2xl border border-white/12 bg-black/20 px-4 py-3">
                <p class="text-[11px] font-medium text-amber-300">Admin IT</p>
                <p class="mt-1 font-display text-xl font-bold tabular text-white">{{ $roleCounts['admin_it'] ?? 0 }}</p>
            </div>
            <div class="rounded-2xl border border-white/12 bg-black/20 px-4 py-3">
                <p class="text-[11px] font-medium text-sky-200">Tim Konten</p>
                <p class="mt-1 font-display text-xl font-bold tabular text-white">{{ $roleCounts['tim_konten'] ?? 0 }}</p>
            </div>
            <div class="rounded-2xl border border-white/12 bg-black/20 px-4 py-3">
                <p class="text-[11px] font-medium text-emerald-200">Peserta</p>
                <p class="mt-1 font-display text-xl font-bold tabular text-white">{{ $roleCounts['peserta'] ?? 0 }}</p>
            </div>
        </div>
    </section>

    {{-- TABEL LOG 3 TAB (UMUM, BERHASIL, ERROR) + FILTER ROLE --}}
    <section class="overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs">
        <div class="h-1 w-full bg-gradient-to-r from-[#0B1F42] via-[#1D4ED8] to-[#C27803]"></div>

        <div class="flex flex-col justify-between gap-3 border-b border-[#E6E1D6] bg-[#F4F2EC] px-6 py-4 lg:flex-row lg:items-center">
            <div class="inline-flex flex-wrap gap-1 rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] p-1">
                <button type="button" @click="logTab = 'umum'"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition"
                    :class="logTab === 'umum' ? 'bg-[#0B1F42] text-white' : 'text-slate-600 hover:text-[#0B1F42]'">
                    Umum ({{ $logsUmum->count() }})
                </button>
                <button type="button" @click="logTab = 'berhasil'"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition"
                    :class="logTab === 'berhasil' ? 'bg-emerald-700 text-white' : 'text-slate-600 hover:text-emerald-700'">
                    Berhasil ({{ $logsBerhasil->count() }})
                </button>
                <button type="button" @click="logTab = 'error'"
                    class="rounded-lg px-3.5 py-1.5 text-xs font-semibold transition"
                    :class="logTab === 'error' ? 'bg-rose-700 text-white' : 'text-slate-600 hover:text-rose-700'">
                    Error ({{ $logsError->count() }})
                </button>
            </div>

            <div class="inline-flex flex-wrap gap-1 rounded-xl border border-[#DDD7C8] bg-[#FCFBF8] p-1 text-[11px]">
                <button type="button" @click="roleFilter = 'all'" class="rounded-lg px-3 py-1.5 font-semibold transition" :class="roleFilter === 'all' ? 'bg-[#1D4ED8] text-white' : 'text-slate-600'">Semua</button>
                <button type="button" @click="roleFilter = 'admin_it'" class="rounded-lg px-3 py-1.5 font-semibold transition" :class="roleFilter === 'admin_it' ? 'bg-[#1D4ED8] text-white' : 'text-slate-600'">Admin IT</button>
                <button type="button" @click="roleFilter = 'admin'" class="rounded-lg px-3 py-1.5 font-semibold transition" :class="roleFilter === 'admin' ? 'bg-[#1D4ED8] text-white' : 'text-slate-600'">Admin ({{ $roleCounts['admin'] ?? 0 }})</button>
                <button type="button" @click="roleFilter = 'tim_konten'" class="rounded-lg px-3 py-1.5 font-semibold transition" :class="roleFilter === 'tim_konten' ? 'bg-[#1D4ED8] text-white' : 'text-slate-600'">Tim Konten</button>
                <button type="button" @click="roleFilter = 'peserta'" class="rounded-lg px-3 py-1.5 font-semibold transition" :class="roleFilter === 'peserta' ? 'bg-[#1D4ED8] text-white' : 'text-slate-600'">Peserta</button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="border-b border-[#E6E1D6] bg-[#FCFBF8] text-[11px] font-semibold text-[#0B1F42]">
                    <tr>
                        <th class="px-6 py-3">Tanggal &amp; Jam</th>
                        <th class="px-4 py-3">Aktor &amp; Peran</th>
                        <th class="px-4 py-3">Aktivitas &amp; Keterangan</th>
                        <th class="px-6 py-3 text-right">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EDE8DC]">
                    <template x-for="item in filteredLogs" :key="logTab + '-' + item.id">
                        <tr class="hover:bg-[#F4F2EC]/60">
                            <td class="whitespace-nowrap px-6 py-3.5 font-semibold tabular text-slate-600" x-text="item.time_label"></td>
                            <td class="px-4 py-3.5">
                                <p class="font-bold text-[#0B1F42]" x-text="item.user_name"></p>
                                <p class="text-[11px] text-slate-500" x-text="item.role_label"></p>
                            </td>
                            <td class="px-4 py-3.5">
                                <p class="font-semibold text-slate-800" x-text="item.description"></p>
                                <p class="mt-0.5 text-[11px] text-slate-500" x-text="'Kode Aksi: ' + item.action_label"></p>
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-right">
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold"
                                    :class="item.status === 'error' ? 'bg-rose-50 text-rose-700 ring-1 ring-rose-200' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200'"
                                    x-text="item.status === 'error' ? 'Error' : 'Berhasil'"></span>
                            </td>
                        </tr>
                    </template>
                    <template x-if="filteredLogs.length === 0">
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-xs text-slate-500">Tidak ada catatan aktivitas sesuai filter.</td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </section>
</div>

<script>
    function adminLogViewer() {
        return {
            logTab: 'umum',
            roleFilter: 'all',
            search: '',
            logsUmum: @json($logsUmum),
            logsBerhasil: @json($logsBerhasil),
            logsError: @json($logsError),
            get filteredLogs() {
                const source = this.logTab === 'berhasil'
                    ? this.logsBerhasil
                    : (this.logTab === 'error' ? this.logsError : this.logsUmum);
                const q = this.search.trim().toLowerCase();
                return source.filter((item) => {
                    if (this.roleFilter !== 'all' && item.role !== this.roleFilter) return false;
                    if (!q) return true;
                    return (item.user_name || '').toLowerCase().includes(q)
                        || (item.description || '').toLowerCase().includes(q)
                        || (item.action_label || '').toLowerCase().includes(q)
                        || (item.role_label || '').toLowerCase().includes(q);
                });
            }
        };
    }
</script>
@endsection
