<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Atur ulang kata sandi LapanganKu</title>
</head>
<body style="margin:0;padding:0;background-color:#eef5f0;color:#1b342a;font-family:Arial,sans-serif;">
    <div style="display:none;max-height:0;overflow:hidden;mso-hide:all;">Atur ulang kata sandi LapanganKu dalam {{ $expiresIn }} menit.</div>
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#eef5f0;">
        <tr><td align="center" style="padding:32px 12px;">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:560px;border:1px solid #d5e5db;border-radius:16px;background-color:#ffffff;text-align:left;">
                <tr><td bgcolor="#124f3a" style="padding:20px 24px;border-radius:15px 15px 0 0;color:#ffffff;font-size:20px;font-weight:bold;">
                    LapanganKu
                </td></tr>
                <tr><td style="padding:26px 24px 24px;">
                    <h1 style="margin:0 0 16px;color:#183a2b;font-size:26px;line-height:1.25;">Atur ulang kata sandi</h1>
                    <p style="margin:0 0 8px;font-size:16px;line-height:1.55;">Halo, {{ $name }}.</p>
                    <p style="margin:0 0 22px;font-size:16px;line-height:1.55;">Klik tombol di bawah untuk membuat kata sandi baru untuk akun LapanganKu kamu.</p>
                    <table role="presentation" cellspacing="0" cellpadding="0">
                        <tr><td bgcolor="#08743e" style="border-radius:10px;">
                            <a href="{{ $actionUrl }}" style="display:inline-block;padding:14px 22px;border:1px solid #08743e;border-radius:10px;color:#ffffff;font-size:16px;font-weight:bold;line-height:1.3;text-decoration:none;">{{ $actionText }}</a>
                        </td></tr>
                    </table>
                    <p style="margin:22px 0 18px;padding:12px 14px;border-radius:8px;background-color:#e8f5ec;color:#24533c;font-size:14px;line-height:1.5;">Tautan ini berlaku <strong>{{ $expiresIn }} menit</strong> dan hanya dapat digunakan sekali.</p>
                    <p style="margin:0 0 22px;color:#4d6357;font-size:14px;line-height:1.55;">Kalau kamu tidak meminta reset kata sandi, abaikan email ini.</p>
                    <p style="margin:0;padding-top:16px;border-top:1px solid #d5e5db;color:#4d6357;font-size:13px;line-height:1.55;">
                        Jika tombol tidak berfungsi, <a href="{{ $actionUrl }}" style="color:#08743e;font-weight:bold;text-decoration:underline;">buka tautan reset ini</a>.
                    </p>
                </td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
