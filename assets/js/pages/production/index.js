// Sewing line plan board (app/Views/production/index.twig, Line Planning tab).
//
// Every strip carries its plan's real dates (data-start / data-end, Y-m-d).
// The board shows one month: a plan starting before it or running past it is
// drawn clipped, and keeps its dates outside the month unless it is moved.
// Moving a strip shifts both dates; dragging an edge sets that date. Only
// strips changed since the page loaded (marked dirty) are sent on save, and
// the server checks every rule (LinePlanService).

const COL = 45;
const board = window.pageData || {};
let dragged = null;          // the strip or tray tile being dragged
let trim = null;             // {strip, mode, x, left, width}
let editing = null;          // the strip open in the edit modal
let tempSeq = 0;

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.fastreact-line-timeline .fastreact-strip').forEach(wireStrip);
    document.querySelectorAll('#unallocatedTray .fastreact-strip').forEach(wireTile);
    document.querySelectorAll('.fastreact-cell').forEach(wireCell);
    updateUnallocatedCount();
    const order = document.getElementById('create_plan_order');
    const qty = document.getElementById('create_plan_qty');
    if (order && qty) {
        order.addEventListener('change', () => {
            qty.value = order.selectedOptions[0]?.dataset.remaining || '';
        });
    }
    window.addEventListener('beforeunload', e => {
        if (dirtyStrips().length) {
            e.preventDefault();
            e.returnValue = '';
        }
    });
});

// ---------------------------------------------------------------- dates

function toTime(iso) {
    const [y, m, d] = iso.split('-').map(Number);
    return Date.UTC(y, m - 1, d);
}
function toIso(t) {
    return new Date(t).toISOString().slice(0, 10);
}
function addDays(iso, n) {
    return toIso(toTime(iso) + n * 86400000);
}
function daysBetween(a, b) {          // b - a, in days
    return Math.round((toTime(b) - toTime(a)) / 86400000);
}
function monthDate(day) {             // day of the month shown -> Y-m-d
    return addDays(board.from, day - 1);
}
function isIso(v) {
    return /^\d{4}-\d{2}-\d{2}$/.test(v || '') && toIso(toTime(v)) === v;
}

// ---------------------------------------------------------------- drawing

/** Places a strip from its dates: clipped to the month, hidden when outside it. */
function place(strip) {
    const start = strip.dataset.start, end = strip.dataset.end;
    const first = daysBetween(board.from, start) + 1;
    const last = daysBetween(board.from, end) + 1;
    const visible = last >= 1 && first <= board.days;
    strip.style.display = visible ? '' : 'none';
    const s = Math.max(1, first), e = Math.min(board.days, last);
    strip.style.left = ((s - 1) * COL) + 'px';
    strip.style.width = (Math.max(1, e - s + 1) * COL) + 'px';
    strip.classList.toggle('strip-cont-before', first < 1);
    strip.classList.toggle('strip-cont-after', last > board.days);

    const total = daysBetween(start, end) + 1;
    const qty = parseInt(strip.dataset.qty, 10) || 0;
    const badge = strip.querySelector('.strip-days-badge');
    if (badge) badge.textContent = total + ' days' + (last > board.days ? ' »' : '');
    const title = strip.querySelector('.strip-title');
    if (title) title.textContent = (first < 1 ? '« ' : '') + (strip.dataset.po || '') + ' • ' + (strip.dataset.style || 'No style');
    const sub = strip.querySelector('.strip-sub');
    if (sub) sub.textContent = (strip.dataset.buyer || 'No buyer') + ' • ' + qty.toLocaleString() + ' pcs ('
        + Math.round(qty / Math.max(1, total)).toLocaleString() + '/day)';
    strip.title = (strip.dataset.po || '') + ' | ' + start + ' to ' + end + ' | ' + qty.toLocaleString() + ' pcs'
        + (visible ? '' : ' (moved out of this month)');
}

function markDirty(strip) {
    strip.dataset.dirty = '1';
    strip.classList.add('strip-dirty');
    place(strip);
    refreshSaveButton();
}

function dirtyStrips() {
    return Array.from(document.querySelectorAll('.fastreact-line-timeline .fastreact-strip[data-dirty="1"]'));
}

function refreshSaveButton() {
    const btn = document.getElementById('saveGanttBtn');
    if (!btn) return;
    const n = dirtyStrips().length;
    btn.disabled = n === 0;
    btn.innerHTML = '<i class="fas fa-save me-1"></i> ' + (n ? `Save ${n} change${n > 1 ? 's' : ''}` : 'Save Schedule');
}

