<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>تذكير بموعد اللقاء</title>
</head>
<body style="margin:0;background:#f8fafc;color:#1e293b;font-family:Arial,sans-serif;line-height:1.9;">
    <div style="max-width:640px;margin:24px auto;padding:32px;background:#ffffff;border:1px solid #e2e8f0;border-radius:16px;">
        <p>مرحبًا {{ $studentName }}،</p>
        <p>نذكّركم بموعد لقائنا اليوم مع طلاب خاضوا تجربة المنح الدراسية وشاركوا قصصهم وتجاربهم معنا. 🎓✨</p>
        <p>🕢 موعد اللقاء: {{ $meet->scheduled_at->translatedFormat('j F Y - h:i A') }}<br>
        💻 رابط اللقاء:<br>
        <a href="{{ $meet->meet_link }}" dir="ltr">{{ $meet->meet_link }}</a></p>
        <p>جهّزوا أسئلتكم، وكونوا بالقرب منّا… لأن اللقاء تفاعلي، ويمكن لسؤال واحد أن يختصر عليكم طريقًا طويلًا. 🧡</p>
        <p>🔗 روابطنا:</p>
        <p>
            🌐 الموقع: <a href="https://orbit26.com">orbit26.com</a><br>
            📸 إنستغرام: <a href="https://www.instagram.com/orbit.ships?igsh=cWdyd2FnNHJndDJs">الرابط</a><br>
            👍 فيسبوك: <a href="https://www.facebook.com/share/1DwYQqPTjB/">الرابط</a><br>
            💬 قناة واتساب: <a href="https://whatsapp.com/channel/0029VbCeDnXIiRp1c4d5wd1j">الرابط</a><br>
            📢 تيليجرام: <a href="https://t.me/Orbit_Gaza">الرابط</a>
        </p>
        <p>نتطلع للقائكم اليوم! 🧡</p>
        <p>فريق Orbit 🎓</p>
    </div>
</body>
</html>