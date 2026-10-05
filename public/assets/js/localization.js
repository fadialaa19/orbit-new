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
    const contentPhrases = new Map();

    function translate(value) {
        if (typeof value !== 'string') return value;
        const key = normalize(value);
        let translated = dictionary[key];
        if (!translated && contentPhrases.size) {
            let content = key;
            for (const [original, english] of contentPhrases) {
                content = content.split(original).join(english);
            }
            if (content !== key) translated = content;
        }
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
        const pending = document.getElementById('orbit-pending-translations');
        if (pending) loadContent(JSON.parse(pending.textContent));
    }

    async function loadContent(config) {
        if (!config.batches.length) return;
        const status = document.createElement('div');
        status.setAttribute('role', 'status');
        status.setAttribute('data-no-translate', '');
        status.style.cssText = 'position:fixed;bottom:16px;inset-inline-end:16px;z-index:100;background:#fff;color:#334155;padding:12px 16px;border:1px solid #e2e8f0;border-radius:12px;font-size:13px;box-shadow:0 4px 16px #0001';
        status.textContent = 'Translating content…';
        document.body.appendChild(status);
        let failed = false;
        // Sequential batches avoid flooding the provider and PHP workers.
        for (const batch of config.batches) {
            const controller = new AbortController();
            const timeout = setTimeout(() => controller.abort(), 15000);
            try {
                const response = await fetch(config.url, {
                    method: 'POST', credentials: 'same-origin', signal: controller.signal,
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': config.csrf },
                    body: JSON.stringify({ token: batch.token })
                });
                if (!response.ok) throw new Error('Translation unavailable');
                const result = await response.json();
                const entries = Object.entries(result.translations || {});
                if (!entries.length) { failed = true; break; }
                for (const [original, english] of entries) {
                    if (typeof english !== 'string') continue;
                    const key = normalize(original);
                    dictionary[key] = english;
                    contentPhrases.set(key, english);
                }
                visit(document.body);
            } catch (_) {
                failed = true;
                // Stop after an outage rather than repeating slow requests for every batch.
                break;
            } finally {
                clearTimeout(timeout);
            }
        }
        if (!failed) {
            status.remove();
            return;
        }
        status.textContent = 'Some content could not be translated. ';
        const retry = document.createElement('button');
        retry.type = 'button';
        retry.textContent = 'Try again';
        retry.style.cssText = 'text-decoration:underline;cursor:pointer';
        retry.onclick = () => { status.remove(); loadContent(config); };
        status.appendChild(retry);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start, { once: true });
    else start();
})();
