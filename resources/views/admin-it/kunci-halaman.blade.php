@extends('layouts.dashboard')

@section('judul', 'Kunci Halaman — Admin IT · jebolin.com')
@section('judul_halaman', 'Kunci Halaman')

@section('konten')
<div class="space-y-6">
    {{-- HERO SERAGAM DASHBOARD --}}
    <section class="relative overflow-hidden rounded-[26px] border border-[#0B1F42]/20 bg-gradient-to-br from-[#081733] via-[#0E2759] to-[#133A85] text-white shadow-[0_22px_52px_-26px_rgba(8,23,51,0.55)]">
        <div class="flex h-[4px] w-full" aria-hidden="true">
            <span class="w-[56%] bg-[#1D4ED8]"></span>
            <span class="w-[26%] bg-[#38BDF8]"></span>
            <span class="w-[18%] bg-[#D97706]"></span>
        </div>

        <div class="relative px-6 py-7 sm:px-8 sm:py-8">
            <div class="pointer-events-none absolute -right-12 -top-12 h-44 w-44 rounded-full bg-sky-400/15 blur-2xl" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -bottom-16 right-1/3 h-40 w-40 rounded-full bg-amber-400/10 blur-2xl" aria-hidden="true"></div>

            <div class="relative flex flex-col justify-between gap-6 lg:flex-row lg:items-center">
                <div class="min-w-0 max-w-2xl">
                    <h2 class="font-display text-2xl font-bold leading-tight tracking-tight text-white sm:text-[2rem]">
                        Kontrol Akses &amp; Kunci Halaman
                    </h2>
                    <p class="mt-2 text-sm leading-relaxed text-sky-100/90">
                        Buka atau kunci setiap halaman publik satu per satu. Perubahan langsung aktif di seluruh web dan tercatat di Log Aktivitas.
                    </p>
                </div>

                <div class="relative flex shrink-0 flex-wrap items-center gap-2.5">
                    <form method="POST" action="{{ route('admin.kunci-halaman.grup') }}">
                        @csrf
                        <input type="hidden" name="grup" value="second_navbar">
                        <input type="hidden" name="terkunci" value="1">
                        <button type="submit"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#D97706] px-5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#B45309]">
                            <i data-lucide="lock" class="h-4 w-4"></i>
                            <span>Kunci Semua Second Navbar</span>
                        </button>
                    </form>
                    <form method="POST" action="{{ route('admin.kunci-halaman.grup') }}">
                        @csrf
                        <input type="hidden" name="grup" value="second_navbar">
                        <input type="hidden" name="terkunci" value="0">
                        <button type="submit"
                            class="inline-flex h-11 items-center justify-center gap-2 rounded-xl bg-[#FCFBF8] px-5 text-sm font-semibold text-[#0B1F42] shadow-sm transition hover:bg-[#F4F2EC]">
                            <i data-lucide="unlock" class="h-4 w-4 text-[#1D4ED8]"></i>
                            <span>Buka Semua Second Navbar</span>
                        </button>
                    </form>
                </div>
            </div>

            <div class="relative mt-6 grid grid-cols-2 gap-3 border-t border-white/15 pt-5 lg:grid-cols-4">
                <div class="rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3.5">
                    <div class="text-[11px] font-medium text-sky-200">Total Halaman</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $ringkasan['total'] }}</div>
                </div>
                <div class="rounded-2xl border border-emerald-300/35 bg-emerald-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-emerald-200">Terbuka</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $ringkasan['terbuka'] }}</div>
                </div>
                <div class="rounded-2xl border border-amber-300/35 bg-amber-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-amber-200">Terkunci</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $ringkasan['terkunci'] }}</div>
                </div>
                <div class="rounded-2xl border border-rose-300/35 bg-rose-500/15 px-4 py-3.5">
                    <div class="text-[11px] font-medium text-rose-200">Jalur Second Navbar Dikunci</div>
                    <div class="mt-1 font-display text-2xl font-bold tabular text-white">{{ $ringkasan['jalur_terkunci'] }}/5</div>
                </div>
            </div>
        </div>
    </section>

    {{-- GRUP 1: SECOND NAVBAR (EKOSISTEM JALUR) --}}
    <section class="space-y-4">
        <div>
            <h3 class="font-display text-lg font-bold text-[#0B1F42] sm:text-xl">Second Navbar · Ekosistem Jalur</h3>
            <p class="mt-0.5 text-xs text-slate-600">Default terkunci agar pengunjung fokus di Beranda. Buka satu per satu saat konten jalur sudah siap (mis. jebolinASN lebih dulu).</p>
        </div>

        <div class="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
            @foreach ($secondNavbar as $item)
                <article class="flex flex-col justify-between overflow-hidden rounded-[22px] border {{ $item['terkunci'] ? 'border-amber-300/80 bg-[#FEF9EC]' : 'border-emerald-300/80 bg-[#FCFBF8]' }} shadow-xs">
                    <div class="h-1.5 w-full {{ $item['terkunci'] ? 'bg-[#D97706]' : 'bg-emerald-600' }}"></div>
                    <div class="flex flex-1 flex-col justify-between p-5">
                        <div>
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <h4 class="font-display text-base font-bold text-[#0B1F42]">{{ $item['nama_halaman'] }}</h4>
                                    <div class="mt-0.5 font-mono text-xs text-slate-500">{{ $item['path_url'] }}</div>
                                </div>
                                <span class="inline-flex shrink-0 items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $item['terkunci'] ? 'bg-amber-200/80 text-[#78350F]' : 'bg-emerald-100 text-emerald-800' }}">
                                    <i data-lucide="{{ $item['terkunci'] ? 'lock' : 'unlock' }}" class="h-3 w-3"></i>
                                    <span>{{ $item['terkunci'] ? 'Terkunci' : 'Terbuka' }}</span>
                                </span>
                            </div>

                            <form method="POST" action="{{ route('admin.kunci-halaman.toggle', $item['kunci']) }}" class="mt-4 space-y-3">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="terkunci" value="{{ $item['terkunci'] ? '0' : '1' }}">

                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600">Pesan saat dikunci</label>
                                    <input type="text" name="pesan_kunci" value="{{ $item['pesan_kunci'] }}" maxlength="255"
                                        class="mt-1 w-full rounded-xl border border-[#DDD6C7] bg-[#FCFBF8] px-3 py-2 text-xs text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none">
                                </div>

                                <div class="flex items-center gap-2">
                                    <button type="submit"
                                        class="inline-flex h-10 flex-1 items-center justify-center gap-1.5 rounded-xl text-xs font-semibold text-white transition {{ $item['terkunci'] ? 'bg-emerald-700 hover:bg-emerald-800' : 'bg-[#0B1F42] hover:bg-[#C27803]' }}">
                                        <i data-lucide="{{ $item['terkunci'] ? 'unlock' : 'lock' }}" class="h-3.5 w-3.5"></i>
                                        <span>{{ $item['terkunci'] ? 'Buka Akses' : 'Kunci Halaman' }}</span>
                                    </button>
                                    <a href="{{ url($item['path_url']).'?preview=1' }}" target="_blank" rel="noopener"
                                        class="inline-flex h-10 items-center justify-center rounded-xl border border-[#DDD6C7] bg-[#FCFBF8] px-3 text-xs font-semibold text-[#0B1F42] transition hover:border-[#1D4ED8] hover:text-[#1D4ED8]"
                                        title="Pratinjau halaman sebagai Admin IT">
                                        <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                                    </a>
                                </div>
                            </form>
                        </div>

                        @if ($item['updated_at'])
                            <div class="mt-4 border-t border-[#E6E1D6] pt-2.5 text-[10.5px] text-slate-500">
                                Diperbarui {{ $item['updated_at'] }} WIB{{ $item['pengubah'] ? ' · '.$item['pengubah'] : '' }}
                            </div>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </section>

    {{-- GRUP 2: FIRST NAVBAR (HALAMAN PUBLIK) --}}
    <section class="space-y-4">
        <div>
            <h3 class="font-display text-lg font-bold text-[#0B1F42] sm:text-xl">First Navbar · Halaman Publik</h3>
            <p class="mt-0.5 text-xs text-slate-600">Kontrol visibilitas halaman utama di navigasi atas (default seluruhnya terbuka).</p>
        </div>

        <div class="overflow-hidden rounded-[22px] border border-[#DDD6C7] bg-[#FCFBF8] shadow-xs">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#E6E1D6] text-left text-xs">
                    <thead class="bg-[#F4F2EC] text-[#0B1F42]">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">Halaman</th>
                            <th class="px-4 py-3.5 font-bold">Status</th>
                            <th class="px-4 py-3.5 font-bold">Pesan Saat Dikunci</th>
                            <th class="px-5 py-3.5 text-right font-bold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#EDE8DC]">
                        @foreach ($firstNavbar as $item)
                            <tr class="transition hover:bg-[#F4F2EC]/50">
                                <td class="px-5 py-4">
                                    <div class="font-display text-sm font-bold text-[#0B1F42]">{{ $item['nama_halaman'] }}</div>
                                    <div class="font-mono text-[11px] text-slate-500">{{ $item['path_url'] }}</div>
                                </td>
                                <td class="px-4 py-4">
                                    <span class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[11px] font-bold {{ $item['terkunci'] ? 'bg-amber-200/80 text-[#78350F]' : 'bg-emerald-100 text-emerald-800' }}">
                                        <i data-lucide="{{ $item['terkunci'] ? 'lock' : 'check-circle-2' }}" class="h-3 w-3"></i>
                                        <span>{{ $item['terkunci'] ? 'Terkunci' : 'Terbuka' }}</span>
                                    </span>
                                </td>
                                <td class="px-4 py-4 text-slate-600">
                                    <form id="form-kunci-{{ $item['kunci'] }}" method="POST" action="{{ route('admin.kunci-halaman.toggle', $item['kunci']) }}" class="flex items-center gap-2">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="terkunci" value="{{ $item['terkunci'] ? '0' : '1' }}">
                                        <input type="text" name="pesan_kunci" value="{{ $item['pesan_kunci'] }}" maxlength="255"
                                            class="w-full min-w-[200px] rounded-lg border border-[#DDD6C7] bg-[#F4F2EC]/60 px-3 py-1.5 text-xs text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                                    </form>
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <button type="submit" form="form-kunci-{{ $item['kunci'] }}"
                                            class="inline-flex h-9 items-center gap-1.5 rounded-xl px-3.5 text-xs font-semibold text-white transition {{ $item['terkunci'] ? 'bg-emerald-700 hover:bg-emerald-800' : 'bg-[#0B1F42] hover:bg-[#C27803]' }}">
                                            <i data-lucide="{{ $item['terkunci'] ? 'unlock' : 'lock' }}" class="h-3.5 w-3.5"></i>
                                            <span>{{ $item['terkunci'] ? 'Buka' : 'Kunci' }}</span>
                                        </button>
                                        <a href="{{ url($item['path_url']).'?preview=1' }}" target="_blank" rel="noopener"
                                            class="inline-flex h-9 w-9 items-center justify-center rounded-xl border border-[#DDD6C7] bg-[#FCFBF8] text-[#0B1F42] transition hover:border-[#1D4ED8] hover:text-[#1D4ED8]"
                                            title="Pratinjau halaman">
                                            <i data-lucide="external-link" class="h-3.5 w-3.5"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</div>
@endsection
