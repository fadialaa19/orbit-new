<?php
// Run: php -S 127.0.0.1:8098 -t tests/browser, then open /localization.php.
$root = dirname(__DIR__, 2);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['translations' => ['فقرة جديدة تظهر بعد اكتمال الترجمة' => 'New content translated after the page has opened.']]);
    exit;
}
?>
<!doctype html>
<html lang="en" dir="ltr">
<meta charset="utf-8">
<title>Dynamic localization verification</title>
<script type="application/json" id="orbit-translations"><?= file_get_contents($root.'/lang/en.json') ?></script>
<script><?= file_get_contents($root.'/public/assets/js/localization.js') ?></script>
<body>
<h1>Dynamic localization verification</h1>
<button id="run">Run checks</button>
<div id="fixture"></div>
<p id="deferred-content">فقرة جديدة تظهر بعد اكتمال الترجمة</p>
<ol id="results"></ol>
<script type="application/json" id="orbit-pending-translations">{"url":"/localization.php","csrf":"test-only","batches":[{"token":"test-only"}]}</script>
<script>
document.getElementById('run').onclick = () => {
    const fixture = document.getElementById('fixture');
    fixture.innerHTML = '<p id="label">تسجيل الدخول</p><p id="count">تسجيل الدخول 12</p>'
        + '<input id="input" placeholder="البريد الإلكتروني" value="تسجيل الدخول">'
        + '<a id="link" href="/تسجيل الدخول">تسجيل الدخول</a>'
        + '<div id="draft" contenteditable="true">تسجيل الدخول</div>'
        + '<p id="chat" data-no-translate>تسجيل الدخول</p>';
    requestAnimationFrame(() => {
        const check = (name, pass) => {
            const item = document.createElement('li');
            item.textContent = (pass ? 'PASS: ' : 'FAIL: ') + name;
            document.getElementById('results').appendChild(item);
        };
        document.getElementById('results').textContent = '';
        check('Added widget text', document.getElementById('label').textContent === 'Log in');
        check('Labels with numbers', document.getElementById('count').textContent === 'Log in 12');
        check('Placeholder', document.getElementById('input').placeholder === 'Email');
        check('Input value preserved', document.getElementById('input').value === 'تسجيل الدخول');
        check('Link URL preserved', document.getElementById('link').getAttribute('href') === '/تسجيل الدخول');
        check('Editor draft preserved', document.getElementById('draft').textContent === 'تسجيل الدخول');
        check('User chat preserved', document.getElementById('chat').textContent === 'تسجيل الدخول');
        check('Content translated after page load', document.getElementById('deferred-content').textContent === 'New content translated after the page has opened.');
    });
};
</script>
</body>
</html>
