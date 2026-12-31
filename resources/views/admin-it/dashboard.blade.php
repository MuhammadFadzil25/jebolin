@extends('layouts.dashboard')

@section('judul', 'Dashboard — jebolin.com')
@section('judul_halaman', 'Dashboard')

@section('konten')
<div class="space-y-6">
    {{-- Hero Ringkas Navy Blue --}}
    <section class="overflow-hidden rounded-[24px] border border-[#0B1F42]/20 bg-gradient-to-br from-[#081733] via-[#0B1F42] to-[#133A85] px-6 py-6 text-white shadow-[0_18px_45px_-26px_rgba(8,23,51,0.5)]">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h1 class="font-display text-2xl font-bold text-white">
                    {{ $adalahAdminIt ? 'Dashboard Statistik & Trafik Web' : 'Dashboard Manajemen Soal & Konten' }}
                </h1>
                <p class="mt-1 text-xs text-sky-100/90 sm:text-sm">
                    {{ $adalahAdminIt
                        ? 'Pantau pengunjung web real-time, sumber trafik, IP akses, pembayaran berhasil, serta kesehatan sistem jebolin.com.'
                        : 'Pantau kesiapan paket, kelengkapan soal SKD 110 standar BKN (TWK 30 · TIU 35 · TKP 45), dan laporan peserta.' }}
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.paket.index') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#FCFBF8] px-4 py-2.5 text-xs font-semibold text-[#0B1F42] hover:bg-[#ECE8DE]">
                    <i data-lucide="package" class="h-4 w-4 text-[#1D4ED8]"></i>
                    <span>Manajemen Paket</span>
                </a>
                <a href="{{ route('admin.soal.create') }}" class="inline-flex items-center gap-1.5 rounded-xl bg-[#D97706] px-4 py-2.5 text-xs font-semibold text-white hover:bg-[#B45309]">
                    <i data-lucide="plus" class="h-4 w-4"></i>
                    <span>Input Soal Baru</span>
                </a>
            </div>
        </div>
    </section>

    {{-- Bagian 1: Analitik Pengunjung Web gaya Hostinger (Khusus Admin IT) --}}
    @if ($adalahAdminIt && $analitikWeb)
        @php
            $maksHarian = max(1, collect($analitikWeb['grafik_harian'])->max('total') ?? 1);
            $totalPerangkat = max(1, array_sum($analitikWeb['distribusi_perangkat']));
        @endphp
        <section class="space-y-4">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <h2 class="font-display text-lg font-bold text-[#0B1F42]">Analitik Pengunjung Web (7 Hari Terakhir)</h2>
                    <p class="text-xs text-slate-600">Terekam otomatis dari setiap kunjungan halaman publik — termasuk IP, sumber trafik, perangkat, dan klik CTA.</p>
                </div>
                <span class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-[11px] font-semibold text-emerald-800">
                    Tracking Real Aktif
                </span>
            </div>

            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-2xl border border-[#D9E4F5] bg-[#EEF3FB] p-5">
                    <div class="text-xs font-medium text-[#1D4ED8]">Total Kunjungan (7h)</div>
                    <div class="mt-2 font-display text-3xl font-bold tabular text-[#0B1F42]">{{ number_format($analitikWeb['total_kunjungan_7h'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] font-medium text-slate-600">Hari ini: {{ number_format($analitikWeb['kunjungan_hari_ini'], 0, ',', '.') }} kunjungan</div>
                </div>
                <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-5">
                    <div class="text-xs font-medium text-slate-500">Pengunjung Unik (IP)</div>
                    <div class="mt-2 font-display text-3xl font-bold tabular text-[#1D4ED8]">{{ number_format($analitikWeb['pengunjung_unik_ip_7h'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] font-medium text-slate-500">Alamat IP berbeda 7 hari</div>
                </div>
                <div class="rounded-2xl border border-amber-200 bg-[#FEF9EC] p-5">
                    <div class="text-xs font-medium text-[#8B5E15]">Klik Halaman CTA</div>
                    <div class="mt-2 font-display text-3xl font-bold tabular text-[#C27803]">{{ number_format($analitikWeb['klik_cta_7h'], 0, ',', '.') }}</div>
                    <div class="mt-1 text-[11px] font-medium text-[#8B5E15]">Daftar, masuk, jalur &amp; produk</div>
                </div>
                <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-5">
                    <div class="text-xs font-medium text-slate-500">Rasio Mobile</div>
                    @php $persenMobile = (int) round(($analitikWeb['distribusi_perangkat']['Mobile'] / $totalPerangkat) * 100); @endphp
                    <div class="mt-2 font-display text-3xl font-bold tabular text-[#0B1F42]">{{ $persenMobile }}%</div>
                    <div class="mt-1 text-[11px] font-medium text-slate-500">
                        Desktop {{ $analitikWeb['distribusi_perangkat']['Desktop'] }} · Mobile {{ $analitikWeb['distribusi_perangkat']['Mobile'] }}
                    </div>
                </div>
            </div>

            <div class="grid gap-5 lg:grid-cols-12">
                {{-- Grafik Bar Trafik Harian --}}
                <div class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5 lg:col-span-7">
                    <div class="flex items-center justify-between gap-2">
                        <h3 class="font-display text-sm font-bold text-[#0B1F42]">Tren Kunjungan Harian</h3>
                        <span class="text-[11px] text-slate-500">Total hit vs IP unik</span>
                    </div>
                    <div class="mt-5 grid grid-cols-7 items-end gap-2 sm:gap-3" style="height: 170px;">
                        @foreach ($analitikWeb['grafik_harian'] as $hari)
                            @php
                                $tinggiTotal = $hari['total'] > 0 ? max(10, (int) round(($hari['total'] / $maksHarian) * 100)) : 4;
                                $tinggiUnik = $hari['unik'] > 0 ? max(8, (int) round(($hari['unik'] / $maksHarian) * 100)) : 2;
                            @endphp
                            <div class="flex h-full flex-col items-center justify-end gap-1.5">
                                <span class="text-[10px] font-bold tabular text-[#0B1F42]">{{ $hari['total'] }}</span>
                                <div class="flex h-28 w-full items-end justify-center gap-1 rounded-lg bg-[#F4F2EC] p-1">
                                    <div class="w-1/2 rounded-t bg-[#1D4ED8] transition-all" style="height: {{ $tinggiTotal }}%" title="Total: {{ $hari['total'] }}"></div>
                                    <div class="w-1/2 rounded-t bg-[#D97706] transition-all" style="height: {{ $tinggiUnik }}%" title="Unik IP: {{ $hari['unik'] }}"></div>
                                </div>
                                <span class="text-[10px] font-medium text-slate-500">{{ $hari['label'] }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Sumber Trafik & Perangkat --}}
                <div class="space-y-4 lg:col-span-5">
                    <div class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5">
                        <h3 class="font-display text-sm font-bold text-[#0B1F42]">Sumber Trafik (Referrer)</h3>
                        <div class="mt-3 space-y-2.5 text-xs">
                            @forelse ($analitikWeb['sumber_trafik'] as $src)
                                <div class="flex items-center justify-between gap-2 rounded-xl border border-[#EDE8DC] bg-[#F4F2EC] px-3 py-2">
                                    <span class="truncate font-semibold text-[#0B1F42]">{{ $src['sumber'] }}</span>
                                    <span class="shrink-0 font-bold tabular text-[#1D4ED8]">{{ $src['jumlah'] }}</span>
                                </div>
                            @empty
                                <p class="py-3 text-center text-slate-500">Belum ada data trafik 7 hari terakhir.</p>
                            @endforelse
                        </div>
                    </div>

                    <div class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-5">
                        <h3 class="font-display text-sm font-bold text-[#0B1F42]">Halaman Paling Sering Diklik</h3>
                        <div class="mt-3 space-y-2 text-xs">
                            @forelse (array_slice($analitikWeb['halaman_populer'], 0, 5) as $hal)
                                <div class="flex items-center justify-between gap-2">
                                    <span class="truncate font-mono-tech text-[11px] font-semibold text-[#0B1F42]">{{ $hal['path'] }}</span>
                                    <span class="shrink-0 tabular text-slate-600"><strong>{{ $hal['jumlah'] }}</strong> hit · {{ $hal['unik'] }} IP</span>
                                </div>
                            @empty
                                <p class="py-2 text-center text-slate-500">Belum ada catatan halaman.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            {{-- Tabel IP & Trafik Terbaru --}}
            <div class="overflow-hidden rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8]">
                <div class="flex items-center justify-between border-b border-[#E6E1D6] bg-[#F4F2EC] px-5 py-3.5">
                    <h3 class="font-display text-sm font-bold text-[#0B1F42]">Riwayat Pengunjung &amp; IP Terbaru</h3>
                    <span class="text-[11px] font-medium text-slate-500">20 akses terakhir</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[680px] text-left text-xs">
                        <thead>
                            <tr class="border-b border-[#EDE8DC] text-[11px] font-semibold text-slate-500">
                                <th class="px-5 py-3">Waktu (WIB)</th>
                                <th class="px-5 py-3">Alamat IP</th>
                                <th class="px-5 py-3">Halaman</th>
                                <th class="px-5 py-3">Sumber</th>
                                <th class="px-5 py-3">Perangkat</th>
                                <th class="px-5 py-3">Pengguna</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#EDE8DC]">
                            @forelse ($analitikWeb['kunjungan_terbaru'] as $kv)
                                <tr>
                                    <td class="whitespace-nowrap px-5 py-2.5 text-slate-600">{{ $kv->dibuat_pada?->translatedFormat('d M, H:i') }}</td>
                                    <td class="whitespace-nowrap px-5 py-2.5 font-mono-tech font-semibold text-[#1D4ED8]">{{ $kv->ip_address }}</td>
                                    <td class="px-5 py-2.5">
                                        <span class="font-mono-tech text-[#0B1F42]">{{ $kv->path }}</span>
                                        @if ($kv->is_klik_cta)
                                            <span class="ml-1 rounded bg-amber-100 px-1.5 py-0.5 text-[10px] font-bold text-[#8B5E15]">CTA</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-2.5 text-slate-600">{{ $kv->referer_host ?: 'Langsung' }}</td>
                                    <td class="px-5 py-2.5 text-slate-600">{{ $kv->perangkat }}</td>
                                    <td class="px-5 py-2.5 text-slate-600">{{ $kv->user?->name ?? 'Tamu' }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-6 text-center text-slate-500">Belum ada kunjungan tercatat. Buka halaman publik untuk melihat trafik masuk secara otomatis.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif

    {{-- Bagian 2: Statistik Sistem --}}
    <section class="space-y-4">
        <h2 class="font-display text-lg font-bold text-[#0B1F42]">Statistik Sistem</h2>
        <div class="grid grid-cols-2 gap-4 {{ $adalahAdminIt ? 'lg:grid-cols-4' : 'lg:grid-cols-4' }}">
            <a href="{{ route('admin.paket.index') }}" class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-5 transition hover:border-[#1D4ED8]">
                <div class="text-xs font-medium text-slate-500">Paket Aktif</div>
                <div class="mt-2 font-display text-2xl font-bold tabular text-[#1D4ED8]">{{ $statistik['total_paket_aktif'] }} <span class="text-sm font-semibold text-slate-400">/ {{ $statistik['total_paket'] }}</span></div>
            </a>
            <a href="{{ route('admin.soal.index') }}" class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-5 transition hover:border-[#1D4ED8]">
                <div class="text-xs font-medium text-slate-500">Bank Soal Aktif</div>
                <div class="mt-2 font-display text-2xl font-bold tabular text-[#0B1F42]">{{ $statistik['total_soal'] }}</div>
            </a>
            <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-5">
                <div class="text-xs font-medium text-slate-500">Sesi Selesai &amp; Lulus PG</div>
                <div class="mt-2 font-display text-2xl font-bold tabular text-[#0B1F42]">{{ $statistik['sesi_selesai'] }}</div>
                <div class="mt-0.5 text-[11px] font-medium text-emerald-700">{{ $statistik['sesi_lulus_pg'] }} lulus PG ({{ $statistik['persen_lulus_pg'] }}%)</div>
            </div>
            <a href="{{ route('admin.laporan-soal') }}" class="rounded-2xl border border-[#D9E4F5] bg-[#EEF3FB] p-5 transition hover:border-[#1D4ED8]">
                <div class="text-xs font-medium text-[#1D4ED8]">Laporan Soal Menunggu</div>
                <div class="mt-2 font-display text-2xl font-bold tabular text-[#0B1F42]">{{ $statistik['laporan_menunggu'] }}</div>
            </a>
            @if ($adalahAdminIt)
                <a href="{{ route('admin.akun.index') }}" class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-5 transition hover:border-[#1D4ED8]">
                    <div class="text-xs font-medium text-slate-500">Akun Aktif</div>
                    <div class="mt-2 font-display text-2xl font-bold tabular text-[#0B1F42]">{{ $statistik['pengguna_aktif'] }} <span class="text-sm font-semibold text-slate-400">/ {{ $statistik['total_pengguna'] }}</span></div>
                </a>
                <a href="{{ route('admin.pembayaran') }}" class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-5 transition hover:border-emerald-500">
                    <div class="text-xs font-medium text-emerald-800">Pembayaran Berhasil</div>
                    <div class="mt-2 font-display text-2xl font-bold tabular text-emerald-900">{{ $statistik['pembayaran_berhasil_jumlah'] }}</div>
                    <div class="mt-0.5 text-[11px] font-semibold tabular text-emerald-800">Rp{{ number_format($statistik['pembayaran_berhasil_nominal'], 0, ',', '.') }}</div>
                </a>
                <a href="{{ route('admin.pembayaran', ['status' => 'menunggu_verifikasi']) }}" class="rounded-2xl border border-amber-200 bg-[#FEF9EC] p-5 transition hover:border-[#C27803]">
                    <div class="text-xs font-medium text-[#8B5E15]">Perlu Verifikasi Bayar</div>
                    <div class="mt-2 font-display text-2xl font-bold tabular text-[#C27803]">{{ $statistik['pending_pembayaran'] }}</div>
                </a>
                <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-5">
                    <div class="text-xs font-medium text-slate-500">Formasi Aktif SSCASN</div>
                    <div class="mt-2 font-display text-2xl font-bold tabular text-[#0B1F42]">{{ number_format($statistik['total_formasi'], 0, ',', '.') }}</div>
                </div>
            @endif
        </div>
    </section>

    {{-- Progres Bank Soal SKD Standar BKN (110 Soal) --}}
    <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="font-display text-base font-bold text-[#0B1F42]">Acuan Komposisi Resmi SKD CPNS (110 Soal · 100 Menit)</h2>
                <p class="text-xs text-slate-600">Standar BKN: TWK 30 soal (PG 65) · TIU 35 soal (PG 80) · TKP 45 soal (PG 166).</p>
            </div>
            <a href="{{ route('admin.soal.index') }}" class="text-xs font-semibold text-[#1D4ED8] underline underline-offset-4">Buka Bank Soal →</a>
        </div>
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            @foreach ($rekapSubtes as $sub)
                @php $persen = $sub['target_bkn'] > 0 ? min(100, (int) round(($sub['jumlah_soal'] / $sub['target_bkn']) * 100)) : 0; @endphp
                <div class="rounded-2xl border border-[#EDE8DC] bg-[#F4F2EC] p-4">
                    <div class="flex items-center justify-between text-xs font-semibold">
                        <span class="text-[#0B1F42]">{{ $sub['kode'] }} · {{ $sub['nama'] }}</span>
                        <span class="tabular text-[#1D4ED8]">{{ $sub['jumlah_soal'] }} / {{ $sub['target_bkn'] }} soal</span>
                    </div>
                    <div class="mt-2.5 h-2.5 w-full overflow-hidden rounded-full bg-[#DDD7C8]">
                        <div class="h-full rounded-full {{ $sub['jumlah_soal'] >= $sub['target_bkn'] ? 'bg-emerald-600' : 'bg-[#1D4ED8]' }}" style="width: {{ $persen }}%"></div>
                    </div>
                </div>
            @endforeach
        </div>
    </section>

    @if ($adalahAdminIt)
        <div class="grid gap-5 lg:grid-cols-12">
            {{-- Ringkasan Paket --}}
            <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-6 lg:col-span-6">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display text-base font-bold text-[#0B1F42]">Paket Terbaru</h2>
                    <a href="{{ route('admin.paket.index') }}" class="text-xs font-semibold text-[#1D4ED8] underline underline-offset-4">Lihat semua</a>
                </div>
                <div class="mt-4 space-y-2.5">
                    @foreach ($paketTerbaru as $p)
                        <div class="flex items-center justify-between gap-3 rounded-xl border border-[#EDE8DC] bg-[#F4F2EC] px-4 py-3 text-xs">
                            <div class="min-w-0">
                                <div class="truncate font-bold text-[#0B1F42]">{{ $p->judul }}</div>
                                <div class="text-[11px] text-slate-500">{{ $p->jalurUjian?->label }} · {{ $p->daftar_soal_count }} soal · {{ $p->is_gratis ? 'Gratis' : 'Rp'.number_format($p->harga_rupiah, 0, ',', '.') }}</div>
                            </div>
                            <a href="{{ route('admin.paket.soal', $p) }}" class="shrink-0 rounded-lg bg-[#0B1F42] px-2.5 py-1.5 font-semibold text-white hover:bg-[#1D4ED8]">Kelola</a>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Aktivitas Tim Terbaru (Khusus Admin IT) --}}
            <section class="rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8] p-6 lg:col-span-6">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="font-display text-base font-bold text-[#0B1F42]">Aktivitas Tim Terbaru</h2>
                    <a href="{{ route('admin.log') }}" class="text-xs font-semibold text-[#1D4ED8] underline underline-offset-4">Log lengkap</a>
                </div>
                <div class="mt-4 space-y-2.5">
                    @forelse ($logTerbaru as $log)
                        <div class="rounded-xl border border-[#EDE8DC] bg-[#F4F2EC] px-3.5 py-2.5 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-[#0B1F42]">{{ $log->actor?->name ?? 'Sistem' }} <span class="font-normal text-[#1D4ED8]">({{ $log->role_aktif }})</span></span>
                                <span class="text-[11px] text-slate-500">{{ $log->dibuat_pada?->translatedFormat('d M, H:i') }}</span>
                            </div>
                            <div class="mt-0.5 text-slate-600">{{ str_replace('_', ' ', $log->aksi) }}</div>
                        </div>
                    @empty
                        <p class="py-4 text-center text-xs text-slate-500">Belum ada aktivitas tercatat.</p>
                    @endforelse
                </div>
            </section>
        </div>
    @endif
</div>
@endsection
