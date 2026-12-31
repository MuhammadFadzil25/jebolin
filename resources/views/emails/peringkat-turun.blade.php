<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Pembaruan Peringkat — jebolin.com</title></head>
<body style="margin:0; padding:24px; background:#F4F2EC; font-family:Arial, sans-serif; color:#0B1F42;">
    <div style="max-width:520px; margin:0 auto; background:#FCFBF8; border:1px solid #E6E1D6; border-radius:16px; overflow:hidden;">
        <div style="background:#0B1F42; color:#FFFFFF; padding:20px 24px;">
            <strong style="font-size:18px;">jebolin.com</strong>
        </div>
        <div style="padding:24px;">
            <p style="margin:0 0 12px; font-size:14px;">Halo <strong>{{ $user->name }}</strong>,</p>
            <p style="margin:0 0 14px; font-size:14px; color:#334155;">
                Peserta lain baru saja melewati skor Anda pada formasi target <strong>{{ $formasi->nama_instansi }} — {{ $formasi->nama_jabatan }}</strong>.
            </p>
            <div style="background:#FEF3C7; border:1px solid #FCD34D; border-radius:12px; padding:14px; font-size:13px; color:#78350F;">
                Skor terbaik Anda: <strong>{{ number_format($skorAnda, 0) }}</strong> · Skor pesaing baru: <strong>{{ number_format($skorPesaing, 0) }}</strong>
            </div>
            <p style="margin:16px 0 0; font-size:13px;">
                <a href="{{ url('/klinik-evaluasi') }}" style="display:inline-block; background:#1D4ED8; color:#FFFFFF; text-decoration:none; padding:10px 18px; border-radius:8px; font-weight:600;">Buka Klinik Evaluasi &amp; Kejar Skor</a>
            </p>
        </div>
    </div>
</body>
</html>
