<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B1F42">
    <link rel="icon" type="image/svg+xml" href="/favicon.svg?v=2">
    <link rel="icon" type="image/png" sizes="32x32" href="/favicon-32x32.png?v=2">
    <link rel="shortcut icon" href="/favicon.ico?v=2">
    <link rel="apple-touch-icon" sizes="180x180" href="/apple-touch-icon.png?v=2">
    <title>@yield('judul', 'jebolin.com — Platform Tryout CAT & Riset Formasi CPNS Berbasis Data 2024')</title>
    <meta name="description" content="@yield('deskripsi', 'Simulasi CAT SKD CPNS 110 soal layar penuh terkunci, cek 30.695 formasi SSCASN, ambang aman acuan riset BKN 2024, kalkulator SKD 40% + SKB 60%, dan Mini-LMS terukur.')">
    <meta name="robots" content="@yield('robots', 'index, follow')">
    <link rel="canonical" href="@yield('canonical', url()->current())">
    <meta property="og:site_name" content="jebolin.com">
    <meta property="og:type" content="@yield('og_type', 'website')">
    <meta property="og:title" content="@yield('judul', 'jebolin.com — Tryout CAT & Riset Formasi CPNS')">
    <meta property="og:description" content="@yield('deskripsi', 'Simulasi CAT SKD CPNS 110 soal, cek formasi & ambang aman acuan data BKN 2024.')">
    <meta property="og:url" content="@yield('canonical', url()->current())">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="@yield('judul', 'jebolin.com — Tryout CAT & Riset Formasi CPNS')">
    <meta name="twitter:description" content="@yield('deskripsi', 'Simulasi CAT SKD CPNS 110 soal, cek formasi & ambang aman acuan data BKN 2024.')">
    @stack('seo_schema')
    <script>
        (function () {
            const saved = localStorage.getItem('jebolin_tema');
            if (saved === 'light') {
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.classList.add('dark');
            }
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Figtree:wght@400;500;600&family=JetBrains+Mono:wght@600;700&family=Outfit:wght@600;700;800&family=Plus+Jakarta+Sans:wght@600;700&family=Space+Grotesk:wght@600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 font-sans text-slate-900 antialiased transition-colors duration-200 dark:bg-[#060C1A] dark:text-slate-100">
    @yield('konten')

    @if (session('sukses'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.JebolinModal) {
                    window.JebolinModal.toastSukses(@js(session('sukses')));
                }
            });
        </script>
    @endif

    @if (session('galat'))
        <script>
            document.addEventListener('DOMContentLoaded', () => {
                if (window.JebolinModal) {
                    window.JebolinModal.toastGalat(@js(session('galat')));
                }
            });
        </script>
    @endif
</body>
</html>
