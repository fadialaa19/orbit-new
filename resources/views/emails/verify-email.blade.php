<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('رمز تأكيد البريد الإلكتروني - Orbit') }}</title>
    <style>
        body { font-family: 'Cairo', Tahoma, Arial, sans-serif; margin: 0; padding: 0; background: #f8fafc; }
        .container { max-width: 640px; margin: 0 auto; padding: 24px; }
        .card { background: #ffffff; border-radius: 24px; padding: 32px 28px; box-shadow: 0 20px 60px rgba(15, 23, 42, 0.08); border: 1px solid #f1f5f9; }
        .brand { display: flex; justify-content: center; margin-bottom: 16px; }
        .brand-inner { width: 60px; height: 60px; background: linear-gradient(135deg, #ff7a18 0%, #f97316 55%, #ea580c 100%); border-radius: 18px; display: flex; align-items: center; justify-content: center; box-shadow: 0 12px 30px rgba(234, 88, 12, 0.28); margin: 0 auto; }
        .brand-inner svg { width: 26px; height: 26px; color: #fff; }
        h1 { margin: 4px 0 8px 0; font-size: 21px; font-weight: 900; color: #0f172a; text-align: center; }
        p { margin: 0 0 12px 0; color: #64748b; font-size: 14px; line-height: 1.8; }
        .content { text-align: center; }
        .code-box { margin: 26px 0; padding: 22px 16px; border-radius: 18px; background: linear-gradient(135deg, #fff7ed 0%, #ffedd5 100%); border: 1.5px dashed #fb923c; }
        .code { direction: ltr; font-family: 'Courier New', monospace; font-size: 38px; font-weight: 900; letter-spacing: 10px; color: #ea580c; }
        .expiry { display: inline-block; margin-top: 10px; font-size: 12px; font-weight: 800; color: #b45309; background: #fff; border-radius: 999px; padding: 5px 14px; }
        .steps { text-align: right; margin: 22px 0; padding: 0; list-style: none; }
        .steps li { display: flex; align-items: flex-start; gap: 10px; margin-bottom: 10px; font-size: 13px; color: #475569; }
        .steps .num { flex-shrink: 0; width: 22px; height: 22px; border-radius: 999px; background: #fed7aa; color: #c2410c; font-size: 12px; font-weight: 900; display: flex; align-items: center; justify-content: center; }
        .box { background: #f8fafc; border: 1px solid #e5e7eb; border-radius: 14px; padding: 14px 16px; margin: 18px 0; text-align: center; }
        .fine { font-size: 12px; color: #94a3b8; text-align: center; }
        .footer { margin-top: 20px; text-align: center; font-size: 12px; color: #94a3b8; }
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
            <h1>{{ __('تأكيد البريد الإلكتروني') }}</h1>
            <p>{{ __('مرحباً') }} {{ $name ?? 'عزيزنا المستخدم' }} 👋<br>{{ __('استخدم الرمز التالي لتفعيل حسابك على Orbit وإكمال تسجيلك.') }}</p>

            <div class="code-box">
                <div class="code">{{ $code ?? '------' }}</div>
                <div class="expiry">{{ __('⏱ صالح لمدة 15 دقيقة') }}</div>
            </div>

            <ul class="steps">
                <li><span class="num">1</span><span>{{ __('ارجع إلى صفحة التسجيل على Orbit.') }}</span></li>
                <li><span class="num">2</span><span>{{ __('أدخل الرمز أعلاه في خانة "رمز التفعيل".') }}</span></li>
                <li><span class="num">3</span><span>{{ __('اضغط "تأكيد" وابدأ رحلتك مباشرة.') }}</span></li>
            </ul>

            <div class="box">
                <p style="margin:0;">{{ __('إذا لم تكن أنت من قام بالتسجيل في Orbit، تجاهل هذه الرسالة بأمان - لن يتم تفعيل أي حساب بدون هذا الرمز.') }}</p>
            </div>

            <p class="fine">{{ __('لا تشارك هذا الرمز مع أي شخص، فريق Orbit لن يطلبه منك أبداً.') }}</p>
        </div>

        <div class="footer">
            © {{ date('Y') }} {{ __('Orbit. جميع الحقوق محفوظة.') }}
        </div>
    </div>
</div>
</body>
</html>
