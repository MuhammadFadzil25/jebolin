<?php

namespace App\Models;

use App\Enums\RoleSlug;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Crypt;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'tempat_tinggal',
        'provinsi_domisili',
        'tanggal_lahir',
        'no_hp',
        'email',
        'email_verified_at',
        'email_otp_hash',
        'email_otp_expires_at',
        'two_factor_enabled',
        'two_factor_method',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'notif_peringkat_turun',
        'notif_hasil_tryout',
        'notif_update_formasi',
        'notif_kuis_harian_email',
        'notif_kuis_harian_wa',
        'google_id',
        'avatar_url',
        'password',
        'role_slug',
        'kode_referral',
        'direferensikan_oleh_id',
        'jalur_fokus_id',
        'formasi_pilihan_id',
        'jenjang_pendidikan',
        'universitas',
        'jurusan',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'email_otp_hash',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'email_otp_expires_at' => 'datetime',
            'tanggal_lahir' => 'date',
            'two_factor_enabled' => 'boolean',
            'two_factor_recovery_codes' => 'encrypted:array',
            'notif_peringkat_turun' => 'boolean',
            'notif_hasil_tryout' => 'boolean',
            'notif_update_formasi' => 'boolean',
            'notif_kuis_harian_email' => 'boolean',
            'notif_kuis_harian_wa' => 'boolean',
            'password' => 'hashed',
            'role_slug' => RoleSlug::class,
            'is_active' => 'boolean',
        ];
    }

    protected function twoFactorSecret(): Attribute
    {
        return Attribute::make(
            get: function (?string $value): ?string {
                if ($value === null || $value === '') {
                    return null;
                }
                try {
                    return Crypt::decryptString($value);
                } catch (DecryptException) {
                    return $value;
                }
            },
            set: fn (?string $value): ?string => ($value === null || $value === '')
                ? null
                : Crypt::encryptString($value),
        );
    }

    public function dompetKredit(): HasOne
    {
        return $this->hasOne(DompetKredit::class);
    }

    public function sesiUjian(): HasMany
    {
        return $this->hasMany(SesiUjian::class);
    }

    public function transaksiPembayaran(): HasMany
    {
        return $this->hasMany(TransaksiPembayaran::class);
    }

    public function bukuKesalahan(): HasMany
    {
        return $this->hasMany(BukuKesalahan::class);
    }

    public function aksesPaket(): HasMany
    {
        return $this->hasMany(AksesPaketUser::class);
    }

    public function laporanSoal(): HasMany
    {
        return $this->hasMany(LaporanSoal::class);
    }

    public function jalurFokus(): BelongsTo
    {
        return $this->belongsTo(JalurUjian::class, 'jalur_fokus_id');
    }

    public function formasiPilihan(): BelongsTo
    {
        return $this->belongsTo(FormasiSeleksi::class, 'formasi_pilihan_id');
    }

    public function pereferensi(): BelongsTo
    {
        return $this->belongsTo(self::class, 'direferensikan_oleh_id');
    }

    public function penggunaDireferensikan(): HasMany
    {
        return $this->hasMany(self::class, 'direferensikan_oleh_id');
    }

    public function saldoKreditSaatIni(): int
    {
        return (int) ($this->dompetKredit?->saldo_kredit ?? 0);
    }

    public function saldoRupiahSaatIni(): int
    {
        return (int) ($this->dompetKredit?->saldo_rupiah ?? 0);
    }

    public function isRole(RoleSlug ...$roles): bool
    {
        return in_array($this->role_slug, $roles, true);
    }

    public function isAdminIt(): bool
    {
        return $this->role_slug === RoleSlug::AdminIt;
    }

    public function isPengelola(): bool
    {
        return $this->isRole(RoleSlug::AdminIt, RoleSlug::Admin, RoleSlug::TimKonten);
    }

    public function dashboardRouteName(): string
    {
        return match ($this->role_slug) {
            RoleSlug::AdminIt, RoleSlug::Admin, RoleSlug::TimKonten => 'admin.dashboard',
            default => 'dashboard',
        };
    }

    public function labelRole(): string
    {
        return match ($this->role_slug) {
            RoleSlug::AdminIt => 'Admin IT',
            RoleSlug::Admin => 'Admin',
            RoleSlug::TimKonten => 'Tim Konten',
            default => 'Peserta',
        };
    }

    public function sudahLengkapiPendidikan(): bool
    {
        return filled($this->jenjang_pendidikan) && filled($this->jurusan);
    }

    public function sudahVerifikasiEmail(): bool
    {
        return $this->email_verified_at !== null;
    }

    /**
     * Syarat wajib sebelum peserta dapat memulai paket tryout gratis:
     * data pribadi lengkap + verifikasi email aktif.
     */
    public function sudahLengkapiProfilUjianGratis(): bool
    {
        return filled($this->name)
            && filled($this->no_hp)
            && filled($this->provinsi_domisili)
            && filled($this->jenjang_pendidikan)
            && filled($this->jurusan)
            && $this->sudahVerifikasiEmail();
    }

    /**
     * @return list<string>
     */
    public function daftarSyaratProfilBelumLengkap(): array
    {
        $kurang = [];

        if (! filled($this->name)) {
            $kurang[] = 'Nama lengkap';
        }
        if (! filled($this->no_hp)) {
            $kurang[] = 'No. HP / WhatsApp';
        }
        if (! filled($this->provinsi_domisili)) {
            $kurang[] = 'Provinsi domisili';
        }
        if (! filled($this->jenjang_pendidikan)) {
            $kurang[] = 'Jenjang pendidikan';
        }
        if (! filled($this->jurusan)) {
            $kurang[] = 'Jurusan / program studi';
        }
        if (! $this->sudahVerifikasiEmail()) {
            $kurang[] = 'Verifikasi email';
        }

        return $kurang;
    }

    public function persentaseKelengkapanProfil(): int
    {
        $kurang = count($this->daftarSyaratProfilBelumLengkap());

        return (int) round(((6 - $kurang) / 6) * 100);
    }

    public function jumlahReferralValid(): int
    {
        return $this->penggunaDireferensikan()
            ->where('is_active', true)
            ->count();
    }
}
