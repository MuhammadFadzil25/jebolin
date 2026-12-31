@extends('layouts.dashboard')

@section('judul', 'Verifikasi Pembayaran — Admin IT')
@section('judul_halaman', 'Pembayaran')

@section('konten')
<div class="space-y-6">
    <section class="grid grid-cols-2 gap-4 lg:grid-cols-4">
        <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-5">
            <div class="text-xs font-medium text-slate-500">Total Lunas</div>
            <div class="mt-2 font-display text-2xl font-bold tabular text-emerald-800">Rp{{ number_format($ringkasan['total_lunas'], 0, ',', '.') }}</div>
            <div class="mt-0.5 text-xs text-slate-500">{{ $ringkasan['jumlah_lunas'] }} transaksi</div>
        </div>
        <div class="rounded-2xl border border-amber-200 bg-[#FEF9EC] p-5">
            <div class="text-xs font-medium text-[#8B5E15]">Perlu Verifikasi</div>
            <div class="mt-2 font-display text-2xl font-bold tabular text-[#C27803]">{{ $ringkasan['perlu_cek'] }}</div>
        </div>
        <div class="rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-5">
            <div class="text-xs font-medium text-slate-500">Menunggu Bayar</div>
            <div class="mt-2 font-display text-2xl font-bold tabular text-[#0B1F42]">{{ $ringkasan['menunggu'] }}</div>
        </div>
        <div class="rounded-2xl border border-[#D9E4F5] bg-[#EEF3FB] p-5">
            <div class="text-xs font-medium text-[#1D4ED8]">Webhook Gateway</div>
            <div class="mt-2 font-display text-sm font-bold text-[#0B1F42]">/api/v1/webhook/pembayaran</div>
            <div class="mt-0.5 text-[11px] text-slate-600">HMAC-SHA256 aktif bila secret diisi</div>
        </div>
    </section>

    <div class="flex flex-wrap gap-2">
        @foreach (['semua' => 'Semua', 'menunggu_verifikasi' => 'Perlu Cek', 'menunggu' => 'Menunggu', 'lunas' => 'Lunas', 'ditolak' => 'Ditolak'] as $key => $label)
            <a href="{{ route('admin.pembayaran', ['status' => $key]) }}"
                class="rounded-xl px-4 py-2 text-xs font-semibold transition {{ $statusFilter === $key ? 'bg-[#0B1F42] text-white' : 'border border-[#E6E1D6] bg-[#FCFBF8] text-slate-700 hover:bg-[#ECE8DE]' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <section class="overflow-hidden rounded-[22px] border border-[#E6E1D6] bg-[#FCFBF8]">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[780px] text-left text-sm">
                <thead class="border-b border-[#E6E1D6] bg-[#F4F2EC] text-xs font-semibold text-slate-600">
                    <tr>
                        <th class="px-5 py-3.5">Invoice &amp; Waktu</th>
                        <th class="px-5 py-3.5">Peserta</th>
                        <th class="px-5 py-3.5">Item</th>
                        <th class="px-5 py-3.5">Nominal</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#EDE8DC]">
                    @forelse ($daftarTransaksi as $trx)
                        @php
                            $badge = match ($trx->status) {
                                'lunas' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                'menunggu_verifikasi' => 'bg-amber-50 text-amber-800 border-amber-200',
                                'ditolak' => 'bg-rose-50 text-rose-700 border-rose-200',
                                default => 'bg-[#F4F2EC] text-slate-700 border-[#DDD7C8]',
                            };
                        @endphp
                        <tr>
                            <td class="px-5 py-4">
                                <div class="font-mono-tech text-xs font-bold text-[#1D4ED8]">{{ $trx->nomor_invoice }}</div>
                                <div class="mt-0.5 text-[11px] text-slate-500">{{ $trx->created_at?->translatedFormat('d M Y, H:i') }} WIB</div>
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-[#0B1F42]">{{ $trx->user?->name ?? '-' }}</div>
                                <div class="text-xs text-slate-500">{{ $trx->user?->email ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-700">
                                <div class="font-semibold">{{ $trx->paketTryout?->judul ?? ($trx->meta_json['judul_item'] ?? str_replace('_', ' ', $trx->jenis_item)) }}</div>
                                <div class="text-[11px] text-slate-500">{{ strtoupper($trx->provider ?? 'qris') }}</div>
                            </td>
                            <td class="px-5 py-4 font-display text-sm font-bold tabular text-[#0B1F42]">
                                Rp{{ number_format($trx->nominal_rupiah, 0, ',', '.') }}
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $badge }}">
                                    {{ ucfirst(str_replace('_', ' ', $trx->status)) }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                @if ($trx->status !== 'lunas' && auth()->user()->isRole(\App\Enums\RoleSlug::AdminIt))
                                    <div class="inline-flex items-center gap-2">
                                        <form method="POST" action="{{ route('admin.pembayaran.setujui', $trx) }}">
                                            @csrf
                                            <button type="submit" class="rounded-lg bg-emerald-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-emerald-800">
                                                Setujui &amp; Aktifkan
                                            </button>
                                        </form>
                                        @if ($trx->status !== 'ditolak')
                                            <form method="POST" action="{{ route('admin.pembayaran.tolak', $trx) }}">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                                    Tolak
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @elseif ($trx->status === 'lunas')
                                    <span class="text-xs font-medium text-emerald-700">Aktif · {{ $trx->dibayar_pada?->translatedFormat('d M H:i') }}</span>
                                @else
                                    <span class="text-xs text-slate-400">Hanya Admin IT</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada transaksi pembayaran pada filter ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