function lineTimeline(lineId) {
    return document.querySelector(`.fastreact-row[data-line-id="${CSS.escape(String(lineId))}"] .fastreact-line-timeline`);
}

function linePerDay(lineId) {
    const l = (board.lines || []).find(x => String(x.id) === String(lineId));
    return l ? Number(l.perDay) || 0 : 0;
}

/** A new strip (not saved yet) for an order, built with DOM calls (no HTML from data). */
function makeStrip(data) {
    const strip = document.createElement('div');
    strip.className = 'fastreact-strip strip-orange';
    strip.id = 'strip-new-' + (++tempSeq);
    strip.draggable = true;
    Object.assign(strip.dataset, {
        planId: 'new-' + tempSeq, lineId: data.lineId, poId: data.poId, start: data.start, end: data.end,
        qty: String(data.qty), completed: '0', po: data.po || '', style: data.style || '', buyer: data.buyer || '',
        status: 'planned', locked: '0', removable: '1', tile: data.tile || '',
    });
    const left = document.createElement('div');
    left.className = 'gantt-handle gantt-handle-left';
    left.dataset.trim = 'left';
    const body = document.createElement('div');
    body.className = 'text-truncate px-2';
    const title = document.createElement('div');
    title.className = 'fw-bold strip-title';
    const sub = document.createElement('small');
    sub.className = 'opacity-90 strip-sub text-truncate';
    body.append(title, sub);
    const badge = document.createElement('span');
    badge.className = 'badge bg-light text-dark shadow-sm d-none d-lg-inline-block me-2 strip-days-badge';
    const right = document.createElement('div');
    right.className = 'gantt-handle gantt-handle-right';
    right.dataset.trim = 'right';
    strip.append(left, body, badge, right);
    return strip;
}

// ---------------------------------------------------------------- wiring

function wireStrip(strip) {
    strip.addEventListener('dblclick', e => {
        e.stopPropagation();
        openEditStripModal(strip);
    });
    if (strip.dataset.locked === '1') return;
    strip.addEventListener('dragstart', e => {
        if (trim) { e.preventDefault(); return; }
        dragged = strip;
        strip.classList.add('dragging-strip');
        e.dataTransfer.setData('text/plain', strip.id);
    });
    strip.addEventListener('dragend', () => {
        strip.classList.remove('dragging-strip');
        dragged = null;
    });
    strip.querySelectorAll('.gantt-handle').forEach(h => {
        h.addEventListener('mousedown', e => startTrim(e, strip, h.dataset.trim));
    });
}

function wireTile(tile) {
    tile.addEventListener('dragstart', e => {
        dragged = tile;
        e.dataTransfer.setData('text/plain', tile.id);
    });
    tile.addEventListener('dragend', () => { dragged = null; });
}

function wireCell(cell) {
    cell.addEventListener('dragover', e => {
        e.preventDefault();
        cell.classList.add('cell-drop-target');
    });
    cell.addEventListener('dragleave', () => cell.classList.remove('cell-drop-target'));
    cell.addEventListener('drop', e => {
        e.preventDefault();
        cell.classList.remove('cell-drop-target');
        if (!dragged) return;
        const lineId = cell.dataset.lineId;
        const day = parseInt(cell.dataset.day, 10);

        if (dragged.closest('#unallocatedTray')) {
            // An order from the tray: as many days as the line needs for its pieces
            const qty = parseInt(dragged.dataset.qty, 10) || 0;
            const perDay = linePerDay(lineId);
            const days = perDay > 0 ? Math.max(1, Math.ceil(qty / perDay)) : 7;
            const start = monthDate(day);
            const strip = makeStrip({
                lineId, poId: dragged.dataset.poId, start, end: addDays(start, days - 1), qty,
                po: dragged.dataset.po, style: dragged.dataset.style, buyer: dragged.dataset.buyer, tile: dragged.id,
            });
            lineTimeline(lineId).appendChild(strip);
            wireStrip(strip);
            dragged.classList.add('d-none');   // back if the new strip is removed
            markDirty(strip);
            updateUnallocatedCount();
        } else {
            // A strip moved: both dates shift by the days it moved
            const strip = dragged;
            const shownFrom = Math.max(1, daysBetween(board.from, strip.dataset.start) + 1);
            const shift = day - shownFrom;
            if (shift === 0 && strip.dataset.lineId === lineId) return;
            strip.dataset.start = addDays(strip.dataset.start, shift);
            strip.dataset.end = addDays(strip.dataset.end, shift);
            strip.dataset.lineId = lineId;
            lineTimeline(lineId).appendChild(strip);
            markDirty(strip);
        }
        dragged = null;
    });
}

