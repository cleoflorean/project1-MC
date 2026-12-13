<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atur Ulang Kata Sandi - Tani Harvest</title>
</head>
<body style="margin: 0; padding: 32px 16px; background-color: #f4f7f5; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif; color: #1e293b;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width: 540px; margin: 0 auto; background-color: #ffffff; border-radius: 14px; border: 1px solid #e2e8f0; overflow: hidden;">
        <tr>
            <td style="background-color: #166534; padding: 24px 32px; text-align: center;">
                <h1 style="margin: 0; font-size: 20px; font-weight: 700; color: #ffffff; letter-spacing: 0.3px;">
                    Tani Harvest
                </h1>
                <p style="margin: 4px 0 0 0; font-size: 13px; color: #dcfce7;">
                    Pemulihan Keamanan Akun
                </p>
            </td>
        </tr>
        <tr>
            <td style="padding: 32px;">
                <p style="margin: 0 0 16px 0; font-size: 15px; line-height: 1.6; color: #1e293b;">
                    Halo <strong>{{ $user->username ?? 'Pengguna Tani Harvest' }}</strong>,
                </p>
                <p style="margin: 0 0 20px 0; font-size: 15px; line-height: 1.6; color: #475569;">
                    Kami menerima permintaan untuk mengatur ulang kata sandi akun Tani Harvest Anda. Silakan klik tombol di bawah ini untuk membuat kata sandi baru:
                </p>

                <div style="text-align: center; margin: 28px 0;">
                    <a href="{{ $resetUrl }}" style="display: inline-block; background-color: #2e7d32; color: #ffffff; text-decoration: none; font-weight: 700; font-size: 15px; padding: 13px 28px; border-radius: 10px;">
                        Atur Ulang Kata Sandi
                    </a>
                </div>

                <div style="background-color: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 8px; padding: 12px 16px; margin-bottom: 20px; font-size: 13.5px; color: #166534; line-height: 1.5;">
                    Demi keamanan akun Anda, tautan ini hanya berlaku selama <strong>{{ $expireMinutes }} menit</strong> dan hanya dapat digunakan satu kali.
                </div>

                <p style="margin: 0 0 20px 0; font-size: 14px; line-height: 1.6; color: #64748b;">
                    Jika Anda tidak merasa meminta pengaturan ulang kata sandi, abaikan email ini. Kata sandi akun Anda tidak akan berubah.
                </p>

                <hr style="border: none; border-top: 1px solid #e2e8f0; margin: 24px 0;">

                <p style="margin: 0; font-size: 12.5px; line-height: 1.6; color: #94a3b8; word-break: break-all;">
                    Jika tombol di atas tidak berfungsi, salin dan tempel tautan berikut ke peramban Anda:<br>
                    <a href="{{ $resetUrl }}" style="color: #166534;">{{ $resetUrl }}</a>
                </p>
            </td>
        </tr>
        <tr>
            <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 16px 32px; text-align: center; font-size: 12px; color: #94a3b8;">
                &copy; {{ date('Y') }} Tani Harvest. Seluruh hak cipta dilindungi.
            </td>
        </tr>
    </table>
</body>
</html>
