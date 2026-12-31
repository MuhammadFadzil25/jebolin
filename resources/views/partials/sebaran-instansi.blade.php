@props([
    'daftarInstansi' => [],
    'subBrand' => 'jebolinASN',
    'warnaPrimer' => '#10B981',
])

<section class="border-y border-[#DCE5F2] bg-[#EAF0FA] py-14 dark:border-slate-800 dark:bg-[#09142B]">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <h2 class="font-display text-2xl font-bold tracking-tight text-[#0B1F42] dark:text-white">Alumni kami sudah di mana saja</h2>
            <span class="text-sm font-medium text-[#1D4ED8] dark:text-slate-400">Sebaran {{ $subBrand }}</span>
        </div>

        <div class="mt-7 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($daftarInstansi as $instansi)
                <div class="flex items-center gap-3 rounded-xl border border-[#C9D8EE] bg-[#FCFBF8] px-4 py-3.5 shadow-2xs dark:border-white/10 dark:bg-[#0F1F40]">
                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg text-white" style="background-color: {{ $warnaPrimer }}">
                        <i data-lucide="building-2" class="h-4 w-4"></i>
                    </span>
                    <span class="text-sm font-semibold leading-tight text-[#0B1F42] dark:text-slate-100">{{ $instansi }}</span>
                </div>
            @endforeach
        </div>
    </div>
</section>
