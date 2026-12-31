@extends('layouts.dashboard')

@section('judul', 'Profil & Keamanan — jebolin.com')
@section('judul_halaman', 'Profil')

@section('konten')
@php
    $persenProfil = $syaratProfil['persen'] ?? $user->persentaseKelengkapanProfil();
    $lengkapGratis = $syaratProfil['lengkap'] ?? $user->sudahLengkapiProfilUjianGratis();
    $jumlahReferral = $syaratProfil['jumlah_referral'] ?? 0;
    $linkReferral = url('/daftar?ref='.$user->kode_referral);
    $checklistProfil = [
        ['label' => 'Nama Lengkap', 'ok' => filled($user->name)],
        ['label' => 'No. HP / WhatsApp', 'ok' => filled($user->no_hp)],
        ['label' => 'Provinsi Domisili', 'ok' => filled($user->provinsi_domisili)],
        ['label' => 'Jenjang Pendidikan', 'ok' => filled($user->jenjang_pendidikan)],
        ['label' => 'Jurusan Ijazah', 'ok' => filled($user->jurusan)],
        ['label' => 'Verifikasi Email', 'ok' => $user->sudahVerifikasiEmail()],
    ];
    $inisial = collect(explode(' ', trim($user->name ?? 'JB')))->filter()->take(2)->map(fn ($p) => strtoupper(mb_substr($p, 0, 1)))->implode('');
@endphp

