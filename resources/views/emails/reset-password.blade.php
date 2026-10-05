<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('إعادة تعيين كلمة المرور - Orbit') }}</title>
    <style>
        body { font-family: 'Cairo', sans-serif; margin: 0; padding: 0; background: #f8fafc; }
        .container { max-width: 680px; margin: 0 auto; padding: 24px; }
        .card { background: #ffffff; border-radius: 18px; padding: 28px; box-shadow: 0 20px 60px rgba(15, 23, 42, 0.08); border: 1px solid #eef2ff; }
        .brand { display: flex; justify-content: center; margin-bottom: 14px; }
        .brand-inner { width: 64px; height: 64px; background: linear-gradient(135deg, #DB8A47 0%, #E8935B 100%); border-radius: 18px; display: flex; align-items: center; justify-content: center; box-shadow: 0 12px 30px rgba(219,138,71,0.25); margin: 0 auto; }
        .brand-inner svg { width: 28px; height: 28px; color: #fff; }
        h1 { margin: 15px 0 8px 0; font-size: 22px; font-weight: 900; color: #0f172a; text-align: center; }
        p { margin: 0 0 16px 0; color: #64748b; line-height: 1.7; }
        .content { text-align: center; }
        .box { background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 14px; padding: 14px 16px; margin: 18px 0; }
        .btn { display: inline-block; background: #DB8A47; color: #ffffff !important; text-decoration: none; padding: 12px 32px; border-radius: 14px; font-weight: 800; font-size: 16px; box-shadow: 0 4px 12px rgba(219, 138, 71, 0.3); }
        .fine { font-size: 12.5px; color: #94a3b8; }
        .footer { margin-top: 18px; text-align: center; font-size: 12.5px; color: #94a3b8; }
    </style>
</head>
<body>
<div class="container">
    <div class="card">
        <div class="brand">
            <div class="brand-inner">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                </svg>
            </div>
        </div>

        <div class="content">
            <h1>{{ __('إعادة تعيين كلمة المرور') }}</h1>
            <p>{{ __('مرحباً') }} {{ $name ?? 'عزيزنا المستخدم' }}</p>
            <p>{{ __('وصلنا طلب لإعادة تعيين كلمة مرور حسابك في Orbit. اضغط على الزر أدناه لاختيار كلمة مرور جديدة.') }}</p>

            <div style="margin: 24px 0;">
                <a class="btn" href="{{ $resetUrl }}" target="_blank" rel="noopener noreferrer">{{ __('إعادة تعيين كلمة المرور') }}</a>
            </div>

            <div class="box">
                <p style="margin:0;">{{ __('إذا لم تطلب إعادة تعيين كلمة المرور، تجاهل هذه الرسالة بأمان - كلمة مرورك لن تتغير.') }}</p>
            </div>

            <p class="fine" style="margin-top:14px;">
                {{ __('هذا الرابط صالح لمدة') }} {{ $expireMinutes }} {{ __('دقيقة فقط من وقت إرساله.') }}
            </p>
        </div>

        <div class="footer">
            © {{ date('Y') }} {{ __('Orbit. جميع الحقوق محفوظة.') }}
        </div>
    </div>
</div>
</body>
</html>
