<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>رمز الدخول</title>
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
                        <td style="padding:32px 28px;text-align:center;">
                            <p style="margin:0 0 16px;font-size:18px;font-weight:700;text-align:right;">أهلاً {{ $name }}،</p>
                            <p style="margin:0 0 22px;font-size:15px;line-height:1.9;color:#3d4b44;text-align:right;">
                                طلب أحدهم الدخول إلى لوحة الإدارة بحسابك. إن كنت أنت، أدخل هذا الرمز لإكمال الدخول:
                            </p>
                            <p style="margin:0 0 22px;font-size:34px;font-weight:800;letter-spacing:8px;color:#1f4d3a;direction:ltr;">{{ $code }}</p>
                            <p style="margin:0 0 10px;font-size:14px;line-height:1.8;color:#3d4b44;text-align:right;">
                                الرمز صالح لمدة {{ $minutes }} دقائق ويُستخدم مرة واحدة فقط.
                            </p>
                            <p style="margin:0;font-size:13px;line-height:1.8;color:#7a877f;border-top:1px solid #eee9dc;padding-top:16px;text-align:right;">
                                إن لم تكن أنت من حاول الدخول، لا تشارك الرمز مع أحد وغيّر كلمة المرور فوراً.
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
