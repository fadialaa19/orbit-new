/* Local UI translations for AJAX/Alpine widgets and browser dialogs.
   Never changes form values, URLs, rich-text drafts or user messages. */
(function () {
    'use strict';
    const source = document.getElementById('orbit-translations');
    if (!source || document.documentElement.lang !== 'en') return;
    const dictionary = JSON.parse(source.textContent);
    const normalize = value => value.replace(/\s+/g, ' ').trim();
    const skip = 'script, style, textarea, code, pre, [contenteditable="true"], [data-no-translate]';
    const attributes = ['placeholder', 'title', 'alt', 'aria-label', 'data-placeholder'];
    const phrases = Object.keys(dictionary).filter(key => key.length >= 4).sort((a, b) => b.length - a.length);

    function translate(value) {
        if (typeof value !== 'string') return value;
        const key = normalize(value);
        let translated = dictionary[key];
        if (!translated && /[\u0621-\u064a]/.test(key)) {
            for (const phrase of phrases) {
                if (key.startsWith(phrase) && !/[\u0621-\u064a]/.test(key.slice(phrase.length))
                    && (/^[\s\d:.,#()%-]/.test(key.slice(phrase.length)) || /[:#]$/.test(phrase))) {
                    translated = dictionary[phrase] + key.slice(phrase.length);
                    break;
                }
                if (key.endsWith(phrase) && !/[\u0621-\u064a]/.test(key.slice(0, -phrase.length))) {
                    translated = key.slice(0, -phrase.length) + dictionary[phrase];
                    break;
                }
            }
        }
        if (!translated || translated === key) return value;
        return value.slice(0, value.length - value.trimStart().length)
            + translated + value.slice(value.trimEnd().length);
    }

    function visit(node) {
        if (node.nodeType === Node.TEXT_NODE) {
            if (!node.parentElement || node.parentElement.closest(skip)) return;
            const translated = translate(node.nodeValue);
            if (translated !== node.nodeValue) node.nodeValue = translated;
            return;
        }
        if (node.nodeType !== Node.ELEMENT_NODE) return;
        if (node.matches('script, style, [data-no-translate]')) return;
        for (const name of attributes) {
            const value = node.getAttribute(name);
            if (value !== null) {
                const translated = translate(value);
                if (translated !== value) node.setAttribute(name, translated);
            }
        }
        if (node.matches(skip)) return;
        for (const child of node.childNodes) visit(child);
    }

    window.OrbitI18n = { t: translate };
    for (const name of ['alert', 'confirm', 'prompt']) {
        const original = window[name];
        window[name] = function (message, ...args) {
            return original.call(window, translate(message), ...args);
        };
    }

    function start() {
        visit(document.body);
        const observer = new MutationObserver(records => {
            for (const record of records) {
                if (record.type === 'characterData') visit(record.target);
                else if (record.type === 'attributes') visit(record.target);
                else for (const node of record.addedNodes) visit(node);
            }
        });
        observer.observe(document.body, {
            subtree: true, childList: true, characterData: true,
            attributes: true, attributeFilter: attributes
        });
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();
})();