<div x-data="{
    tab: '{{ $user->sudahVerifikasiEmail() ? 'data' : 'email' }}',
    siapkan2faLoading: false,
    totpSecret: '',
    totpUri: '',
    totpQrDataUrl: '',
    metode2fa: '{{ $user->two_factor_method ?: 'totp' }}',
    salinReferral() {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(@js($linkReferral)).then(() => {
                if (window.JebolinModal) window.JebolinModal.toastSukses('Link referral berhasil disalin!');
            });
        }
    },
    async mulaiSetupTotp() {
        this.siapkan2faLoading = true;
        try {
            const resp = await fetch('{{ route('akun.2fa.siapkan') }}', {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': '{{ csrf_token() }}' }
            });
            const json = await resp.json();
            if (json.success && json.data) {
                this.totpSecret = json.data.secret;
                this.totpUri = json.data.otpauth_uri;
                if (window.JebolinQr) {
                    this.totpQrDataUrl = await window.JebolinQr.renderDataUrl(this.totpUri, { width: 200, dark: '#0B1F42', light: '#FCFBF8' });
                }
            }
        } finally {
            this.siapkan2faLoading = false;
        }
    }
}" class="space-y-6">

    {{-- Banner Progress Kelengkapan Profil (Hero Seragam Dashboard) --}}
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
                <div class="flex min-w-0 items-center gap-4">
                    <div class="flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-white/15 font-display text-xl font-bold text-amber-300 ring-1 ring-white/25">
                        {{ $inisial }}
                    </div>
                    <div class="min-w-0">
                        <h2 class="truncate font-display text-2xl font-bold leading-tight tracking-tight text-white sm:text-[2rem]">{{ $user->name }}</h2>
                        <p class="mt-0.5 truncate text-xs text-sky-100/90 sm:text-sm">{{ $user->email }} · {{ $user->labelRole() }}</p>
                        <p class="mt-1.5 text-xs font-semibold {{ $lengkapGratis ? 'text-emerald-300' : 'text-amber-300' }}">
                            {{ $lengkapGratis ? 'Profil lengkap! Seluruh 3 paket tryout gratis sudah terbuka.' : 'Lengkapi 6 item di bawah untuk membuka akses 3 paket tryout gratis.' }}
                        </p>
                    </div>
                </div>

                <div class="w-full shrink-0 rounded-2xl border border-white/15 bg-white/[0.08] px-4 py-3.5 lg:w-72">
                    <div class="flex items-center justify-between text-xs font-semibold">
                        <span class="text-sky-100">Kelengkapan Profil</span>
                        <span class="font-display text-lg font-bold tabular text-amber-300">{{ $persenProfil }}%</span>
                    </div>
                    <div class="mt-2 h-2.5 w-full overflow-hidden rounded-full bg-white/15">
                        <div class="h-full rounded-full transition-all duration-500 {{ $lengkapGratis ? 'bg-emerald-400' : 'bg-[#D97706]' }}" style="width: {{ $persenProfil }}%"></div>
                    </div>
                </div>
            </div>

            <div class="relative mt-6 grid grid-cols-2 gap-3 border-t border-white/15 pt-5 sm:grid-cols-3 lg:grid-cols-6">
                @foreach ($checklistProfil as $cek)
                    <div class="flex items-center gap-2 rounded-xl px-3 py-2 text-[11px] font-semibold {{ $cek['ok'] ? 'bg-emerald-500/20 text-emerald-100 ring-1 ring-emerald-300/35' : 'bg-white/[0.08] text-amber-100 ring-1 ring-white/15' }}">
                        <i data-lucide="{{ $cek['ok'] ? 'check-circle-2' : 'alert-triangle' }}" class="h-3.5 w-3.5 shrink-0"></i>
                        <span class="truncate">{{ $cek['label'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- Navigasi 3 Tab Bersih --}}
    <div class="grid gap-3 md:grid-cols-3">
        <button type="button" @click="tab = 'data'"
            class="flex items-center gap-3 rounded-2xl border px-5 py-3.5 text-left transition"
            :class="tab === 'data' ? 'border-[#0B1F42] bg-[#0B1F42] text-white shadow-sm' : 'border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#1D4ED8]/50'">
            <i data-lucide="user-check" class="h-5 w-5 shrink-0" :class="tab === 'data' ? 'text-amber-300' : 'text-[#1D4ED8]'"></i>
            <div>
                <div class="font-display text-sm font-bold">Data Diri &amp; Pendidikan</div>
                <div class="text-[11px]" :class="tab === 'data' ? 'text-sky-100' : 'text-slate-500'">No. WA, domisili &amp; jurusan</div>
            </div>
        </button>

        <button type="button" @click="tab = 'email'"
            class="flex items-center gap-3 rounded-2xl border px-5 py-3.5 text-left transition"
            :class="tab === 'email' ? 'border-[#1D4ED8] bg-[#1D4ED8] text-white shadow-sm' : 'border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#1D4ED8]/50'">
            <i data-lucide="mail-check" class="h-5 w-5 shrink-0" :class="tab === 'email' ? 'text-amber-300' : 'text-[#1D4ED8]'"></i>
            <div>
                <div class="font-display text-sm font-bold">Email, Kuis Harian &amp; Referral</div>
                <div class="text-[11px]" :class="tab === 'email' ? 'text-sky-100' : 'text-slate-500'">Verifikasi OTP &amp; notifikasi</div>
            </div>
        </button>

        <button type="button" @click="tab = 'keamanan'"
            class="flex items-center gap-3 rounded-2xl border px-5 py-3.5 text-left transition"
            :class="tab === 'keamanan' ? 'border-[#C27803] bg-[#C27803] text-white shadow-sm' : 'border-[#E6E1D6] bg-[#FCFBF8] text-[#0B1F42] hover:border-[#C27803]/50'">
            <i data-lucide="shield-check" class="h-5 w-5 shrink-0" :class="tab === 'keamanan' ? 'text-white' : 'text-[#C27803]'"></i>
            <div>
                <div class="font-display text-sm font-bold">Keamanan &amp; 2FA</div>
                <div class="text-[11px]" :class="tab === 'keamanan' ? 'text-amber-100' : 'text-slate-500'">Kata sandi &amp; Authenticator</div>
            </div>
        </button>
    </div>

    {{-- TAB 1: DATA DIRI & PENDIDIKAN --}}
    <section x-show="tab === 'data'" class="overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs">
        <div class="border-b border-[#E6E1D6] bg-[#F4F2EC] px-6 py-4">
            <h3 class="font-display text-base font-bold text-[#0B1F42]">Lengkapi Data Pribadi &amp; Akademik</h3>
            <p class="mt-0.5 text-xs text-slate-600">Digunakan untuk menyaring formasi SSCASN yang cocok, peta sebaran daerah, dan pengiriman informasi penting.</p>
        </div>
        <form method="POST" action="{{ route('akun.profil.update') }}" class="space-y-6 p-6">
            @csrf
            @method('PUT')

            <div class="grid gap-4 sm:grid-cols-2">
                <div class="sm:col-span-2">
                    <label for="name" class="block text-xs font-semibold text-[#0B1F42]">Nama Lengkap <span class="text-rose-600">*</span></label>
                    <input id="name" name="name" type="text" value="{{ old('name', $user->name) }}" required
                        class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC]/50 px-4 py-3 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                    @error('name') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="no_hp" class="block text-xs font-semibold text-[#0B1F42]">No. HP / WhatsApp <span class="text-rose-600">*</span></label>
                    <input id="no_hp" name="no_hp" type="tel" value="{{ old('no_hp', $user->no_hp) }}" placeholder="0812xxxxxxxx"
                        class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC]/50 px-4 py-3 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                    <p class="mt-1 text-[11px] text-slate-500">Dipakai untuk informasi kuis harian &amp; bantuan CS (bila Anda aktifkan).</p>
                </div>

                <div>
                    <label for="tanggal_lahir" class="block text-xs font-semibold text-[#0B1F42]">Tanggal Lahir</label>
                    <input id="tanggal_lahir" name="tanggal_lahir" type="date" value="{{ old('tanggal_lahir', $user->tanggal_lahir?->format('Y-m-d')) }}"
                        class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC]/50 px-4 py-3 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                    @error('tanggal_lahir') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tempat_tinggal" class="block text-xs font-semibold text-[#0B1F42]">Kota / Kabupaten</label>
                    <input id="tempat_tinggal" name="tempat_tinggal" type="text" value="{{ old('tempat_tinggal', $user->tempat_tinggal) }}" placeholder="Contoh: Banda Aceh"
                        class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC]/50 px-4 py-3 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                </div>

                <div>
                    <label for="provinsi_domisili" class="block text-xs font-semibold text-[#0B1F42]">Provinsi Domisili <span class="text-rose-600">*</span></label>
                    <select id="provinsi_domisili" name="provinsi_domisili"
                        class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC]/50 px-4 py-3 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                        <option value="">-- Pilih Provinsi --</option>
                        @foreach ($daftarProvinsi as $prov)
                            <option value="{{ $prov }}" @selected(old('provinsi_domisili', $user->provinsi_domisili) === $prov)>{{ $prov }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="border-t border-[#E6E1D6] pt-5">
                <h4 class="font-display text-sm font-bold text-[#8B5E15]">Riwayat Pendidikan (Wajib untuk Filter Formasi)</h4>
                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                    <div>
                        <label for="jenjang_pendidikan" class="block text-xs font-semibold text-[#0B1F42]">Jenjang Pendidikan <span class="text-rose-600">*</span></label>
                        <select id="jenjang_pendidikan" name="jenjang_pendidikan"
                            class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC]/50 px-4 py-3 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                            <option value="">-- Pilih Jenjang --</option>
                            @foreach (['SLTA / SMA / SMK / MA', 'Diploma III (D-III)', 'Diploma IV (D-IV)', 'Sarjana (S-1)', 'Profesi', 'Magister (S-2)', 'Doktor (S-3)'] as $jenjang)
                                <option value="{{ $jenjang }}" @selected(old('jenjang_pendidikan', $user->jenjang_pendidikan) === $jenjang)>{{ $jenjang }}</option>
                            @endforeach
                        </select>
                        @error('jenjang_pendidikan') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="universitas" class="block text-xs font-semibold text-[#0B1F42]">Universitas / Asal Sekolah</label>
                        <input id="universitas" name="universitas" type="text" list="daftar-universitas" value="{{ old('universitas', $user->universitas) }}"
                            placeholder="Contoh: Universitas Syiah Kuala (USK)"
                            class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC]/50 px-4 py-3 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                        <datalist id="daftar-universitas">
                            @foreach ($daftarUniversitas as $univ)
                                <option value="{{ $univ }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div class="sm:col-span-2">
                        <label for="jurusan" class="block text-xs font-semibold text-[#0B1F42]">Program Studi / Jurusan Sesuai Ijazah <span class="text-rose-600">*</span></label>
                        <input id="jurusan" name="jurusan" type="text" list="daftar-jurusan-sscasn" value="{{ old('jurusan', $user->jurusan) }}"
                            placeholder="Contoh: S-1 Teknik Informatika, S-1 Akuntansi, S-1 Ekonomi"
                            class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC]/50 px-4 py-3 text-sm text-[#0B1F42] focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                        <datalist id="daftar-jurusan-sscasn">
                            @foreach ($daftarJurusan as $jur)
                                <option value="{{ $jur }}"></option>
                            @endforeach
                        </datalist>
                    </div>
                </div>
            </div>

            <button type="submit" class="w-full rounded-xl bg-[#0B1F42] py-3.5 text-sm font-semibold text-white shadow-sm transition hover:bg-[#1D4ED8] sm:w-auto sm:px-8">
                Simpan Data Pribadi &amp; Akademik
            </button>
        </form>
    </section>

    {{-- TAB 2: VERIFIKASI EMAIL, KUIS HARIAN & REFERRAL --}}
    <section x-show="tab === 'email'" x-cloak class="grid gap-6 lg:grid-cols-12">
        <div class="space-y-6 lg:col-span-6">
            <div class="overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs">
                <div class="flex items-center justify-between border-b border-[#E6E1D6] bg-[#F4F2EC] px-6 py-4">
                    <h3 class="font-display text-base font-bold text-[#0B1F42]">Verifikasi Email (OTP 6 Digit)</h3>
                    @if ($user->sudahVerifikasiEmail())
                        <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200">Terverifikasi</span>
                    @else
                        <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-[11px] font-semibold text-[#8B5E15] ring-1 ring-amber-300">Wajib Aktif</span>
                    @endif
                </div>
                <div class="space-y-4 p-6 text-xs">
                    <div class="rounded-xl border border-[#E6E1D6] bg-[#F4F2EC]/70 px-4 py-3 text-sm font-semibold text-[#0B1F42]">
                        {{ $user->email }}
                    </div>
                    @if (! $user->sudahVerifikasiEmail())
                        <form method="POST" action="{{ route('akun.email.kirim') }}">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-[#C27803] py-3 text-xs font-semibold text-white transition hover:bg-[#9A5B02]">
                                Kirim Kode OTP 6 Digit ke Email Saya
                            </button>
                        </form>
                        <form method="POST" action="{{ route('akun.email.verifikasi') }}" class="flex gap-2">
                            @csrf
                            <input name="kode" type="text" inputmode="numeric" maxlength="6" placeholder="Masukkan 6 digit" required
                                class="flex-1 rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3.5 py-2.5 font-mono-tech text-sm font-bold tracking-widest text-[#0B1F42] focus:border-[#1D4ED8] focus:outline-none">
                            <button type="submit" class="rounded-xl bg-[#0B1F42] px-5 py-2.5 text-xs font-semibold text-white hover:bg-[#1D4ED8]">
                                Verifikasi
                            </button>
                        </form>
                    @else
                        <p class="leading-relaxed text-slate-600">
                            Email terverifikasi pada <strong>{{ $user->email_verified_at->translatedFormat('d M Y, H:i') }} WIB</strong>. Pengiriman hasil tryout, notifikasi peringkat, dan kuis harian sudah siap.
                        </p>
                    @endif
                </div>
            </div>

            {{-- Kartu Referral --}}
            <div class="overflow-hidden rounded-[24px] border border-[#C9D8EE] bg-[#EEF3FB] p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h3 class="font-display text-base font-bold text-[#0B1F42]">Ajak Teman Seperjuangan</h3>
                        <p class="mt-1 text-xs text-slate-600">Bagikan link referral pribadi Anda untuk membentuk komunitas belajar &amp; bandingkan peringkat bareng.</p>
                    </div>
                    <span class="shrink-0 rounded-xl bg-[#0B1F42] px-3 py-1.5 font-display text-sm font-bold tabular text-amber-300">
                        {{ $jumlahReferral }} teman
                    </span>
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    <input type="text" readonly value="{{ $linkReferral }}"
                        class="min-w-0 flex-1 rounded-xl border border-[#C9D8EE] bg-[#FCFBF8] px-3.5 py-2 font-mono-tech text-xs font-bold text-[#0B1F42]">
                    <button type="button" @click="salinReferral()" class="inline-flex items-center gap-1.5 rounded-xl bg-[#1D4ED8] px-4 py-2 text-xs font-semibold text-white hover:bg-[#0B1F42]">
                        <i data-lucide="copy" class="h-3.5 w-3.5"></i>
                        <span>Salin Link</span>
                    </button>
                </div>
            </div>
        </div>

        {{-- Preferensi Notifikasi Email & Kuis Harian WA --}}
        <div class="lg:col-span-6">
            <div class="overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs">
                <div class="border-b border-[#E6E1D6] bg-[#F4F2EC] px-6 py-4">
                    <h3 class="font-display text-base font-bold text-[#0B1F42]">Notifikasi Email, Kuis Harian &amp; WhatsApp</h3>
                </div>
                <form method="POST" action="{{ route('akun.notifikasi.update') }}" class="space-y-3 p-6 text-sm">
                    @csrf
                    @method('PUT')
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#C9D8EE] bg-[#EEF3FB]/50 px-4 py-3.5">
                        <span>
                            <span class="block font-semibold text-[#0B1F42]">Kuis Harian via Email (07.30 WIB)</span>
                            <span class="text-xs text-slate-600">1–3 soal pemanasan TIU/TWK/TKP harian agar ritme belajar tidak putus.</span>
                        </span>
                        <input type="checkbox" name="notif_kuis_harian_email" value="1" @checked($user->notif_kuis_harian_email) class="h-4 w-4 rounded border-slate-300 text-[#1D4ED8]">
                    </label>
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-emerald-200 bg-emerald-50/50 px-4 py-3.5">
                        <span>
                            <span class="block font-semibold text-[#0B1F42]">Pengingat Kuis Harian via WhatsApp</span>
                            <span class="text-xs text-slate-600">Kirim pengingat kuis &amp; promo paket ke {{ $user->no_hp ?: 'No. WA di tab Data Diri' }}.</span>
                        </span>
                        <input type="checkbox" name="notif_kuis_harian_wa" value="1" @checked($user->notif_kuis_harian_wa) class="h-4 w-4 rounded border-slate-300 text-emerald-600">
                    </label>
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] px-4 py-3.5">
                        <span>
                            <span class="block font-semibold text-[#0B1F42]">Peringkat Formasi Turun</span>
                            <span class="text-xs text-slate-500">Email otomatis saat peserta lain menyalip skor Anda.</span>
                        </span>
                        <input type="checkbox" name="notif_peringkat_turun" value="1" @checked($user->notif_peringkat_turun) class="h-4 w-4 rounded border-slate-300 text-[#1D4ED8]">
                    </label>
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] px-4 py-3.5">
                        <span>
                            <span class="block font-semibold text-[#0B1F42]">Ringkasan Hasil Tryout</span>
                            <span class="text-xs text-slate-500">Rekap skor akhir &amp; tautan rapor setiap ujian selesai.</span>
                        </span>
                        <input type="checkbox" name="notif_hasil_tryout" value="1" @checked($user->notif_hasil_tryout) class="h-4 w-4 rounded border-slate-300 text-[#1D4ED8]">
                    </label>
                    <label class="flex cursor-pointer items-center justify-between gap-3 rounded-xl border border-[#E6E1D6] bg-[#FCFBF8] px-4 py-3.5">
                        <span>
                            <span class="block font-semibold text-[#0B1F42]">Pembaruan Formasi &amp; Jadwal SKD</span>
                            <span class="text-xs text-slate-500">Info jadwal resmi &amp; event Tryout Akbar.</span>
                        </span>
                        <input type="checkbox" name="notif_update_formasi" value="1" @checked($user->notif_update_formasi) class="h-4 w-4 rounded border-slate-300 text-[#1D4ED8]">
                    </label>
                    <button type="submit" class="w-full rounded-xl bg-[#0B1F42] py-3 text-xs font-semibold text-white transition hover:bg-[#1D4ED8]">
                        Simpan Preferensi Notifikasi
                    </button>
                </form>
            </div>
        </div>
    </section>

    {{-- TAB 3: KEAMANAN & 2FA --}}
    <section x-show="tab === 'keamanan'" x-cloak class="grid gap-6 lg:grid-cols-2">
        <div class="overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs">
            <div class="flex items-center justify-between border-b border-[#E6E1D6] bg-[#F4F2EC] px-6 py-4">
                <h3 class="font-display text-base font-bold text-[#0B1F42]">Autentikasi Dua Faktor (2FA Gratis)</h3>
                @if ($user->two_factor_enabled)
                    <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-[11px] font-semibold text-emerald-700 ring-1 ring-emerald-200">Aktif ({{ strtoupper($user->two_factor_method) }})</span>
                @else
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-semibold text-slate-600">Nonaktif</span>
                @endif
            </div>

            <div class="space-y-4 p-6 text-xs">
                @if (session('recovery_codes_baru'))
                    <div class="rounded-2xl border border-amber-300 bg-[#FEF9EC] p-4">
                        <div class="text-xs font-bold text-[#78350F]">Simpan 8 Kode Pemulihan (Ditampilkan 1×)</div>
                        <div class="mt-2.5 grid grid-cols-2 gap-1.5 font-mono-tech text-xs font-bold text-[#0B1F42]">
                            @foreach (session('recovery_codes_baru') as $rc)
                                <span class="rounded-lg border border-[#E6D5B3] bg-[#FCFBF8] px-2.5 py-1.5 text-center">{{ $rc }}</span>
                            @endforeach
                        </div>
                    </div>
                @endif

                @if ($user->two_factor_enabled)
                    <p class="text-slate-600">
                        Dilindungi <strong>{{ $user->two_factor_method === 'email' ? 'Kode OTP Email' : 'Aplikasi Authenticator (TOTP)' }}</strong>.
                        Sisa kode pemulihan: <strong>{{ count(is_array($user->two_factor_recovery_codes) ? $user->two_factor_recovery_codes : []) }}</strong>.
                    </p>
                    <form method="POST" action="{{ route('akun.2fa.nonaktifkan') }}" class="space-y-2.5">
                        @csrf
                        @method('DELETE')
                        <input type="password" name="current_password" required placeholder="Konfirmasi kata sandi saat ini"
                            class="w-full rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3.5 py-2.5 text-xs text-[#0B1F42] focus:border-rose-400 focus:outline-none">
                        @error('current_password') <p class="text-[11px] font-medium text-rose-600">{{ $message }}</p> @enderror
                        <button type="submit" class="w-full rounded-xl border border-rose-200 bg-rose-50 py-2.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">
                            Nonaktifkan 2FA
                        </button>
                    </form>
                @else
                    <div class="grid grid-cols-2 gap-1 rounded-xl bg-[#ECE8DE] p-1 font-semibold">
                        <button type="button" @click="metode2fa = 'totp'" class="rounded-lg py-2 transition"
                            :class="metode2fa === 'totp' ? 'bg-[#FCFBF8] text-[#0B1F42] shadow-xs' : 'text-slate-600'">
                            Authenticator
                        </button>
                        <button type="button" @click="metode2fa = 'email'" class="rounded-lg py-2 transition"
                            :class="metode2fa === 'email' ? 'bg-[#FCFBF8] text-[#0B1F42] shadow-xs' : 'text-slate-600'">
                            OTP Email
                        </button>
                    </div>
                    <div x-show="metode2fa === 'totp'" class="space-y-3">
                        <button type="button" @click="mulaiSetupTotp()" :disabled="siapkan2faLoading"
                            class="w-full rounded-xl bg-[#1D4ED8] py-2.5 text-xs font-semibold text-white hover:bg-[#0B1F42]">
                            <span x-text="totpSecret ? 'Buat Ulang QR Authenticator' : 'Tampilkan QR Code 2FA'"></span>
                        </button>
                        <div x-show="totpQrDataUrl" x-cloak class="flex flex-col items-center rounded-2xl border border-[#E6E1D6] bg-[#FCFBF8] p-4">
                            <img :src="totpQrDataUrl" alt="QR Code 2FA TOTP" class="h-44 w-44 rounded-lg border border-[#E6E1D6] p-1">
                            <div class="mt-2 font-mono-tech text-[11px] font-bold text-[#0B1F42]" x-text="totpSecret"></div>
                        </div>
                        <form x-show="totpSecret" x-cloak method="POST" action="{{ route('akun.2fa.aktifkan') }}" class="flex gap-2">
                            @csrf
                            <input type="hidden" name="metode" value="totp">
                            <input name="kode" type="text" inputmode="numeric" maxlength="6" placeholder="Kode 6 digit" required
                                class="flex-1 rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2 font-mono-tech text-sm font-bold tracking-widest">
                            <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Aktifkan</button>
                        </form>
                    </div>
                    <div x-show="metode2fa === 'email'" x-cloak class="space-y-3">
                        <form method="POST" action="{{ route('akun.email.kirim') }}">
                            @csrf
                            <button type="submit" class="w-full rounded-xl bg-[#C27803] py-2.5 text-xs font-semibold text-white hover:bg-[#9A5B02]">
                                Kirim Kode OTP ke {{ $user->email }}
                            </button>
                        </form>
                        <form method="POST" action="{{ route('akun.2fa.aktifkan') }}" class="flex gap-2">
                            @csrf
                            <input type="hidden" name="metode" value="email">
                            <input name="kode" type="text" inputmode="numeric" maxlength="6" placeholder="Kode 6 digit" required
                                class="flex-1 rounded-xl border border-[#D8D1C2] bg-[#FCFBF8] px-3 py-2 font-mono-tech text-sm font-bold tracking-widest">
                            <button type="submit" class="rounded-xl bg-emerald-700 px-4 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Aktifkan</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>

        <div class="overflow-hidden rounded-[24px] border border-[#E6E1D6] bg-[#FCFBF8] shadow-xs">
            <div class="border-b border-[#E6E1D6] bg-[#F4F2EC] px-6 py-4">
                <h3 class="font-display text-base font-bold text-[#0B1F42]">Ganti Kata Sandi</h3>
            </div>
            <form method="POST" action="{{ route('akun.sandi') }}" class="space-y-4 p-6">
                @csrf
                @method('PUT')
                <div>
                    <label for="current_password" class="block text-xs font-semibold text-[#0B1F42]">Kata sandi saat ini</label>
                    <input id="current_password" name="current_password" type="password" required
                        class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC]/50 px-4 py-2.5 text-sm focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                    @error('current_password') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="block text-xs font-semibold text-[#0B1F42]">Kata sandi baru</label>
                    <input id="password" name="password" type="password" required
                        class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC]/50 px-4 py-2.5 text-sm focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                    @error('password') <p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="block text-xs font-semibold text-[#0B1F42]">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" required
                        class="mt-1.5 w-full rounded-xl border border-[#D8D1C2] bg-[#F4F2EC]/50 px-4 py-2.5 text-sm focus:border-[#1D4ED8] focus:bg-[#FCFBF8] focus:outline-none">
                </div>
                <button type="submit" class="w-full rounded-xl bg-[#0B1F42] py-3 text-sm font-semibold text-white transition hover:bg-[#1D4ED8]">
                    Simpan Kata Sandi Baru
                </button>
            </form>
        </div>
    </section>
</div>
@endsection