// ---------------------------------------------------------------- trimming

function startTrim(e, strip, mode) {
    e.stopPropagation();
    e.preventDefault();
    trim = { strip, mode, x: e.clientX, left: parseInt(strip.style.left, 10) || 0, width: parseInt(strip.style.width, 10) || COL };
    document.addEventListener('mousemove', moveTrim);
    document.addEventListener('mouseup', stopTrim);
}

function moveTrim(e) {
    if (!trim) return;
    const dx = e.clientX - trim.x;
    let left = trim.left, width = trim.width;
    if (trim.mode === 'right') {
        width = Math.max(COL, Math.min(trim.width + dx, board.days * COL - trim.left));
    } else {
        left = Math.max(0, Math.min(trim.left + dx, trim.left + trim.width - COL));
        width = trim.left + trim.width - left;
    }
    trim.strip.style.left = left + 'px';
    trim.strip.style.width = width + 'px';
}

function stopTrim() {
    document.removeEventListener('mousemove', moveTrim);
    document.removeEventListener('mouseup', stopTrim);
    if (!trim) return;
    const { strip, mode } = trim;
    const left = Math.round(parseInt(strip.style.left, 10) / COL);
    const cols = Math.max(1, Math.round(parseInt(strip.style.width, 10) / COL));
    const moved = mode === 'right'
        ? Math.round(trim.width / COL) !== cols
        : Math.round(trim.left / COL) !== left;
    if (moved) {
        if (mode === 'right') strip.dataset.end = monthDate(left + cols);
        else strip.dataset.start = monthDate(left + 1);
        markDirty(strip);
    } else {
        place(strip);
    }
    trim = null;
}

// ---------------------------------------------------------------- tray

function updateUnallocatedCount() {
    const tray = document.getElementById('unallocatedTray');
    const badge = document.getElementById('unallocatedCount');
    if (!tray || !badge) return;
    const remaining = tray.querySelectorAll('.fastreact-strip:not(.d-none)').length;
    badge.textContent = `${remaining} Order${remaining !== 1 ? 's' : ''} Pending`;
    badge.className = 'badge rounded-pill ' + (remaining > 0 ? 'bg-secondary' : 'bg-success');
}

// ---------------------------------------------------------------- edit modal

function openEditStripModal(strip) {
    editing = strip;
    const locked = strip.dataset.locked === '1';
    document.getElementById('edit_strip_title').textContent = (strip.dataset.po || 'Plan') + ' • ' + (strip.dataset.style || 'No style');
    const done = parseInt(strip.dataset.completed, 10) || 0;
    document.getElementById('edit_strip_info').textContent = (strip.dataset.buyer || 'No buyer') + ' · status '
        + (strip.dataset.status || 'planned').replace('_', ' ') + (done > 0 ? ` · ${done.toLocaleString()} pcs completed` : '')
        + (locked ? ' · completed plans cannot be changed' : '');
    document.getElementById('edit_strip_line').value = strip.dataset.lineId;
    document.getElementById('edit_strip_start').value = strip.dataset.start;
    document.getElementById('edit_strip_end').value = strip.dataset.end;
    const qty = document.getElementById('edit_strip_qty');
    qty.value = strip.dataset.qty;
    qty.min = Math.max(1, done);
    ['edit_strip_line', 'edit_strip_start', 'edit_strip_end', 'edit_strip_qty'].forEach(id => { document.getElementById(id).disabled = locked; });
    document.getElementById('edit_strip_remove').classList.toggle('d-none', strip.dataset.removable !== '1');
    document.getElementById('edit_strip_split').classList.toggle('d-none', locked || !strip.dataset.poId);
    showEditError('');
    bootstrap.Modal.getOrCreateInstance(document.getElementById('editStripModal')).show();
}

function showEditError(msg) {
    const box = document.getElementById('edit_strip_error');
    box.textContent = msg;
    box.classList.toggle('d-none', !msg);
}

function hideEditModal() {
    bootstrap.Modal.getInstance(document.getElementById('editStripModal'))?.hide();
}

