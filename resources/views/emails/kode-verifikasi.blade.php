<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Kode Verifikasi — jebolin.com</title></head>
<body style="margin:0; padding:24px; background:#F4F2EC; font-family:Arial, sans-serif; color:#0B1F42;">
    <div style="max-width:520px; margin:0 auto; background:#FCFBF8; border:1px solid #E6E1D6; border-radius:16px; overflow:hidden;">
        <div style="background:#0B1F42; color:#FFFFFF; padding:20px 24px;">
            <strong style="font-size:18px;">jebolin.com</strong>
        </div>
        <div style="padding:24px;">
            <p style="margin:0 0 12px; font-size:14px;">Halo <strong>{{ $user->name }}</strong>,</p>
            <p style="margin:0 0 16px; font-size:14px; color:#334155;">
                {{ $tujuan === 'login_2fa' ? 'Gunakan kode keamanan 2FA berikut untuk menyelesaikan proses masuk ke akun Anda:' : 'Gunakan kode OTP berikut untuk memverifikasi alamat email akun Anda:' }}
            </p>
            <div style="background:#EEF3FA; border:1px solid #CBD5E1; border-radius:12px; padding:16px; text-align:center; font-size:28px; font-weight:700; letter-spacing:6px; color:#1D4ED8;">
                {{ $kodeOtp }}
            </div>
            <p style="margin:16px 0 0; font-size:12px; color:#64748B;">
                Kode berlaku selama 10 menit. Jangan bagikan kode ini kepada siapa pun.
            </p>
        </div>
    </div>
</body>
</html>
