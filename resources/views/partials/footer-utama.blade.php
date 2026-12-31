<footer class="bg-[#F4F2EC] pt-12 text-slate-700 dark:bg-[#060C1A] dark:text-slate-200 sm:pt-16">
    {{-- CTA Band Berlatar Navy Blue dengan Ruang Lega dari Konten di Atasnya --}}
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="overflow-hidden rounded-[28px] border border-[#0B1F42]/20 bg-gradient-to-br from-[#081733] via-[#0E2759] to-[#1D4ED8] text-white shadow-[0_24px_55px_-28px_rgba(11,31,66,0.55)]">
            <div class="flex h-[4px] w-full" aria-hidden="true">
                <span class="w-[58%] bg-[#38BDF8]"></span>
                <span class="w-[26%] bg-[#1D4ED8]"></span>
                <span class="w-[16%] bg-[#D97706]"></span>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-6 px-7 py-10 sm:px-10">
                <div>
                    <h2 class="font-display text-2xl font-bold tracking-tight text-white">
                        Siap uji kemampuanmu di 3 level gratis?
                    </h2>
                    <p class="mt-1.5 max-w-xl text-sm text-sky-100/90">
                        Pilih karier, cocokkan formasi SSCASN, pantau sebaran pemilih per provinsi, dan tuntaskan kelemahanmu.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ route('daftar') }}"
                        class="inline-flex items-center gap-2 rounded-xl bg-[#D97706] px-6 py-3 text-sm font-semibold text-white shadow-md transition hover:bg-[#B45309]">
                        <span>Daftar Gratis</span>
                        <i data-lucide="arrow-right" class="h-4 w-4"></i>
                    </a>
                    <a href="{{ route('login') }}"
                        class="rounded-xl border border-white/25 bg-white/10 px-6 py-3 text-sm font-semibold text-white transition hover:bg-white/20">
                        Masuk
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Direktori Utama --}}
    <div class="mt-12 border-t border-[#D8E1EE] bg-[#EAEFF8] dark:border-white/10 dark:bg-[#050A16]">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:grid-cols-2 sm:px-6 lg:grid-cols-4 lg:px-8">
            <div>
                <x-logo-jebolin suffix=".com" warnaAksen="#38BDF8" warnaAksenTerang="#1D4ED8" ukuran="lg" :modeGelap="false" />
                <p class="mt-4 text-sm leading-relaxed text-slate-600 dark:text-slate-400">
                    Platform simulasi seleksi karier terukur dengan peringkat per formasi dan pembahasan menyeluruh.
                </p>
                <div class="mt-4 flex flex-wrap gap-2 text-xs font-medium text-[#0B1F42] dark:text-slate-300">
                    <a href="{{ config('jebolin.sosial.instagram') }}" target="_blank" rel="noopener" class="rounded-lg border border-[#C9D8EE] bg-[#FCFBF8] px-2.5 py-1 transition hover:border-[#1D4ED8] dark:border-white/10 dark:bg-white/5 dark:hover:bg-white/10">Instagram</a>
                    <a href="{{ config('jebolin.sosial.threads') }}" target="_blank" rel="noopener" class="rounded-lg border border-[#C9D8EE] bg-[#FCFBF8] px-2.5 py-1 transition hover:border-[#1D4ED8] dark:border-white/10 dark:bg-white/5 dark:hover:bg-white/10">Threads</a>
                    <a href="{{ config('jebolin.sosial.telegram') }}" target="_blank" rel="noopener" class="rounded-lg border border-[#C9D8EE] bg-[#FCFBF8] px-2.5 py-1 transition hover:border-[#1D4ED8] dark:border-white/10 dark:bg-white/5 dark:hover:bg-white/10">Telegram</a>
                </div>
            </div>

            <div>
                <h3 class="font-display text-sm font-bold text-[#0B1F42] dark:text-white">Jalur Seleksi</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('beranda.jalur', ['slug' => 'cpns']) }}" class="text-slate-600 hover:text-[#1D4ED8] dark:text-slate-400 dark:hover:text-sky-300"><x-brand-text suffix="ASN" /> (CPNS / SKD)</a></li>
                    <li><a href="{{ route('beranda.jalur', ['slug' => 'bumn']) }}" class="text-slate-600 hover:text-sky-700 dark:text-slate-400 dark:hover:text-sky-300"><x-brand-text suffix="BUMN" /> (TKD &amp; AKHLAK)</a></li>
                    <li><a href="{{ route('beranda.jalur', ['slug' => 'pppk']) }}" class="text-slate-600 hover:text-amber-700 dark:text-slate-400 dark:hover:text-amber-300"><x-brand-text suffix="PPPK" /></a></li>
                    <li><a href="{{ route('beranda.jalur', ['slug' => 'kedinasan']) }}" class="text-slate-600 hover:text-rose-700 dark:text-slate-400 dark:hover:text-rose-300"><x-brand-text suffix="Kedinasan" /></a></li>
                    <li><a href="{{ route('beranda.jalur', ['slug' => 'utbk']) }}" class="text-slate-600 hover:text-purple-700 dark:text-slate-400 dark:hover:text-purple-300"><x-brand-text suffix="PTN" /> (SNBT)</a></li>
                </ul>
            </div>

            <div>
                <h3 class="font-display text-sm font-bold text-[#0B1F42] dark:text-white">Jelajahi</h3>
                <ul class="mt-4 space-y-2.5 text-sm">
                    <li><a href="{{ route('beranda') }}" class="text-slate-600 hover:text-[#1D4ED8] dark:text-slate-400 dark:hover:text-white">Beranda</a></li>
                    <li><a href="{{ route('publik.cek-formasi') }}" class="font-semibold text-[#1D4ED8] hover:underline dark:text-sky-300">Cek Formasi &amp; Rasio</a></li>
                    <li><a href="{{ route('kalkulator.skd-skb') }}" class="text-slate-600 hover:text-[#1D4ED8] dark:text-slate-400 dark:hover:text-white">Kalkulator SKD–SKB 40:60</a></li>
                    <li><a href="{{ route('materi') }}" class="text-slate-600 hover:text-[#1D4ED8] dark:text-slate-400 dark:hover:text-white">Materi &amp; Kisi-Kisi</a></li>
                    <li><a href="{{ route('alumni') }}" class="text-slate-600 hover:text-[#1D4ED8] dark:text-slate-400 dark:hover:text-white">Kisah Alumni</a></li>
                    <li><a href="{{ route('aksi-nyata') }}" class="text-slate-600 hover:text-[#1D4ED8] dark:text-slate-400 dark:hover:text-white">Aksi Nyata</a></li>
                    <li><a href="{{ route('produk') }}" class="text-slate-600 hover:text-[#1D4ED8] dark:text-slate-400 dark:hover:text-white">Daftar Paket</a></li>
                    <li><a href="{{ route('login') }}" class="text-slate-600 hover:text-[#1D4ED8] dark:text-slate-400 dark:hover:text-white">Masuk Akun</a></li>
                </ul>
            </div>

            <div>
                <h3 class="font-display text-sm font-bold text-[#0B1F42] dark:text-white">Bantuan &amp; Integritas</h3>
                <ul class="mt-4 space-y-2.5 text-sm text-slate-600 dark:text-slate-400">
                    <li>Ujian CAT Layar Penuh Terkunci</li>
                    <li>QRIS Dinamis · Garansi Refund 100%</li>
                    <li><a href="{{ route('legal.privasi') }}" class="hover:text-[#1D4ED8] dark:hover:text-white">Kebijakan Privasi</a></li>
                    <li><a href="{{ route('legal.syarat') }}" class="hover:text-[#1D4ED8] dark:hover:text-white">Syarat &amp; Ketentuan</a></li>
                    <li>{{ config('jebolin.legalitas.email_resmi') }}</li>
                    <li class="text-xs text-slate-500">Operasional {{ config('jebolin.kontak.jam_layanan') }}</li>
                </ul>
            </div>
        </div>

        <div class="border-t border-[#D8E1EE] dark:border-white/10">
            <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-3 px-4 py-5 text-xs text-slate-600 dark:text-slate-400 sm:px-6 lg:px-8">
                <span>&copy; {{ now()->year }} {{ config('jebolin.legalitas.nama_entitas') }} · jebolin.com</span>
                <span>Tanpa langganan otomatis · Bayar per paket saat butuh</span>
            </div>
        </div>
    </div>
</footer>
