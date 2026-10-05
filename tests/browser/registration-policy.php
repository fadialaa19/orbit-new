<?php
// Verify the real registration dialog CSS with Tailwind's preflight and RTL.
// Run: php -S 127.0.0.1:8098 -t tests/browser, then open /registration-policy.php.
$root = dirname(__DIR__, 2);
$manifest = json_decode(file_get_contents($root.'/public/build/manifest.json'), true);
$css = file_get_contents($root.'/public/build/'.$manifest['resources/css/app.css']['file']);
$source = file_get_contents($root.'/resources/views/auth/register.blade.php');
preg_match('~(\.orbit-policy-dialog \{.*?)(?=</style>)~s', $source, $match);
?>
<!doctype html>
<html lang="ar" dir="rtl">
<meta charset="utf-8">
<title>اختبار تمركز نافذة السياسات</title>
<style><?= $css ?> <?= $match[1] ?></style>
<body>
<button onclick="document.querySelector('dialog').showModal()">عرض السياسات</button>
<dialog class="orbit-policy-dialog" aria-labelledby="policy-title">
    <div class="orbit-policy-header">
        <h2 id="policy-title">سياسة الخصوصية وشروط الاستخدام</h2>
        <button onclick="document.querySelector('dialog').close()">إغلاق</button>
    </div>
    <article class="orbit-policy-content">
        <?php for ($i = 0; $i < 12; $i++): ?>
        <p>توضح سياسة الخصوصية كيفية استخدام المعلومات وحمايتها عند التسجيل بالموقع.</p>
        <?php endfor ?>
    </article>
</dialog>
</body>
</html>
