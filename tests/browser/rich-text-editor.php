<?php
// Run: php -S 127.0.0.1:8098 -t tests/browser, then open /rich-text-editor.php.
$root = dirname(__DIR__, 2);
$manifest = json_decode(file_get_contents($root . '/public/build/manifest.json'), true);
$css = file_get_contents($root . '/public/build/' . $manifest['resources/css/app.css']['file']);
?>
<!doctype html>
<html lang="ar" dir="rtl">
<meta charset="utf-8">
<title>اختبار محرر النصوص</title>
<link rel="stylesheet" href="https://cdn.quilljs.com/1.3.7/quill.snow.css">
<style><?= $css ?></style>
<style>body{padding:24px;max-width:1000px;margin:auto}button.test{border:1px solid;padding:12px;margin:12px}#results{white-space:pre-wrap;direction:ltr;text-align:left}.word-editor-card{margin:16px 0}.editor-container{position:relative}.ql-editor{font-weight:600}.ql-container{max-height:400px;overflow-y:auto}.rich-text-content{border:1px solid #ccc;padding:16px;margin-top:20px}</style>
<script src="https://cdn.quilljs.com/1.3.7/quill.min.js"></script>
<script><?= file_get_contents($root . '/public/assets/js/rich-text-editor.js') ?></script>
<h1>اختبار محرر النصوص</h1>
<form id="form">
<div class="word-editor-card"><div class="editor-container"><div id="editor"></div></div><input type="hidden" id="content" name="content"></div>
<div class="word-editor-card"><div class="editor-container"><div id="second"></div></div><input type="hidden" id="other" name="other"></div>
<button type="button" class="test" id="run">تشغيل اختبارات المحرر</button>
</form>
<pre id="results">جاهز للاختبار</pre>
<h2>معاينة المحتوى المحفوظ</h2>
<article id="preview" class="rich-text-content font-bold"></article>
<script>
const input = document.getElementById('content');
const editor = OrbitRichText.create(document.getElementById('editor'), input, { imageHandler() {} });
const otherInput = document.getElementById('other');
const otherEditor = OrbitRichText.create(document.getElementById('second'), otherInput, { imageHandler() {} });
document.getElementById('run').onclick = function () {
    const results = [];
    const check = (condition, name) => {
        results.push((condition ? 'PASS ' : 'FAIL ') + name);
        if (!condition) throw new Error(name);
    };
    try {
        OrbitRichText.setHtml(editor, input, '<p>نص عادي <strong>نص عريض</strong> <a href="https://example.com">رابط</a></p>');
        check(editor.getContents().ops.some(op => op.attributes?.bold), 'Load bold HTML through Quill');
        check(editor.getContents().ops.some(op => op.attributes?.link), 'Load link HTML through Quill');
        check(editor.history.stack.undo.length === 0, 'Loading content clears previous undo history');
        OrbitRichText.setHtml(editor, input, '<p>تجربة التنسيق</p>');
        editor.setSelection(0, 5);
        editor.getModule('toolbar').container.querySelector('.ql-bold').click();
        check(editor.getFormat(0, 5).bold && input.value.includes('<strong>'), 'Bold toolbar and hidden-field sync');
        editor.getModule('toolbar').container.querySelector('.ql-undo').click();
        check(!editor.getFormat(0, 5).bold, 'Undo');
        editor.getModule('toolbar').container.querySelector('.ql-redo').click();
        check(editor.getFormat(0, 5).bold, 'Redo');
        editor.setSelection(0, 5);
        editor.getModule('toolbar').container.querySelector('.ql-italic').click();
        check(editor.getFormat(0, 5).italic && input.value.includes('<em>'), 'Italic');
        editor.getModule('toolbar').container.querySelector('.ql-underline').click();
        check(editor.getFormat(0, 5).underline && input.value.includes('<u>'), 'Underline');
        editor.formatText(0, 5, 'color', '#e60000', 'user');
        editor.formatText(0, 5, 'background', '#ffff00', 'user');
        check(input.value.includes('color:') && input.value.includes('background-color:'), 'Color and highlight persist');
        const savedPrompt = window.prompt;
        window.prompt = () => 'example.com/apply';
        editor.setSelection(6, 7);
        editor.getModule('toolbar').container.querySelector('.ql-link').click();
        window.prompt = savedPrompt;
        check(editor.getFormat(6, 7).link === 'https://example.com/apply', 'Link toolbar normalizes URL and preserves selection');
        editor.getModule('toolbar').container.querySelector('.ql-link').click();
        check(!editor.getFormat(6, 7).link, 'Remove link');
        editor.setSelection(0, 5);
        editor.getModule('toolbar').container.querySelector('.ql-clean').click();
        check(!editor.getFormat(0, 5).bold && !editor.getFormat(0, 5).color, 'Clear formatting');
        editor.formatLine(0, 1, 'list', 'ordered', 'user');
        editor.formatLine(0, 1, 'align', 'center', 'user');
        check(input.value.includes('<ol>') && input.value.includes('ql-align-center'), 'Lists and alignment persist');
        const toolbar = editor.getModule('toolbar');
        toolbar.handlers.align.call(toolbar, false);
        check(input.value.includes('ql-align-left'), 'Explicit left alignment works in Arabic editor');
        toolbar.handlers.direction.call(toolbar, false);
        check(input.value.includes('ql-direction-ltr'), 'LTR direction works in Arabic editor');
        toolbar.handlers.direction.call(toolbar, 'rtl');
        check(input.value.includes('ql-direction-rtl'), 'Switch back to RTL');
        OrbitRichText.setHtml(otherEditor, otherInput, '<p>محرر مستقل</p>');
        check(!otherInput.value.includes('التنسيق'), 'Multiple editors remain independent');
        OrbitRichText.setHtml(editor, input, '');
        check(input.value === '', 'Empty editor submits empty content');
        editor.insertEmbed(0, 'image', 'https://example.com/image.png', 'user');
        check(input.value.includes('<img'), 'Image-only content is preserved');
        const html = '<h2>عنوان</h2><p>نص عادي <strong>نص عريض</strong> <em>مائل</em> <a href="https://example.com">رابط مميز</a></p><ol><li>الأول</li><li class="ql-indent-1">متداخل</li><li>الثاني</li></ol><p class="ql-align-center"><span class="ql-size-large">نص كبير</span></p>';
        OrbitRichText.setHtml(editor, input, html);
        document.getElementById('preview').innerHTML = input.value;
        const preview = document.getElementById('preview');
        check(getComputedStyle(preview).fontWeight === '400', 'Published text overrides inherited bold');
        check(getComputedStyle(preview.querySelector('strong')).fontWeight === '700', 'Published bold is visibly distinct');
        check(getComputedStyle(preview.querySelector('a')).color !== getComputedStyle(preview).color, 'Published links have distinct color');
        check(getComputedStyle(preview.querySelector('a')).textDecorationLine.includes('underline'), 'Published links are underlined');
        check(getComputedStyle(editor.root).fontWeight === '400', 'Editor normal font weight');
        check(getComputedStyle(editor.container).overflowY === 'visible', 'Toolbar tooltip is not clipped by container');
        const saved = input.value;
        OrbitRichText.setHtml(editor, input, saved);
        check(input.value.includes('<strong>') && input.value.includes('href=') && input.value.includes('ql-align-center'), 'Save and reopen retain formatting');
        input.value = '';
        document.getElementById('form').dispatchEvent(new Event('submit', { cancelable: true }));
        check(input.value.includes('<strong>'), 'Submit synchronizes current document');
        results.push('ALL TESTS PASSED: ' + (results.length));
    } catch (error) {
        results.push('ERROR ' + error.message);
    }
    document.getElementById('results').textContent = results.join('\n');
};
</script>
</html>