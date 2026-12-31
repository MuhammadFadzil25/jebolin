@props([
    'daftarAlumni' => collect(),
])

<div class="grid grid-cols-1 gap-x-10 gap-y-16 lg:grid-cols-2">
    @foreach ($daftarAlumni as $ulasan)
        @php
            $kolomKanan = $loop->index % 2 === 1;
            $warnaAksen = $ulasan->jalurUjian?->warna_primer ?? '#059669';
            $suffixAlumni = match ($ulasan->jalurUjian?->slug) {
                'bumn' => 'BUMN',
                'pppk' => 'PPPK',
                'kedinasan' => 'Kedinasan',
                'utbk' => 'PTN',
                default => 'ASN',
            };
        @endphp
        {{-- Outer-Edge Mirrored Layout: Kolom Kiri foto di UJUNG KIRI memakan sisi kiri box; Kolom Kanan foto di UJUNG KANAN memakan sisi kanan box --}}
        <article class="group relative flex items-end pt-10 {{ $kolomKanan ? 'flex-row lg:flex-row-reverse' : 'flex-row' }}">
            {{-- Foto Transparan Diperbesar di Sisi Luar & Memakan Sebagian Sisi Box --}}
            <div class="relative z-20 shrink-0 self-end {{ $kolomKanan ? '-mr-12 sm:-mr-16 lg:-mr-0 lg:-ml-16' : '-mr-12 sm:-mr-16' }}">
                <div class="pointer-events-none absolute bottom-3 left-1/2 h-36 w-36 -translate-x-1/2 rounded-full opacity-20 blur-2xl"
                    style="background-color: {{ $warnaAksen }};"></div>
                <img src="{{ $ulasan->foto_cutout_path ?: '/images/alumni-1-cutout.png' }}"
                    alt="Potret alumni {{ $ulasan->nama_tampil }}"
                    class="relative z-10 -mt-16 h-72 w-auto object-contain object-bottom drop-shadow-[0_22px_30px_rgba(11,31,66,0.34)] transition duration-300 group-hover:scale-[1.03] sm:-mt-20 sm:h-80 lg:h-[21rem] {{ $kolomKanan ? 'lg:-scale-x-100' : '' }}">
            </div>

            {{-- Kotak Berisi TEKS SAJA (padding dalam besar pada sisi yang dimakan foto) --}}
            <div class="relative z-10 flex-1 rounded-2xl border border-[#DCE5F2] bg-[#FCFBF8] py-5 shadow-lg transition duration-200 group-hover:border-[#1D4ED8]/50 group-hover:shadow-xl dark:border-blue-400/20 dark:bg-[#0D1A33] sm:py-6 {{ $kolomKanan ? 'pl-14 pr-5 sm:pl-18 sm:pr-6 lg:pl-6 lg:pr-18' : 'pl-14 pr-5 sm:pl-18 sm:pr-6' }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-0.5 text-amber-400" aria-label="Rating {{ $ulasan->rating }} dari 5">
                        @for ($i = 1; $i <= 5; $i++)
                            <i data-lucide="star" class="h-3.5 w-3.5 {{ $i <= $ulasan->rating ? 'fill-amber-400 text-amber-400' : 'text-slate-300 dark:text-slate-600' }}"></i>
                        @endfor
                    </div>
                    <span class="rounded-md px-2 py-0.5 text-[10px] text-white" style="background-color: {{ $warnaAksen }}">
                        <x-brand-text :suffix="$suffixAlumni" />
                    </span>
                </div>

                <p class="mt-3 text-sm leading-relaxed text-slate-700 dark:text-blue-50/95">
                    "{{ $ulasan->komentar }}"
                </p>

                <div class="mt-4 flex flex-wrap items-end justify-between gap-2 border-t border-slate-100 pt-3.5 dark:border-white/10">
                    <div>
                        <div class="font-display text-sm font-bold text-slate-900 dark:text-white">{{ $ulasan->nama_tampil }}</div>
                        <div class="text-xs font-medium text-slate-500 dark:text-slate-300/90">{{ $ulasan->instansi_tujuan }}{{ $ulasan->tahun_lulus ? ' · '.$ulasan->tahun_lulus : '' }}</div>
                    </div>
                    @if ($ulasan->skor_awal && $ulasan->skor_akhir)
                        <span class="rounded-lg bg-emerald-500/15 px-2.5 py-1 text-[11px] font-semibold tabular text-emerald-700 dark:text-emerald-300">
                            {{ $ulasan->skor_awal }} → {{ $ulasan->skor_akhir }}
                        </span>
                    @endif
                </div>
            </div>
        </article>
    @endforeach
</div>
