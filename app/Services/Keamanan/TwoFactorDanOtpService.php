<?php

namespace App\Services\Keamanan;

use App\Mail\KodeVerifikasiEmailMail;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

class TwoFactorDanOtpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public function buatSecretBase32(int $panjang = 16): string
    {
        $secret = '';
        $max = strlen(self::BASE32_ALPHABET) - 1;
        for ($i = 0; $i < $panjang; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, $max)];
        }

        return $secret;
    }

    public function buatOtpAuthUri(User $user, string $secret): string
    {
        $issuer = 'jebolin.com';
        $label = rawurlencode($issuer.':'.$user->email);

        return "otpauth://totp/{$label}?secret={$secret}&issuer=".rawurlencode($issuer).'&digits=6&period=30';
    }

    public function hitungTotpSekarang(string $secret, ?int $timestamp = null): string
    {
        $time = $timestamp ?? time();
        $counter = (int) floor($time / 30);

        return $this->hitungHotp($secret, $counter);
    }

    public function verifikasiTotp(string $secret, string $kode, int $window = 1, ?int $userId = null): bool
    {
        $kode = preg_replace('/\D/', '', $kode) ?? '';
        if (strlen($kode) !== 6 || $secret === '') {
            return false;
        }

        if ($userId !== null && Cache::has("jebolin:totp_used:{$userId}:{$kode}")) {
            return false;
        }

        $counterSekarang = (int) floor(time() / 30);
        for ($offset = -$window; $offset <= $window; $offset++) {
            if (hash_equals($this->hitungHotp($secret, $counterSekarang + $offset), $kode)) {
                if ($userId !== null) {
                    Cache::put("jebolin:totp_used:{$userId}:{$kode}", true, 90);
                }

                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    public function buatRecoveryCodes(int $jumlah = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $jumlah; $i++) {
            $codes[] = strtoupper(Str::random(4)).'-'.strtoupper(Str::random(4));
        }

        return $codes;
    }

    public function gunakanRecoveryCode(User $user, string $inputKode): bool
    {
        $kode = strtoupper(trim($inputKode));
        $daftar = is_array($user->two_factor_recovery_codes) ? $user->two_factor_recovery_codes : [];
        if ($daftar === [] || $kode === '') {
            return false;
        }

        $sisa = [];
        $cocok = false;
        foreach ($daftar as $item) {
            if (! $cocok && hash_equals(strtoupper((string) $item), $kode)) {
                $cocok = true;

                continue;
            }
            $sisa[] = $item;
        }

        if ($cocok) {
            $user->update(['two_factor_recovery_codes' => $sisa]);
        }

        return $cocok;
    }

    public function kirimOtpEmail(User $user, string $tujuan = 'verifikasi_email'): string
    {
        $kode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $user->update([
            'email_otp_hash' => Hash::make($kode),
            'email_otp_expires_at' => now()->addMinutes(10),
        ]);

        try {
            Mail::to($user->email)->send(new KodeVerifikasiEmailMail($user, $kode, $tujuan));
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email OTP.', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);
        }

        return $kode;
    }

    public function verifikasiOtpEmail(User $user, string $kode): bool
    {
        $kodeBersih = preg_replace('/\D/', '', $kode) ?? '';
        if (strlen($kodeBersih) !== 6 || ! $user->email_otp_hash || ! $user->email_otp_expires_at) {
            return false;
        }

        if ($user->email_otp_expires_at->isPast()) {
            return false;
        }

        if (! Hash::check($kodeBersih, $user->email_otp_hash)) {
            return false;
        }

        $user->update([
            'email_otp_hash' => null,
            'email_otp_expires_at' => null,
        ]);

        return true;
    }

    private function hitungHotp(string $secret, int $counter): string
    {
        $key = $this->base32Decode($secret);
        $binCounter = pack('N*', 0).pack('N*', $counter);
        $hash = hash_hmac('sha1', $binCounter, $key, true);

        $offset = ord($hash[19]) & 0x0F;
        $nilai = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );

        return str_pad((string) ($nilai % 1000000), 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $secret): string
    {
        $clean = strtoupper(preg_replace('/[^A-Z2-7]/', '', $secret) ?? '');
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        $len = strlen($clean);
        for ($i = 0; $i < $len; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $clean[$i]);
            if ($pos === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $pos;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