function saveEditedStrip() {
    if (!editing || editing.dataset.locked === '1') { hideEditModal(); return; }
    const lineId = document.getElementById('edit_strip_line').value;
    const start = document.getElementById('edit_strip_start').value;
    const end = document.getElementById('edit_strip_end').value;
    const qty = Number(document.getElementById('edit_strip_qty').value);
    const done = parseInt(editing.dataset.completed, 10) || 0;
    if (!isIso(start) || !isIso(end)) return showEditError('Enter the start and end dates.');
    if (end < start) return showEditError('The end date is before the start date.');
    if (!Number.isInteger(qty) || qty < 1) return showEditError('Enter the pieces as a whole number above 0.');
    if (qty < done) return showEditError(`${done.toLocaleString()} pcs are already completed; the quantity cannot be lower.`);

    const changed = lineId !== editing.dataset.lineId || start !== editing.dataset.start
        || end !== editing.dataset.end || String(qty) !== editing.dataset.qty;
    if (changed) {
        Object.assign(editing.dataset, { lineId, start, end, qty: String(qty) });
        lineTimeline(lineId).appendChild(editing);
        markDirty(editing);
    }
    hideEditModal();
}

/** Splits a strip into two plans of the same order: pieces and days divided. */
function splitCurrentStrip() {
    if (!editing || !editing.dataset.poId) return;
    const qty = parseInt(editing.dataset.qty, 10) || 0;
    const done = parseInt(editing.dataset.completed, 10) || 0;
    const input = prompt(`Pieces for the first part (of ${qty.toLocaleString()}):`, String(Math.max(done, Math.round(qty / 2))));
    if (input === null) return;
    const first = Number(input);
    if (!Number.isInteger(first) || first < Math.max(1, done) || first >= qty) {
        return showEditError(`Enter a whole number from ${Math.max(1, done)} to ${qty - 1}.`);
    }
    const total = daysBetween(editing.dataset.start, editing.dataset.end) + 1;
    if (total < 2) return showEditError('A one-day plan cannot be split: lengthen it first.');
    const firstDays = Math.max(1, Math.round(total * first / qty));
    const firstEnd = addDays(editing.dataset.start, Math.min(firstDays, total - 1) - 1);

    const part = makeStrip({
        lineId: editing.dataset.lineId, poId: editing.dataset.poId, start: addDays(firstEnd, 1), end: editing.dataset.end,
        qty: qty - first, po: editing.dataset.po, style: editing.dataset.style, buyer: editing.dataset.buyer,
    });
    part.classList.replace('strip-orange', 'strip-purple');
    editing.dataset.qty = String(first);
    editing.dataset.end = firstEnd;
    editing.parentNode.appendChild(part);
    wireStrip(part);
    markDirty(editing);
    markDirty(part);
    hideEditModal();
}

function removeCurrentStrip() {
    if (!editing) return;
    const strip = editing;
    if (!/^\d+$/.test(strip.dataset.planId)) {
        // Not saved yet: drop it, and give its order back to the tray
        const tile = strip.dataset.tile ? document.getElementById(strip.dataset.tile) : null;
        if (tile) tile.classList.remove('d-none');
        strip.remove();
        updateUnallocatedCount();
        refreshSaveButton();
        hideEditModal();
        return;
    }
    if (!confirm(`Remove ${strip.dataset.po || 'this plan'} from the line plan?`)) return;
    postPlan({ action: 'delete_plan', plan_id: parseInt(strip.dataset.planId, 10) })
        .then(data => {
            strip.remove();
            hideEditModal();
            refreshSaveButton();
            if (!dirtyStrips().length) location.reload();
        })
        .catch(err => showEditError(err.message));
}

// ---------------------------------------------------------------- saving

function postPlan(body) {
    // The action also goes in the URL: the page permission check reads it there (delete_plan needs Delete)
    const url = board.postUrl + (board.postUrl.includes('?') ? '&' : '?') + 'action=' + encodeURIComponent(body.action);
    return fetch(url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
        body: JSON.stringify(body),
    }).then(res => res.json().catch(() => ({})).then(data => {
        if (!res.ok || !data.success) throw new Error(data.message || ('The server answered ' + res.status + '.'));
        return data;
    }));
}

function saveFastReactGantt() {
    const strips = dirtyStrips();
    if (!strips.length) return;
    const btn = document.getElementById('saveGanttBtn');
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Saving…';
    const plans = strips.map(s => ({
        id: s.dataset.planId,
        po_id: s.dataset.poId ? parseInt(s.dataset.poId, 10) : null,
        line_id: parseInt(s.dataset.lineId, 10),
        start_date: s.dataset.start,
        end_date: s.dataset.end,
        quantity: parseInt(s.dataset.qty, 10),
    }));
    postPlan({ action: 'save_gantt_plan', plans })
        .then(() => {
            strips.forEach(s => { delete s.dataset.dirty; });
            btn.innerHTML = '<i class="fas fa-check-circle me-1"></i> Saved';
            location.reload();
        })
        .catch(err => {
            alert('Nothing was saved: ' + err.message);
            refreshSaveButton();
        });
}
