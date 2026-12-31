@php
    $jalurNavigasi = [
        ['slug' => 'cpns', 'suffix' => 'ASN', 'warnaGelap' => '#38BDF8', 'warnaTerang' => '#1D4ED8'],
        ['slug' => 'bumn', 'suffix' => 'BUMN', 'warnaGelap' => '#34D399', 'warnaTerang' => '#0284C7'],
        ['slug' => 'pppk', 'suffix' => 'PPPK', 'warnaGelap' => '#FBBF24', 'warnaTerang' => '#B45309'],
        ['slug' => 'kedinasan', 'suffix' => 'Kedinasan', 'warnaGelap' => '#FB7185', 'warnaTerang' => '#BE123C'],
        ['slug' => 'utbk', 'suffix' => 'PTN', 'warnaGelap' => '#C084FC', 'warnaTerang' => '#6D28D9'],
    ];
    $slugAktif = request()->route('slug');
    $petaKunciNavbar = app(\App\Services\Keamanan\KunciHalamanService::class)->petaStatus();
@endphp

<div x-data="{
    menuBuka: false,
    isDark: document.documentElement.classList.contains('dark'),
    init() {
        window.addEventListener('jebolin-tema-berubah', (e) => {
            this.isDark = e.detail.dark;
        });
    }
}" class="sticky top-0 z-40 shadow-sm dark:shadow-lg">
    <!-- FIRST NAVBAR (Adaptive Light / Dark · Blue-Forward Light Mode) -->
    <header class="border-b border-blue-100 bg-white/95 backdrop-blur dark:border-slate-800/80 dark:bg-[#0B1528]/95">
        <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
            <a href="{{ route('beranda') }}" class="flex items-center">
                <x-logo-jebolin suffix=".com" warnaAksen="#38BDF8" warnaAksenTerang="#1D4ED8" ukuran="md" :modeGelap="false" />
            </a>

            <nav class="hidden items-center gap-1 md:flex" aria-label="Navigasi utama">
                <a href="{{ route('beranda') }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('beranda') ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-100 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-0' : 'text-slate-600 hover:bg-blue-50/70 hover:text-blue-800 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white' }}">
                    Beranda
                </a>
                <a href="{{ route('materi') }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('materi') ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-100 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-0' : 'text-slate-600 hover:bg-blue-50/70 hover:text-blue-800 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white' }}">
                    Materi
                </a>
                <a href="{{ route('publik.cek-formasi') }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('publik.cek-formasi') ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-100 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-0' : 'text-slate-600 hover:bg-blue-50/70 hover:text-blue-800 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white' }}">
                    Cek Formasi
                </a>
                <a href="{{ route('alumni') }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('alumni') ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-100 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-0' : 'text-slate-600 hover:bg-blue-50/70 hover:text-blue-800 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white' }}">
                    Alumni
                </a>
                <a href="{{ route('aksi-nyata') }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('aksi-nyata') ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-100 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-0' : 'text-slate-600 hover:bg-blue-50/70 hover:text-blue-800 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white' }}">
                    Aksi Nyata
                </a>
                <a href="{{ route('produk') }}"
                    class="rounded-lg px-3.5 py-2 text-sm font-semibold transition {{ request()->routeIs('produk') ? 'bg-blue-50 text-blue-700 ring-1 ring-blue-100 dark:bg-sky-500/15 dark:text-sky-300 dark:ring-0' : 'text-slate-600 hover:bg-blue-50/70 hover:text-blue-800 dark:text-slate-300 dark:hover:bg-white/10 dark:hover:text-white' }}">
                    Produk
                </a>
            </nav>

            <div class="hidden items-center gap-2.5 md:flex">
                <button type="button" @click="window.toggleTemaJebolin()"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-blue-200 bg-blue-50/70 text-blue-700 transition hover:bg-blue-100 dark:border-slate-700 dark:bg-slate-800 dark:text-amber-300 dark:hover:bg-slate-700"
                    :title="isDark ? 'Ganti ke Tema Terang' : 'Ganti ke Tema Gelap'" aria-label="Toggle tema">
                    <span x-show="isDark"><i data-lucide="sun" class="h-4 w-4"></i></span>
                    <span x-show="!isDark" x-cloak><i data-lucide="moon" class="h-4 w-4"></i></span>
                </button>

                <a href="{{ route('login') }}"
                    class="rounded-xl bg-blue-600 px-4 py-2 text-sm font-semibold text-white shadow-xs transition hover:bg-blue-700 dark:bg-sky-400 dark:text-slate-950 dark:hover:bg-sky-300">
                    Masuk
                </a>
            </div>

            <div class="flex items-center gap-2 md:hidden">
                <button type="button" @click="window.toggleTemaJebolin()"
                    class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-blue-200 bg-blue-50 text-blue-700 dark:border-slate-700 dark:bg-slate-800 dark:text-amber-300" aria-label="Toggle tema">
                    <span x-show="isDark"><i data-lucide="sun" class="h-4 w-4"></i></span>
                    <span x-show="!isDark" x-cloak><i data-lucide="moon" class="h-4 w-4"></i></span>
                </button>
                <button @click="menuBuka = !menuBuka" class="inline-flex h-10 w-10 items-center justify-center rounded-lg border border-blue-200 text-slate-700 dark:border-slate-700 dark:text-slate-200" aria-label="Buka menu">
                    <i data-lucide="menu" class="h-5 w-5"></i>
                </button>
            </div>
        </div>

        <div x-show="menuBuka" x-cloak class="border-t border-blue-100 bg-white px-4 py-3 dark:border-slate-800 dark:bg-[#0B1528] md:hidden">
            <div class="flex flex-col gap-1">
                <a href="{{ route('beranda') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-blue-50 dark:text-slate-200">Beranda</a>
                <a href="{{ route('materi') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-blue-50 dark:text-slate-200">Materi</a>
                <a href="{{ route('publik.cek-formasi') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-blue-50 dark:text-slate-200">Cek Formasi</a>
                <a href="{{ route('alumni') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-blue-50 dark:text-slate-200">Alumni</a>
                <a href="{{ route('aksi-nyata') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-blue-50 dark:text-slate-200">Aksi Nyata</a>
                <a href="{{ route('produk') }}" class="rounded-lg px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-blue-50 dark:text-slate-200">Produk</a>
                <a href="{{ route('login') }}" class="mt-1 rounded-lg bg-blue-600 px-3 py-2 text-center text-sm font-semibold text-white dark:bg-sky-400 dark:text-slate-950">Masuk</a>
            </div>
        </div>
    </header>

    <!-- SECOND NAVBAR: Adaptive Light/Dark Centered Ecosystem Dock -->
    <nav class="border-b border-blue-100 bg-[#F4F8FF]/95 backdrop-blur-md dark:border-white/10 dark:bg-[#071022]/95" aria-label="Navigasi ekosistem Jebolin">
        <div class="mx-auto flex max-w-7xl items-stretch justify-center overflow-x-auto px-2 sm:px-6 lg:px-8">
            <div class="flex items-stretch justify-center divide-x divide-blue-200/70 dark:divide-white/[0.07]">
                @foreach ($jalurNavigasi as $item)
                    @php
                        $aktif = request()->routeIs('beranda.jalur') && $slugAktif === $item['slug'];
                        $isTerkunci = (bool) ($petaKunciNavbar['jalur_'.$item['slug']]['terkunci'] ?? false);
                    @endphp
                    <a href="{{ route('beranda.jalur', ['slug' => $item['slug']]) }}"
                        class="group relative flex shrink-0 items-center justify-center gap-1.5 px-4 py-2.5 transition-all duration-200 sm:px-6 {{ $aktif ? 'bg-blue-100/80 opacity-100 dark:bg-white/[0.08]' : 'opacity-90 hover:bg-blue-50 hover:opacity-100 dark:opacity-80 dark:hover:bg-white/[0.04]' }}"
                        @if ($isTerkunci) title="Akses sementara terkunci" @endif>
                        <x-logo-jebolin
                            :suffix="$item['suffix']"
                            :warnaAksen="$item['warnaGelap']"
                            :warnaAksenTerang="$item['warnaTerang']"
                            ukuran="xs"
                            :modeGelap="false" />
                        @if ($isTerkunci)
                            <i data-lucide="lock" class="h-3 w-3 shrink-0 text-slate-400 dark:text-slate-500" aria-label="Terkunci"></i>
                        @endif
                        <span class="logo-seg1-adaptive absolute inset-x-0 bottom-0 h-[3px] transition-all duration-200 {{ $aktif ? 'opacity-100' : 'opacity-0 group-hover:opacity-60' }}"
                            style="--aksen-terang: {{ $item['warnaTerang'] }}; --aksen-gelap: {{ $item['warnaGelap'] }};"></span>
                    </a>
                @endforeach
            </div>
        </div>
    </nav>
</div>
