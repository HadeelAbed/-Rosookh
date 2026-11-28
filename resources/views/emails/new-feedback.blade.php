<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ملاحظة جديدة في رُسوخ</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f1e8;font-family:'Tajawal','Segoe UI',Tahoma,Arial,sans-serif;color:#1f2d26;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background-color:#f4f1e8;padding:32px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2ddcf;">
                    <tr>
                        <td style="background-color:#1f4d3a;padding:24px;text-align:center;">
                            <p style="margin:0;font-size:24px;font-weight:800;color:#f7f3e8;">رُسوخ 🌱</p>
                            <p style="margin:6px 0 0;font-size:14px;color:#cfe3d6;">ملاحظة جديدة من {{ $feedback->type_label }}</p>
                        </td>
                    </tr>
                    <tr>
                        <td style="padding:28px;">
                            <p style="margin:0 0 18px;font-size:15px;line-height:1.9;color:#3d4b44;background-color:#faf8f2;border:1px solid #eee9dc;border-radius:12px;padding:16px;white-space:pre-line;">{{ $feedback->message }}</p>

                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:13px;color:#3d4b44;">
                                <tr>
                                    <td style="padding:6px 0;color:#7a877f;">المرسل</td>
                                    <td style="padding:6px 0;">{{ $feedback->name ?? 'مستخدم' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 0;color:#7a877f;">البريد</td>
                                    <td style="padding:6px 0;direction:ltr;text-align:right;">{{ $feedback->email ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 0;color:#7a877f;">النوع</td>
                                    <td style="padding:6px 0;">{{ $feedback->type_label }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 0;color:#7a877f;">الصفحة</td>
                                    <td style="padding:6px 0;direction:ltr;text-align:right;font-size:12px;word-break:break-all;">{{ $feedback->page_url ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:6px 0;color:#7a877f;">الوقت</td>
                                    <td style="padding:6px 0;">{{ $feedback->created_at?->translatedFormat('j F Y — H:i') }}</td>
                                </tr>
                            </table>

                            <p style="margin:22px 0 0;font-size:13px;line-height:1.8;color:#5d6b63;border-top:1px solid #eee9dc;padding-top:16px;">
                                يمكنك الرد على المرسل مباشرة إن ترك بريداً، أو مراجعة كل الملاحظات من لوحة الإدارة.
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
