function initializeProjectDraft() {
    const form = document.querySelector('[data-project-draft]');
    if (!form) return;
    const key = `orbit-project-draft-v2:${form.dataset.draftOwner}`;
    const controls = () => [...form.elements].filter(e => e.name && !e.name.startsWith('_') && !['hidden','file','submit','button','password'].includes(e.type) && !['consent','privacy_consent','website_fax'].includes(e.name));
    try {
        if (form.dataset.projectDraft === 'submitted') localStorage.removeItem(key);
        else if (form.dataset.projectDraft === 'new') {
            const saved = JSON.parse(localStorage.getItem(key) || 'null');
            if (saved && Date.now() - saved.time < 14 * 86400000) {
                controls().forEach(e => {
                    const values = saved.values[e.name];
                    if (!Array.isArray(values)) return;
                    if (e.type === 'checkbox' || e.type === 'radio') e.checked = values.includes(e.value);
                    else if (!e.value) e.value = values[0] || '';
                });
            } else localStorage.removeItem(key);
        }
    } catch { /* A blocked/full browser store never prevents submitting. */ }
    let timer;
    form.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(() => {
            const values = {};
            controls().forEach(e => {
                if ((e.type === 'checkbox' || e.type === 'radio') && !e.checked) return;
                (values[e.name] ||= []).push(e.value);
            });
            try { localStorage.setItem(key, JSON.stringify({time: Date.now(), values})); } catch {}
        }, 300);
    });
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initializeProjectDraft);
else initializeProjectDraft();

function initializeAdminProjectDrafts() {
    const root = document.querySelector('[data-admin-project-drafts]');
    if (!root) return;
    for (const form of root.querySelectorAll('form')) {
        if ((form.getAttribute('method') || 'get').toLowerCase() !== 'post' || form.querySelector('[name="_method"]')?.value === 'DELETE') continue;
        const path = new URL(form.getAttribute('action') || location.href, location.href).pathname;
        if (path.includes('/integrations') || path.includes('/bulk') || path.includes('/saved-views')) continue;
        const key = `orbit-admin-project-draft:${root.dataset.adminProjectDrafts}:${path}`;
        const pendingKey = `${key}:pending`;
        const controls = () => [...form.elements].filter(element => element.name && !element.disabled && !['hidden', 'file', 'submit', 'button', 'password'].includes(element.type) && !/consent|confirmed|password|totp|secret/.test(element.name));
        try {
            if (root.dataset.draftSuccess === '1' && sessionStorage.getItem(pendingKey)) {
                sessionStorage.removeItem(key);
                sessionStorage.removeItem(pendingKey);
            }
            const saved = JSON.parse(sessionStorage.getItem(key) || 'null');
            if (saved && Date.now() - saved.time < 24 * 3600000) {
                controls().forEach(element => {
                    const values = saved.values[element.name];
                    if (element.type === 'checkbox' || element.type === 'radio') element.checked = Array.isArray(values) && values.includes(element.value);
                    else if (Array.isArray(values)) element.value = values[0] || '';
                });
                const notice = document.createElement('p');
                notice.className = 'text-sm text-gold-600';
                notice.textContent = root.dataset.restoredMessage;
                form.prepend(notice);
            }
        } catch { /* Session storage is optional. */ }
        let timer;
        const save = () => {
            const values = {};
            controls().forEach(element => {
                if (['checkbox', 'radio'].includes(element.type) && !element.checked) return;
                (values[element.name] ||= []).push(element.value);
            });
            try { sessionStorage.setItem(key, JSON.stringify({ time: Date.now(), values })); } catch {}
        };
        form.addEventListener('input', () => { clearTimeout(timer); timer = setTimeout(save, 250); });
        form.addEventListener('change', save);
        form.addEventListener('submit', () => { save(); try { sessionStorage.setItem(pendingKey, '1'); } catch {} });
    }
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initializeAdminProjectDrafts);
else initializeAdminProjectDrafts();
