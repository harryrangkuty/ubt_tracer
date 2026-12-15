<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $subjectText }}</title>
</head>
<body style="margin:0;padding:0;background:#fff8eb;font-family:Arial,Helvetica,sans-serif;color:#3b2a12;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#fff8eb;padding:32px 12px;">
    <tr>
        <td align="center">
            <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;background:#ffffff;border-radius:18px;overflow:hidden;box-shadow:0 8px 30px rgba(180,110,10,.12);">
                <tr>
                    <td style="background:linear-gradient(135deg,#f59e0b,#f97316);background-color:#f59e0b;padding:28px 32px;color:#fff;">
                        <div style="font-size:12px;letter-spacing:2px;text-transform:uppercase;opacity:.9;">Tracer Study</div>
                        <div style="font-size:22px;font-weight:bold;margin-top:6px;">{{ setting('institution_name') }}</div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:28px 32px;font-size:15px;line-height:1.7;">
                        {!! nl2br(e($bodyText)) !!}
                        <div style="text-align:center;margin:30px 0 10px;">
                            <a href="{{ $actionUrl }}" style="display:inline-block;background:#f59e0b;background-image:linear-gradient(135deg,#fbbf24,#f97316);color:#fff;text-decoration:none;padding:14px 34px;border-radius:999px;font-weight:bold;font-size:15px;">Isi Kuesioner Sekarang</a>
                        </div>
                        <p style="font-size:12px;color:#8a6a3a;text-align:center;margin-top:18px;">Jika tombol tidak berfungsi, salin tautan ini ke peramban Anda:<br>
                            <a href="{{ $actionUrl }}" style="color:#c2410c;word-break:break-all;">{{ $actionUrl }}</a></p>
                    </td>
                </tr>
                <tr>
                    <td style="background:#fffbeb;padding:16px 32px;font-size:12px;color:#8a6a3a;">
                        {{ setting('unit_name') }} &middot; {{ setting('institution_name') }}<br>
                        Data Anda dijamin kerahasiaannya dan hanya dipublikasikan dalam bentuk agregat.
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
