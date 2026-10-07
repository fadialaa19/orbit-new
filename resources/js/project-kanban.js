function initializeProjectKanban() {
    const board = document.querySelector('[data-project-kanban]');
    if (!board) return;
    let dragging = null;
    let saving = false;
    const alert = board.parentElement.querySelector('[data-kanban-alert]');
    board.addEventListener('dragstart', event => {
        const card = event.target.closest('[data-project-card][draggable="true"]');
        if (!card || saving) { event.preventDefault(); return; }
        dragging = card;
        event.dataTransfer.effectAllowed = 'move';
        event.dataTransfer.setData('text/plain', card.dataset.projectCard);
    });
    board.addEventListener('dragover', event => {
        if (dragging && !saving && event.target.closest('[data-project-column]')) { event.preventDefault(); event.dataTransfer.dropEffect = 'move'; }
    });
    board.addEventListener('drop', async event => {
        event.preventDefault();
        const column = event.target.closest('[data-project-column]');
        const card = dragging;
        if (!column || !card || saving || column.dataset.projectColumn === card.dataset.status) return;
        const status = column.dataset.projectColumn;
        let reason = null;
        if (['accepted', 'rejected', 'on_hold'].includes(status)) {
            reason = window.prompt(board.dataset.reasonPrompt);
            if (!reason?.trim()) return;
        }
        const parent = card.parentElement;
        const next = card.nextSibling;
        saving = true;
        alert.hidden = true;
        column.querySelector('[data-column-cards]').append(card);
        card.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(card.dataset.moveUrl, { method: 'POST', credentials: 'same-origin', headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content }, body: JSON.stringify({ status, from_status: card.dataset.status, decision_reason: reason }) });
            const result = await response.json();
            if (!response.ok) throw new Error(Object.values(result.errors || {}).flat()[0] || result.message || board.dataset.failedMessage);
            card.dataset.status = result.status;
            const tableStatus = document.querySelector(`[data-table-project-status="${card.dataset.projectCard}"]`);
            if (tableStatus) tableStatus.textContent = result.label;
        } catch (error) {
            parent.insertBefore(card, next?.parentElement === parent ? next : null);
            alert.textContent = error.message || board.dataset.failedMessage;
            alert.hidden = false;
        } finally {
            card.removeAttribute('aria-busy');
            dragging = null;
            saving = false;
        }
    });
    board.addEventListener('dragend', () => { if (!saving) dragging = null; });
}
if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initializeProjectKanban);
else initializeProjectKanban();
