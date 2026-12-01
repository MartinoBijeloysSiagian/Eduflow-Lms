<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Kode Masuk EduFlow LMS</title>
</head>
<body style="margin:0; padding:24px; background-color:#F8FAFC; font-family:Inter, Arial, sans-serif; color:#0F172A;">
    <div style="max-width:520px; margin:0 auto; background:#FFFFFF; border:1px solid #E2E8F0; border-radius:16px; padding:32px;">
        <p style="margin:0 0 8px; font-size:12px; font-weight:700; text-transform:uppercase; letter-spacing:0.08em; color:#4F46E5;">EduFlow LMS</p>
        <h1 style="margin:0 0 12px; font-size:22px; font-weight:700; color:#0F172A;">Masuk Tanpa Kata Sandi</h1>
        <p style="margin:0 0 20px; font-size:14px; line-height:1.6; color:#475569;">
            Halo <strong>{{ $recipientName }}</strong>, gunakan kode 6 digit di bawah ini atau klik tombol tautan cepat untuk masuk ke akun Anda.
        </p>

        <div style="margin:0 0 24px; padding:18px; background:#F8FAFC; border:1px solid #E2E8F0; border-radius:12px; text-align:center;">
            <span style="display:block; font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.08em; color:#64748B; margin-bottom:6px;">Kode Verifikasi OTP</span>
            <span style="font-family:monospace; font-size:30px; font-weight:800; letter-spacing:0.25em; color:#0F172A;">{{ $otpCode }}</span>
        </div>

        <div style="text-align:center; margin:0 0 24px;">
            <a href="{{ $magicUrl }}" style="display:inline-block; background:#4F46E5; color:#FFFFFF; text-decoration:none; font-size:14px; font-weight:600; padding:12px 24px; border-radius:10px;">
                Masuk Langsung (Magic Link)
            </a>
        </div>

        <p style="margin:0; font-size:12px; color:#64748B; line-height:1.5;">
            Kode dan tautan ini berlaku selama <strong>{{ $expiresInMinutes }} menit</strong> dan hanya dapat digunakan satu kali. Abaikan email ini jika Anda tidak meminta masuk.
        </p>
    </div>
</body>
</html>
