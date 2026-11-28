<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تأكيد البريد الإلكتروني</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f1e8;font-family:'Tajawal','Segoe UI',Tahoma,Arial,sans-serif;color:#1f2d26;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f1e8;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2ddcf;">
                    <tr>
                        <td style="background-color:#1f4d3a;padding:24px;text-align:center;">
                            <p style="margin:0;font-size:26px;font-weight:800;color:#f7f3e8;letter-spacing:1px;">رُسوخ 🌱</p>
                            <p style="margin:6px 0 0;font-size:14px;color:#cfe3d6;">رحلتك في حفظ القرآن</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:32px 28px;">
                            <p style="margin:0 0 16px;font-size:18px;font-weight:700;">أهلاً {{ $name }}،</p>
                            <p style="margin:0 0 16px;font-size:15px;line-height:1.9;color:#3d4b44;">
                                سعدنا بتسجيلك في رُسوخ. بقيت خطوة واحدة: أكّد بريدك الإلكتروني
                                <strong style="direction:ltr;display:inline-block;">{{ $email }}</strong>
                                حتى نضمن أن الحساب لك ونرسل لك خططك وتنبيهات مراجعتك.
                            </p>
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:26px auto;">
                                <tr>
                                    <td style="background-color:#1f4d3a;border-radius:12px;">
                                        <a href="{{ $url }}" style="display:inline-block;padding:14px 30px;font-size:16px;font-weight:700;color:#f7f3e8;text-decoration:none;">تأكيد بريدي الآن</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 10px;font-size:13px;line-height:1.8;color:#5d6b63;">
                                الرابط صالح لمدة 60 دقيقة. إن لم يعمل الزر، انسخ هذا الرابط في متصفحك:
                            </p>
                            <p style="margin:0 0 22px;font-size:12px;word-break:break-all;direction:ltr;text-align:left;color:#1f4d3a;">{{ $url }}</p>
                            <p style="margin:0;font-size:13px;line-height:1.8;color:#7a877f;border-top:1px solid #eee9dc;padding-top:16px;">
                                إن لم تكن أنت من أنشأ هذا الحساب، تجاهل هذه الرسالة ولن يُفعَّل الحساب.
                            </p>
                        </td>
                    </tr>
                    <tr>
                        <td style="background-color:#faf8f2;padding:16px;text-align:center;font-size:12px;color:#8a968e;">
                            &copy; {{ date('Y') }} رُسوخ — رحلتك في حفظ القرآن
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
