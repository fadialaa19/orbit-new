/* Shared Quill configuration for all admin rich text fields. */
(function () {
    'use strict';
    const labels = {
        bold: 'عريض', italic: 'مائل', underline: 'تسطير', strike: 'شطب',
        header: 'العنوان', size: 'حجم النص', color: 'لون النص', background: 'لون الخلفية',
        list: 'قائمة', indent: 'المسافة البادئة', align: 'المحاذاة', direction: 'اتجاه النص',
        link: 'رابط', image: 'صورة', clean: 'إزالة التنسيق', undo: 'تراجع', redo: 'إعادة'
    };

    function sync(editor, input) {
        editor.update();
        const hasContent = editor.getText().trim() !== '' || editor.root.querySelector('img, video, iframe');
        input.value = hasContent ? editor.root.innerHTML : '';
        input.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function setHtml(editor, input, html) {
        // Convert through Quill so its document, selection and undo history agree.
        editor.setContents(editor.clipboard.convert(html || ''), 'api');
        editor.history.clear();
        sync(editor, input);
    }

    function linkHandler(value) {
        const editor = this.quill;
        const range = editor.getSelection(true);
        if (!range) return;
        if (!value) {
            editor.format('link', false, 'user');
            return;
        }
        const current = editor.getFormat(range).link || '';
        const entered = window.prompt('أدخل الرابط (https://example.com):', current || 'https://');
        if (entered === null) return;
        let url = entered.trim();
        if (!url) {
            editor.format('link', false, 'user');
            return;
        }
        if (!/^[a-z][a-z\d+.-]*:/i.test(url) && !url.startsWith('/') && !url.startsWith('#')) {
            url = 'https://' + url;
        }
        if (!/^(https?:\/\/|mailto:|tel:|\/|#)/i.test(url) || url === 'https://' || url === 'http://') {
            window.alert('أدخل رابطًا صحيحًا يبدأ بـ https:// أو http:// أو mailto: أو tel:.');
            return;
        }
        editor.setSelection(range.index, range.length, 'silent');
        if (range.length || current) {
            editor.format('link', url, 'user');
        } else {
            editor.insertText(range.index, url, 'link', url, 'user');
            editor.setSelection(range.index + url.length, 0, 'silent');
            editor.format('link', false, 'silent');
        }
    }

    function create(container, input, options = {}) {
        const align = Quill.import('attributors/class/align');
        align.whitelist = ['left', 'right', 'center', 'justify'];
        Quill.register(align, true);
        const direction = Quill.import('attributors/class/direction');
        direction.whitelist = ['rtl', 'ltr'];
        Quill.register(direction, true);
        const icons = Quill.import('ui/icons');
        icons.undo = '<svg viewBox="0 0 18 18"><path class="ql-stroke" d="M6 4 2 8l4 4M2 8h9a4 4 0 0 1 0 8"/></svg>';
        icons.redo = '<svg viewBox="0 0 18 18"><path class="ql-stroke" d="m12 4 4 4-4 4M16 8H7a4 4 0 0 0 0 8"/></svg>';
        const editor = new Quill(container, {
            theme: 'snow',
            placeholder: options.placeholder || 'أدخل النص...',
            bounds: container.closest('.word-editor-card') || container,
            modules: {
                toolbar: {
                    container: [
                        [{ header: [1, 2, 3, false] }, { size: ['small', false, 'large', 'huge'] }],
                        ['bold', 'italic', 'underline', 'strike'],
                        [{ color: [] }, { background: [] }],
                        [{ list: 'ordered' }, { list: 'bullet' }, { indent: '-1' }, { indent: '+1' }],
                        [{ direction: 'rtl' }, { align: [] }],
                        ['link', 'image'], ['undo', 'redo'], ['clean']
                    ],
                    handlers: {
                        link: linkHandler,
                        align(value) { this.quill.format('align', value || 'left', 'user'); },
                        direction(value) { this.quill.format('direction', value || 'ltr', 'user'); },
                        image: options.imageHandler,
                        undo() { this.quill.history.undo(); },
                        redo() { this.quill.history.redo(); }
                    }
                },
                history: { delay: 500, maxStack: 100, userOnly: true }
            }
        });
        editor.root.dir = 'rtl';
        editor.root.setAttribute('aria-label', options.label || 'محرر النصوص');
        const toolbar = editor.getModule('toolbar').container;
        // Keep the selected text when a toolbar button is clicked.
        toolbar.addEventListener('mousedown', event => {
            if (event.target.closest('button')) event.preventDefault();
        });
        toolbar.querySelectorAll('button, select, .ql-picker').forEach(control => {
            const format = [...control.classList].find(name => name.startsWith('ql-'))?.slice(3);
            if (labels[format]) {
                control.title = labels[format];
                control.setAttribute('aria-label', labels[format]);
            }
        });
        editor.on('text-change', () => sync(editor, input));
        input.form?.addEventListener('submit', () => sync(editor, input));
        input.form?.addEventListener('reset', () => setTimeout(() => setHtml(editor, input, input.value), 0));
        setHtml(editor, input, input.value);
        return editor;
    }

    window.OrbitRichText = { create, setHtml, sync };
})();
