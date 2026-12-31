@extends('layouts.utama')

@section('judul', $judul.' — jebolin.com')

@section('konten')
@include('partials.navbar-utama')

<main class="mx-auto max-w-4xl px-4 py-14 sm:px-6 lg:px-8">
    <div class="rounded-3xl border border-slate-200 bg-[#FCFBF8] p-7 text-slate-800 shadow-xs dark:border-white/10 dark:bg-[#0D1A33] dark:text-slate-200 sm:p-10">
        <h1 class="font-display text-2xl font-bold tracking-tight text-[#0B1F42] dark:text-white sm:text-3xl">{{ $judul }}</h1>
        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $legalitas['nama_entitas'] }} · Pembaruan {{ now()->translatedFormat('F Y') }}</p>

        <div class="mt-7 space-y-5 text-sm leading-relaxed">
            @if ($tipe === 'privasi')
                <section>
                    <h2 class="font-display text-base font-bold text-[#0B1F42] dark:text-white">1. Data yang Kami Kumpulkan</h2>
                    <p class="mt-1">Kami mengumpulkan nama, email, jenjang pendidikan, jurusan, domisili, serta riwayat skor tryout semata-mata untuk menyajikan rekomendasi formasi SSCASN, peringkat, dan analitik belajar Anda.</p>
                </section>
                <section>
                    <h2 class="font-display text-base font-bold text-[#0B1F42] dark:text-white">2. Keamanan &amp; Perlindungan Data</h2>
                    <p class="mt-1">Kata sandi di-hash satu arah, rahasia 2FA dan kode pemulihan dienkripsi di database, serta seluruh nama peserta pada papan peringkat publik disensor otomatis. Kami tidak menjual atau menyewakan data pribadi kepada pihak ketiga.</p>
                </section>
                <section>
                    <h2 class="font-display text-base font-bold text-[#0B1F42] dark:text-white">3. Hak Pengguna &amp; Penghapusan Data</h2>
                    <p class="mt-1">Anda dapat memperbarui profil, mematikan notifikasi email, atau meminta penghapusan akun dengan menghubungi {{ $legalitas['email_resmi'] }}.</p>
                </section>
            @else
                <section>
                    <h2 class="font-display text-base font-bold text-[#0B1F42] dark:text-white">1. Ketentuan Umum</h2>
                    <p class="mt-1">jebolin.com menyediakan simulasi seleksi karier berbasis CAT layar penuh. Peserta wajib menjaga kejujuran ujian; sistem mencatat perpindahan tab dan hanya menampilkan sesi integritas bersih pada papan peringkat.</p>
                </section>
                <section>
                    <h2 class="font-display text-base font-bold text-[#0B1F42] dark:text-white">2. Pembayaran &amp; Garansi Refund 100%</h2>
                    <p class="mt-1">Tidak ada langganan otomatis. {{ config('jebolin.kontak.garansi') }}</p>
                </section>
                <section>
                    <h2 class="font-display text-base font-bold text-[#0B1F42] dark:text-white">3. Hak Cipta &amp; Sumber Data Formasi</h2>
                    <p class="mt-1">Data referensi formasi diselaraskan dengan publikasi resmi instansi/SSCASN. Seluruh keputusan akhir seleksi tetap merujuk pada pengumuman resmi panitia instansi terkait.</p>
                </section>
            @endif
        </div>
    </div>
</main>

@include('partials.footer-utama')
@endsection
