<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('تذكير بموعد اللقاء') }}</title>
</head>
<body style="margin:0;background:#f2f6f8;color:#243746;font-family:Arial,sans-serif;line-height:1.9;">
    <div style="max-width:650px;margin:28px auto;padding:0 16px;">
        <div style="background:#123b4a;border-radius:22px 22px 0 0;padding:28px 32px;color:#ffffff;text-align:center;">
            <div style="font-size:34px;">🎓</div>
            <h1 style="margin:8px 0 0;font-size:24px;">{{ __('تذكير بموعد اللقاء') }}</h1>
            <p style="margin:4px 0 0;color:#f6c85f;font-weight:bold;">Orbit</p>
        </div>
        <div style="background:#ffffff;border:1px solid #dce6e9;border-top:0;border-radius:0 0 22px 22px;padding:30px 32px;">
            <p style="font-size:18px;font-weight:bold;margin-top:0;">{{ __('مرحبًا') }} {{ $studentName }}،</p>
            <p>{{ __('نذكّركم بموعد لقائنا مع طلاب خاضوا تجربة المنح الدراسية وشاركوا قصصهم وتجاربهم معنا. 🎓✨') }}</p>
            <div style="background:#fff8e5;border-right:5px solid #f2bd3d;border-radius:12px;padding:16px 18px;margin:22px 0;">
                <p style="margin:0 0 5px;font-weight:bold;">{{ __('🕢 موعد اللقاء') }}</p>
                <p style="margin:0;">{{ $meet->scheduled_at->translatedFormat('j F Y - h:i A') }}</p>
                <p style="margin:8px 0 0;color:#b77900;font-weight:bold;">{{ __('متبقي تقريبًا') }} {{ $minutesRemaining }} {{ __('دقيقة على بداية اللقاء') }}</p>
            </div>
            <p style="margin-bottom:8px;font-weight:bold;">{{ __('💻 رابط اللقاء:') }}</p>
            <p style="margin-top:0;word-break:break-all;direction:ltr;text-align:left;"><a href="{{ $meet->meet_link }}" style="color:#0b7189;font-weight:bold;">{{ $meet->meet_link }}</a></p>
            <p>{{ __('جهّزوا أسئلتكم، وكونوا بالقرب منّا… لأن اللقاء تفاعلي، ويمكن لسؤال واحد أن يختصر عليكم طريقًا طويلًا. 🧡') }}</p>
            <p style="font-weight:bold;margin-bottom:6px;">{{ __('🔗 روابطنا:') }}</p>
            <p style="margin-top:0;">
                🌐 <a href="https://orbit26.com">{{ __('الموقع') }}</a><br>
                📸 <a href="https://www.instagram.com/orbit.ships?igsh=cWdyd2FnNHJndDJs">{{ __('إنستغرام') }}</a><br>
                👍 <a href="https://www.facebook.com/share/1DwYQqPTjB/">{{ __('فيسبوك') }}</a><br>
                💬 <a href="https://whatsapp.com/channel/0029VbCeDnXIiRp1c4d5wd1j">{{ __('قناة واتساب') }}</a><br>
                📢 <a href="https://t.me/Orbit_Gaza">{{ __('تيليجرام') }}</a>
            </p>
            <p>{{ __('نتطلع للقائكم اليوم! 🧡') }}</p>
            <p style="margin-bottom:0;font-weight:bold;">{{ __('فريق Orbit 🎓') }}</p>
        </div>
    </div>
</body>
</html>