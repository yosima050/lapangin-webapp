@php
    $logoPath = public_path('images/logo-email-dark.png');
    $logoSrc = (isset($message) && file_exists($logoPath))
        ? $message->embed($logoPath)
        : asset('images/logo-email-dark.png');
@endphp
<!DOCTYPE html>
<html lang="id" xmlns:v="urn:schemas-microsoft-com:vml" xmlns:o="urn:schemas-microsoft-com:office:office">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>Kode Verifikasi Registrasi LapangIn</title>
    <style>
        :root {
            color-scheme: light dark;
            supported-color-schemes: light dark;
        }
        @media (prefers-color-scheme: dark) {
            .email-bg { background-color: #0f172a !important; }
            .email-card { background-color: #1e293b !important; border-color: #334155 !important; }
            .email-title { color: #f8fafc !important; }
            .email-text { color: #cbd5e1 !important; }
            .email-muted { color: #94a3b8 !important; }
            .email-otp-box { background-color: #0f172a !important; border-color: #334155 !important; }
            .email-otp-code { color: #acf847 !important; }
            .email-note { background-color: #172554 !important; border-color: #1e3a8a !important; color: #dbeafe !important; }
            .email-footer { background-color: #0f172a !important; border-top-color: #334155 !important; color: #94a3b8 !important; }
        }
    </style>
</head>
<body class="email-bg" style="margin:0; padding:0; background-color:#f3f6fc; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#0b1c30;">
    <table role="presentation" class="email-bg" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f3f6fc; padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" class="email-card" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:520px; background-color:#ffffff; border-radius:20px; overflow:hidden; border:1px solid #e2e8f0; box-shadow:0 12px 30px rgba(11,28,48,0.06);">
                    {{-- Brand Header (Navy + Crisp White-Lime Vector PNG — Dark-Mode Safe) --}}
                    <tr>
                        <td align="center" style="background-color:#1a146b; padding:30px 24px 24px 24px;">
                            <img src="{{ $logoSrc }}" alt="LapangIn" height="44" style="height:44px; width:auto; display:block; border:0; margin:0 auto;">
                            <p style="margin:12px 0 0 0; font-size:12px; line-height:1.4; color:#cbd5e1; font-weight:500; letter-spacing:0.2px;">
                                Platform Reservasi Lapangan Olahraga
                            </p>
                        </td>
                    </tr>

                    {{-- Lime Accent Strip --}}
                    <tr>
                        <td style="height:4px; background-color:#acf847; font-size:0; line-height:0;">&nbsp;</td>
                    </tr>

                    {{-- Body Content --}}
                    <tr>
                        <td style="padding:28px 28px 24px 28px;">
                            <h1 class="email-title" style="margin:0 0 10px 0; font-size:20px; line-height:1.3; font-weight:800; color:#0b1c30;">
                                Halo, {{ $nama }}!
                            </h1>
                            <p class="email-text" style="margin:0 0 22px 0; font-size:14px; line-height:1.65; color:#475569;">
                                Terima kasih telah mendaftar di <strong style="color:#1a146b;">LapangIn</strong>. Masukkan 6 digit kode verifikasi (OTP) berikut di halaman pendaftaran untuk mengaktifkan akun Anda:
                            </p>

                            {{-- OTP Code Box --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 20px 0;">
                                <tr>
                                    <td align="center" class="email-otp-box" style="background-color:#f4f7ff; border:1px solid #cbd5e1; border-radius:16px; padding:22px 16px;">
                                        <div class="email-muted" style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:1.8px; color:#64748b; margin-bottom:10px;">
                                            Kode Verifikasi OTP
                                        </div>
                                        <div class="email-otp-code" style="font-family:'SFMono-Regular', Consolas, 'Liberation Mono', Menlo, Courier, monospace; font-size:34px; line-height:1.1; font-weight:800; letter-spacing:10px; color:#1a146b; padding-left:10px;">
                                            {{ $otp }}
                                        </div>
                                    </td>
                                </tr>
                            </table>

                            {{-- Expiry & Security Note --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 18px 0;">
                                <tr>
                                    <td class="email-note" style="background-color:#f4fbe6; border-left:4px solid #416900; border-radius:10px; padding:12px 14px; font-size:12px; line-height:1.55; color:#284200;">
                                        <strong>Berlaku selama 5 menit.</strong> Demi keamanan akun Anda, jangan bagikan kode ini kepada siapa pun termasuk pihak yang mengaku dari LapangIn.
                                    </td>
                                </tr>
                            </table>

                            <p class="email-muted" style="margin:0; font-size:12px; line-height:1.6; color:#64748b;">
                                Jika Anda tidak merasa mendaftar di LapangIn, cukup abaikan email ini.
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td align="center" class="email-footer" style="background-color:#f8faff; border-top:1px solid #e2e8f0; padding:16px 24px; font-size:11px; line-height:1.6; color:#64748b;">
                            <strong>LapangIn</strong> &middot; Sistem Reservasi Lapangan Olahraga<br>
                            &copy; {{ date('Y') }} {{ config('app.name') }}. Seluruh hak cipta dilindungi.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
