@extends('layouts.utama')

@section('judul', 'Kalkulator Integrasi SKD 40% + SKB 60% Resmi BKN — jebolin.com')
@section('deskripsi', 'Hitung peluang lolos akhir CPNS dengan rumus resmi integrasi SKD 40% dan SKB 60% serta cek selisih poin untuk menyalip pesaing Anda.')
@section('canonical', route('kalkulator.skd-skb'))

@push('seo_schema')
<script type="application/ld+json">
{
    "@@context": "https://schema.org",
    "@@type": "WebApplication",
    "name": "Kalkulator Integrasi SKD 40% + SKB 60% — jebolin.com",
    "url": "{{ route('kalkulator.skd-skb') }}",
    "applicationCategory": "EducationalApplication",
    "offers": { "@@type": "Offer", "price": "0", "priceCurrency": "IDR" }
}
</script>
@endpush

@section('konten')
@include('partials.navbar-utama')

<main class="bg-[#F4F2EC] pb-20 text-[#0B1F42] dark:bg-[#060C1A] dark:text-white" x-data="{
    skdKamu: 375, skbKamu: 420,
    skdLawan: 420, skbLawan: 335,
    skdLama2024: 388, ambangFormasi: 402,
    get akhirKamu() { return ((Math.min(550, Math.max(0, Number(this.skdKamu || 0))) / 550) * 40) + ((Math.min(500, Math.max(0, Number(this.skbKamu || 0))) / 500) * 60); },
    get akhirLawan() { return ((Math.min(550, Math.max(0, Number(this.skdLawan || 0))) / 550) * 40) + ((Math.min(500, Math.max(0, Number(this.skbLawan || 0))) / 500) * 60); },
    get skbButuhMenyalip() {
        const s = (Math.min(550, Math.max(0, Number(this.skdKamu || 0))) / 550) * 40;
        return Math.min(500, Math.max(0, Math.ceil(((this.akhirLawan - s) / 60) * 500)));
    }
}">
    <section class="border-b border-[#0B1F42]/15 bg-gradient-to-br from-[#081733] via-[#0E2759] to-[#133A85] py-16 text-white sm:py-20">
        <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
            <h1 class="font-display text-3xl font-bold tracking-tight text-white sm:text-4xl">
                Kalkulator Integrasi SKD (40%) + SKB (60%)
            </h1>
            <p class="mt-3 max-w-2xl text-sm text-sky-100/90 sm:text-base">
                Menggunakan rumus resmi BKN: (Skor SKD / 550 × 40) + (Skor SKB / 500 × 60). Uji bagaimana SKB mampu membalikkan keadaan selama kamu masuk 3× kuota.
            </p>
        </div>
    </section>

    <section class="mx-auto -mt-8 grid max-w-5xl gap-6 px-4 sm:px-6 lg:grid-cols-2 lg:px-8">
        <div class="rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] p-6 shadow-lg dark:border-white/15 dark:bg-[#0D1A33]">
            <h2 class="font-display text-lg font-bold text-[#0B1F42] dark:text-white">Simulasi Mode Balikkan Keadaan</h2>
            <div class="mt-4 grid grid-cols-2 gap-3 text-xs">
                <label class="block">
                    <span class="font-semibold text-[#0B1F42] dark:text-slate-200">SKD Kamu (maks 550)</span>
                    <input x-model.number="skdKamu" type="number" min="0" max="550" class="mt-1 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3 py-2.5 text-sm font-bold tabular text-[#0B1F42]">
                </label>
                <label class="block">
                    <span class="font-semibold text-[#0B1F42] dark:text-slate-200">SKB Kamu (maks 500)</span>
                    <input x-model.number="skbKamu" type="number" min="0" max="500" class="mt-1 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3 py-2.5 text-sm font-bold tabular text-[#0B1F42]">
                </label>
                <label class="block">
                    <span class="font-semibold text-slate-600 dark:text-slate-300">SKD Pesaing</span>
                    <input x-model.number="skdLawan" type="number" min="0" max="550" class="mt-1 w-full rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2.5 text-sm tabular text-[#0B1F42]">
                </label>
                <label class="block">
                    <span class="font-semibold text-slate-600 dark:text-slate-300">SKB Pesaing</span>
                    <input x-model.number="skbLawan" type="number" min="0" max="500" class="mt-1 w-full rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2.5 text-sm tabular text-[#0B1F42]">
                </label>
            </div>
            <div class="mt-5 rounded-2xl bg-[#0B1F42] p-5 text-white">
                <div class="grid grid-cols-2 gap-4">
                    <div>
                        <div class="text-xs text-sky-200">Nilai Akhir Kamu</div>
                        <div class="mt-1 font-display text-3xl font-bold tabular text-amber-300" x-text="akhirKamu.toFixed(2)"></div>
                    </div>
                    <div>
                        <div class="text-xs text-sky-200">Nilai Akhir Pesaing</div>
                        <div class="mt-1 font-display text-3xl font-bold tabular text-white" x-text="akhirLawan.toFixed(2)"></div>
                    </div>
                </div>
                <p class="mt-3 border-t border-white/15 pt-3 text-xs">
                    <span x-show="akhirKamu >= akhirLawan" class="font-semibold text-emerald-300">
                        Kamu unggul +<span x-text="(akhirKamu - akhirLawan).toFixed(2)"></span> poin akhir dan berada di atas pesaing!
                    </span>
                    <span x-show="akhirKamu < akhirLawan" class="font-semibold text-amber-200">
                        Butuh minimal skor SKB <strong class="text-white" x-text="skbButuhMenyalip"></strong> / 500 untuk menyalip pesaing.
                    </span>
                </p>
            </div>
        </div>

        <div class="rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] p-6 shadow-lg dark:border-white/15 dark:bg-[#0D1A33]">
            <h2 class="font-display text-lg font-bold text-[#0B1F42] dark:text-white">Cek Pakai Nilai SKD 2024 vs Tes Ulang</h2>
            <p class="mt-1 text-xs text-slate-600 dark:text-slate-300">Nilai SKD tahun sebelumnya hanya dapat digunakan bila jenjang pendidikan sama dan memenuhi ambang batas terbaru.</p>
            <div class="mt-4 space-y-3 text-xs">
                <label class="block">
                    <span class="font-semibold text-[#0B1F42] dark:text-slate-200">Skor SKD 2024 Kamu</span>
                    <input x-model.number="skdLama2024" type="number" min="0" max="550" class="mt-1 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3 py-2.5 text-sm font-bold tabular text-[#0B1F42]">
                </label>
                <label class="block">
                    <span class="font-semibold text-[#0B1F42] dark:text-slate-200">Ambang Aman Formasi Target</span>
                    <input x-model.number="ambangFormasi" type="number" min="311" max="550" class="mt-1 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC] px-3 py-2.5 text-sm font-bold tabular text-[#0B1F42]">
                </label>
            </div>
            <div class="mt-4 rounded-2xl border p-4 text-xs"
                :class="skdLama2024 >= ambangFormasi ? 'border-emerald-300 bg-emerald-50 text-emerald-900' : 'border-amber-300 bg-[#FEF9EC] text-[#78350F]'">
                <p class="font-display text-sm font-bold" x-text="skdLama2024 >= ambangFormasi ? 'Layak Dipertimbangkan untuk Dipakai' : 'Disarankan Tes Ulang SKD'"></p>
                <p class="mt-1" x-text="skdLama2024 >= ambangFormasi
                    ? 'Skor SKD 2024 Anda sudah melampaui ambang aman formasi (+' + (skdLama2024 - ambangFormasi) + ' poin).'
                    : 'Skor masih di bawah ambang aman formasi (' + (skdLama2024 - ambangFormasi) + ' poin). Latihan SKD rutin berpotensi mengangkat peluang jauh lebih tinggi.'"></p>
            </div>
            <a href="{{ route('daftar', ['fokus' => 'cpns']) }}" class="mt-5 block w-full rounded-xl bg-[#0B1F42] py-3 text-center text-sm font-semibold text-white transition hover:bg-[#1D4ED8] dark:bg-sky-400 dark:text-slate-950">
                Uji Skor Asli di 3 Tryout Gratis
            </a>
        </div>
    </section>
</main>

@include('partials.footer-utama')
@endsection
