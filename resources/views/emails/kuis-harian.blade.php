<!DOCTYPE html>
<html lang="id">
<head><meta charset="UTF-8"><title>Kuis Harian jebolin.com</title></head>
<body style="margin:0;padding:24px;background:#F4F2EC;font-family:sans-serif;color:#0B1F42;">
    <div style="max-width:560px;margin:0 auto;background:#FCFBF8;border:1px solid #E6E1D6;border-radius:18px;overflow:hidden;">
        <div style="background:#0B1F42;padding:22px 26px;color:#FFFFFF;">
            <div style="font-size:12px;font-weight:700;color:#FCD34D;">jebolin.com · Kuis Harian</div>
            <h1 style="margin:6px 0 0;font-size:20px;">Selamat Pagi, {{ $user->name }}!</h1>
        </div>
        <div style="padding:24px 26px;font-size:14px;line-height:1.6;">
            <p style="margin:0 0 14px;">Pemanasan singkat 3 menit untuk menjaga ritme belajarmu hari ini:</p>
            @foreach ($cuplikanSoal as $i => $s)
                <div style="margin-bottom:12px;padding:12px 14px;background:#F4F2EC;border-radius:12px;border:1px solid #E6E1D6;">
                    <div style="font-size:11px;font-weight:700;color:#1D4ED8;">#{{ $i + 1 }} · {{ $s['subtes'] }} — {{ $s['topik'] }}</div>
                    <div style="margin-top:4px;font-size:13px;color:#0B1F42;">{{ $s['pertanyaan'] }}</div>
                </div>
            @endforeach
            <a href="{{ $urlDashboard }}" style="display:inline-block;margin-top:10px;padding:12px 22px;background:#D97706;color:#FFFFFF;font-weight:700;text-decoration:none;border-radius:10px;">
                Kerjakan &amp; Lihat Pembahasan
            </a>
        </div>
    </div>
</body>
</html>
