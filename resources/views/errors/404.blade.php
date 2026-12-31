<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Halaman Tidak Ditemukan (404) — jebolin.com</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen items-center justify-center bg-[#F6F8FC] px-4 py-12 font-sans text-slate-900">
    <div class="w-full max-w-md overflow-hidden rounded-[24px] border border-slate-200 bg-white shadow-xl">
        <div class="flex h-1.5 w-full" aria-hidden="true">
            <span class="w-[50%] bg-emerald-500"></span>
            <span class="w-[30%] bg-sky-500"></span>
            <span class="w-[20%] bg-amber-400"></span>
        </div>
        <div class="p-8 text-center">
            <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-slate-100 text-slate-700 ring-1 ring-slate-200">
                <i data-lucide="compass" class="h-7 w-7"></i>
            </div>
            <h1 class="mt-5 font-display text-2xl font-bold text-slate-900">Halaman Tidak Ditemukan</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">
                Tautan yang Anda tuju tidak tersedia atau telah dipindahkan.
            </p>
            <div class="mt-6 flex flex-wrap justify-center gap-3">
                <a href="{{ auth()->check() ? route(auth()->user()->dashboardRouteName()) : route('beranda') }}"
                    class="inline-flex items-center gap-2 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800">
                    <i data-lucide="arrow-left" class="h-4 w-4"></i>
                    <span>{{ auth()->check() ? 'Kembali ke Dashboard' : 'Kembali ke Beranda' }}</span>
                </a>
            </div>
        </div>
    </div>
</body>
</html>
