@php
    $iconPath = public_path('images/02_Icon_App.png');
    $iconSrc = (isset($message) && file_exists($iconPath))
        ? $message->embed($iconPath)
        : asset('images/02_Icon_App.png');
    $otpSpaced = implode(' ', str_split((string) $otp));
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="color-scheme" content="light dark">
    <meta name="supported-color-schemes" content="light dark">
    <title>Kode Verifikasi (OTP) LapangIn</title>
</head>
<body style="margin:0; padding:0; background-color:#ffffff; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#1f2937;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#ffffff; padding:24px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="max-width:480px;">
                    {{-- Header Minimalis: Icon App + Brand Name (Selaras Light & Dark Mode) --}}
                    <tr>
                        <td align="center" style="padding:12px 0 22px 0; border-bottom:1px solid #f1f5f9;">
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td valign="middle" style="padding-right:10px;">
                                        <img src="{{ $iconSrc }}" alt="LapangIn" width="32" height="32" style="width:32px; height:32px; border-radius:8px; display:block; border:0;">
                                    </td>
                                    <td valign="middle" style="font-size:22px; font-weight:800; letter-spacing:-0.4px; color:#1a146b;">
                                        Lapang<span style="color:#65a30d;">In</span>
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Greeting & Prompt --}}
                    <tr>
                        <td align="center" style="padding:26px 12px 8px 12px; font-size:15px; line-height:1.5; color:#1f2937;">
                            Hai, <strong>{{ $nama }}</strong>,
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:0 12px 24px 12px; font-size:14px; line-height:1.5; color:#4b5563;">
                            Kode Verifikasi (OTP) LapangIn Anda:
                        </td>
                    </tr>

                    {{-- 6 Digit OTP Besar & Jelas --}}
                    <tr>
                        <td align="center" style="padding:8px 12px 28px 12px;">
                            <span style="font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size:34px; line-height:1.2; font-weight:800; letter-spacing:4px; color:#65a30d;">
                                {{ $otpSpaced }}
                            </span>
                        </td>
                    </tr>

                    {{-- Peringatan Singkat --}}
                    <tr>
                        <td align="center" style="padding:0 16px 28px 16px; font-size:13px; line-height:1.6; color:#374151;">
                            Berlaku selama <strong>5 menit</strong>. JANGAN BERI kode ini ke siapa pun, TERMASUK LAPANGIN.
                        </td>
                    </tr>

                    {{-- Footer Minimalis --}}
                    <tr>
                        <td align="center" style="padding:20px 12px 8px 12px; border-top:1px solid #f1f5f9; font-size:12px; line-height:1.6;">
                            <a href="{{ route('kebijakan.privasi') }}" style="color:#65a30d; text-decoration:none; font-weight:600;">Kebijakan Privasi</a>
                            <span style="color:#cbd5e1; padding:0 6px;">|</span>
                            <a href="{{ route('syarat.ketentuan') }}" style="color:#65a30d; text-decoration:none; font-weight:600;">Syarat &amp; Ketentuan</a>
                        </td>
                    </tr>
                    <tr>
                        <td align="center" style="padding:4px 12px 16px 12px; font-size:11px; line-height:1.6; color:#6b7280;">
                            Ini adalah <em>email</em> otomatis. Mohon untuk tidak membalas <em>email</em> ini.<br>
                            &copy; {{ date('Y') }} LapangIn &bull; Platform Reservasi Lapangan Olahraga
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
