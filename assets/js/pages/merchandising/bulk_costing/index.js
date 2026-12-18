// Script for app/Views/merchandising/bulk_costing/index.twig

/* ─────────────────────────────────────────────
   BULK COSTING — Interaction Script
───────────────────────────────────────────── */
let counters = { style: 0, fabric: 0, accessory: 0, wash: 0, embl: 0, other: 0 };
let currentMode = 'list';
let deleteTargetId = null;

// Production orders that can feed a costing (source of style / qty / price / shipment date)
const PRODUCTION_ORDERS = pageData.productionOrders;
const PO_BY_ID = Object.fromEntries(PRODUCTION_ORDERS.map(po => [String(po.po_id), po]));
let sheetCurrency = null;

function esc(v) {
    return String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
}

// Source and supplier cells: free text, with suggestions from #dl-sources / #dl-suppliers
function sourceCell(group, count, data) {
    return `<td><input type="text" class="form-control form-control-sm" list="dl-sources" name="${group}[${count}][material_source]" value="${esc(data?.material_source || '')}" placeholder="Source" aria-label="Source"></td>`;
}
function supplierCell(group, count, data) {
    return `<td><input type="text" class="form-control form-control-sm" list="dl-suppliers" name="${group}[${count}][supplier_name]" value="${esc(data?.supplier_name || '')}" placeholder="Supplier" aria-label="Supplier"></td>`;
}

function setCurrency(code) {
    sheetCurrency = code || null;
    document.querySelectorAll('.cur-code').forEach(el => el.textContent = code || 'USD');
}

const toastEl   = document.getElementById('systemToast');
const toastBody = document.getElementById('systemToastBody');
const bsToast   = toastEl ? bootstrap.Toast.getOrCreateInstance(toastEl, { delay: 3500 }) : null;

function showToast(msg, type = 'success') {
    if (!toastEl) return;
    toastEl.className = `toast align-items-center text-white border-0 bg-${type}`;
    toastBody.textContent = msg;
    bsToast?.show();
}

/* ── Tab helpers ── */
function setMode(mode) {
    currentMode = mode;
    document.getElementById('top-actions').style.display = mode === 'list' ? 'block' : 'none';
}
function switchToTab(tabName) {
    const tabEl = document.querySelector(`#${tabName}-tab`);
    bootstrap.Tab.getInstance(tabEl)?.show() || new bootstrap.Tab(tabEl).show();
    if (tabName === 'entry' && !document.getElementById('current_id').value) {
        resetForm();
    }
}

/* ── Row builders ── */
// Shared action buttons for every row: [+] insert below, [×] remove
function rowActions(type) {
    return `<div class="row-action-btns">
        <button type="button" class="btn-row-add" onclick="insertRowAfter(this,'${type}')" title="Insert row below">
            <i class="fas fa-plus"></i>
        </button>
        <button type="button" class="btn-row-del" onclick="removeRow(this)" title="Remove row">
            <i class="fas fa-times"></i>
        </button>
    </div>`;
}

// Insert a new blank row after the row containing `btn`
function insertRowAfter(btn, type) {
    const refTr = btn.closest('tr');
    addRow(type, null, refTr);
}

// addRow(type, data?, afterTr?)
// If afterTr is given the new row is inserted right after it; otherwise appended to tbody.
function addRow(type, data = null, afterTr = null) {
    const tbody = document.querySelector(`#table-${type} tbody`);
    const count = counters[type]++;
    let html = '';
    const acts = rowActions(type);

    if (type === 'style') {
        if (!data) return; // order lines only come from a production order
        const linked = !!data.po_id;
        const qty = Number(data.quantity || 0);
        const price = Number(data.unit_price || 0);
        const ship = data.shipment_date ? new Date(data.shipment_date + 'T00:00:00') : null;
        html = `<tr data-po-id="${esc(data.po_id || '')}">
            <td>
                <div class="fw-semibold code">${esc(data.style_code || 'Unknown style')}</div>
                <div class="small ink-3">${esc(data.style_name || '')}${data.buyer_name ? ', ' + esc(data.buyer_name) : ''}</div>
                <input type="hidden" name="styles[${count}][po_id]" value="${esc(data.po_id || '')}">
                <input type="hidden" name="styles[${count}][style_id]" value="${esc(data.style_id || '')}">
                <input type="hidden" name="styles[${count}][order_no]" value="${esc(data.po_number || data.order_no || '')}">
                <input type="hidden" class="qty-input" value="${qty}">
                <input type="hidden" class="price-input" value="${price}">
            </td>
            <td>
                <span class="fw-semibold code">${esc(data.po_number || data.order_no || '')}</span>
                ${linked ? '' : '<div class="small text-danger mt-1"><i class="fas fa-unlink me-1" aria-hidden="true"></i>Not linked to a PO. Remove it and pick the PO again.</div>'}
            </td>
            <td class="r num">${qty.toLocaleString()}</td>
            <td class="r num">${price.toFixed(4)}</td>
            <td class="r num fw-semibold amount-display">0.00</td>
            <td class="num">${ship && !isNaN(ship) ? ship.toLocaleDateString(undefined, { day: '2-digit', month: 'short', year: 'numeric' }) : '—'}</td>
            <td class="text-center">
                <button type="button" class="btn-row-del" onclick="deselectOrder('${esc(data.po_id || '')}')" title="Remove ${esc(data.po_number || 'PO')}" aria-label="Remove ${esc(data.po_number || 'PO')}">
                    <i class="fas fa-times" aria-hidden="true"></i>
                </button>
            </td>
        </tr>`;
    } else if (type === 'fabric') {
        html = `<tr>
            <td><input type="text" class="form-control form-control-sm" name="fabrics[${count}][item_name]" value="${esc(data?.item_name || '')}" placeholder="e.g. Cotton twill"></td>
            <td><input type="text" class="form-control form-control-sm" name="fabrics[${count}][description]" value="${esc(data?.description || '')}" placeholder="Description"></td>
            <td><input type="text" class="form-control form-control-sm" name="fabrics[${count}][fabric_ref]" value="${esc(data?.fabric_ref || '')}" placeholder="Ref"></td>
            ${sourceCell('fabrics', count, data)}
            <td><input type="text" class="form-control form-control-sm" name="fabrics[${count}][uom]" value="${esc(data?.uom || 'Yds')}" placeholder="Yds"></td>
            <td><input type="number" step="0.0001" class="form-control form-control-sm cons-input" name="fabrics[${count}][consumption]" value="${data?.consumption ? +data.consumption : ''}" oninput="calcTotal()" placeholder="0"></td>
            <td><input type="number" class="form-control form-control-sm qty-row-input is-derived text-end" name="fabrics[${count}][quantity]" value="${data?.quantity ? +data.quantity : ''}" readonly tabindex="-1" title="Cons. × order quantity, rounded up" placeholder="0"></td>
            <td><input type="number" step="0.001" class="form-control form-control-sm price-row-input" name="fabrics[${count}][unit_price]" value="${data?.unit_price ? +data.unit_price : ''}" oninput="calcTotal()" placeholder="0.000"></td>
            <td><input type="text" class="form-control form-control-sm total-display is-derived" tabindex="-1" aria-label="Row total" readonly placeholder="0.00"></td>
            ${supplierCell('fabrics', count, data)}
            <td class="text-center">${acts}</td>
        </tr>`;
    } else {
        const nameField = type === 'wash' ? 'wash_type' : (type === 'embl' ? 'embl_name' : 'description');
        const hasUom    = (type === 'accessory' || type === 'other');
        const hasCons   = (type === 'accessory');
        const hasSupplier = (type === 'accessory' || type === 'other');
        html = `<tr>
            <td><input type="text" class="form-control form-control-sm" name="${type}s[${count}][${nameField}]" value="${esc(data?.[nameField] || '')}" placeholder="${type === 'wash' ? 'e.g. Enzyme wash' : type === 'embl' ? 'e.g. Screen print' : (type === 'other' ? 'e.g. CM, testing, freight' : 'e.g. Main label')}"></td>
            ${hasCons ? sourceCell(`${type}s`, count, data) : ''}
            ${hasUom  ? `<td><input type="text" class="form-control form-control-sm" name="${type}s[${count}][uom]" value="${esc(data?.uom || 'Pcs')}" placeholder="UOM"></td>` : ''}
            ${hasCons ? `<td><input type="number" step="0.0001" class="form-control form-control-sm cons-input" name="${type}s[${count}][consumption]" value="${data?.consumption ? +data.consumption : ''}" oninput="calcTotal()" placeholder="0"></td>` : ''}
            ${hasCons
                ? `<td><input type="number" class="form-control form-control-sm qty-row-input is-derived text-end" name="${type}s[${count}][quantity]" value="${data?.quantity ? +data.quantity : ''}" readonly tabindex="-1" title="Cons. × order quantity, rounded up" placeholder="0"></td>`
                : (type === 'wash' || type === 'embl')
                ? `<td><input type="number" class="form-control form-control-sm qty-row-input is-derived text-end per-garment" name="${type}s[${count}][quantity]" value="${data?.quantity ? +data.quantity : ''}" readonly tabindex="-1" title="One per garment: the order quantity" placeholder="0"></td>`
                : `<td><input type="number" class="form-control form-control-sm qty-row-input" name="${type}s[${count}][quantity]" value="${data?.quantity ? +data.quantity : ''}" oninput="calcTotal()" placeholder="0"></td>`}
            <td><input type="number" step="0.01" class="form-control form-control-sm price-row-input" name="${type}s[${count}][unit_price]" value="${data?.unit_price ? +data.unit_price : ''}" oninput="calcTotal()" placeholder="0.00"></td>
            <td><input type="text" class="form-control form-control-sm total-display is-derived" tabindex="-1" aria-label="Row total" readonly placeholder="0.00"></td>
            ${hasSupplier ? supplierCell(`${type}s`, count, data) : ''}
            <td class="text-center">${acts}</td>
        </tr>`;
    }

    if (afterTr) {
        afterTr.insertAdjacentHTML('afterend', html);
    } else {
        tbody.insertAdjacentHTML('beforeend', html);
    }
    calcTotal();
}

/* ── Header: Style (multi) → PO Number (multi) → order lines ── */
const $styleSel = $('#hdr_style_ids');
const $poSel    = $('#hdr_po_ids');
let poSelectionOrder = []; // keeps lines in the order POs were picked

function poOptionLabel(po) {
    const costed = po.costing_ids.length ? ` (costed #${po.costing_ids.join(', #')})` : '';
    return `${po.po_number} — ${po.style_code || '?'} · ${po.buyer_name || 'No buyer'} · ${Number(po.quantity).toLocaleString()} pcs · ${po.currency_code}${costed}`;
}

// Rebuild PO Number options: POs of the selected styles (all POs when no style is selected)
function buildPoOptions() {
    const styles = ($styleSel.val() || []).map(String);
    const selected = ($poSel.val() || []).map(String);
    const visible = PRODUCTION_ORDERS.filter(po =>
        !styles.length || styles.includes(String(po.style_id)) || selected.includes(String(po.po_id)));

    $poSel.empty();
    visible.forEach(po => {
        const opt = new Option(poOptionLabel(po), po.po_id, false, selected.includes(String(po.po_id)));
        $poSel.append(opt);
    });
    $poSel.trigger('change.select2');
}

function selectedOrders() {
    const ids = ($poSel.val() || []).map(String);
    poSelectionOrder = poSelectionOrder.filter(id => ids.includes(id)).concat(ids.filter(id => !poSelectionOrder.includes(id)));
    return poSelectionOrder.map(id => PO_BY_ID[id]).filter(Boolean);
}

// Rebuild the order-line table and header defaults from the selected POs
function syncOrderLines() {
    const orders = selectedOrders();
    const tbody = document.querySelector('#table-style tbody');
    tbody.innerHTML = '';
    counters.style = 0;

    if (!orders.length) {
        tbody.innerHTML = `<tr class="empty-row"><td colspan="7" class="text-center text-muted py-4">
            Pick one or more PO numbers in Sheet details. Each PO adds a line here.</td></tr>`;
        document.getElementById('allocation_no').value = '';
        setCurrency(null);
        calcTotal();
        return;
    }

    orders.forEach(po => addRow('style', po));
    setCurrency(orders[0].currency_code);

    const factory = document.getElementById('factory_id');
    if (!factory.value && orders[0].factory_id) factory.value = orders[0].factory_id;

    const buyer = document.getElementById('buyer_id');
    if (!buyer.value && orders[0].buyer_id) {
        buyer.value = orders[0].buyer_id;
        buyer.dispatchEvent(new Event('change'));
    }

    document.getElementById('allocation_no').value =
        [...new Set(orders.map(po => po.allocation_number).filter(Boolean))].join(', ');
    calcTotal();
}

function deselectOrder(poId) {
    $poSel.val(($poSel.val() || []).filter(id => String(id) !== String(poId))).trigger('change');
}

// Validate each PO as it is picked: one currency per costing; warn on other buyer / already costed
$poSel.on('select2:select', function (e) {
    const po = PO_BY_ID[String(e.params.data.id)];
    if (!po) return;
    const others = selectedOrders().filter(o => o.po_id !== po.po_id);

    if (others.length && others[0].currency_code !== po.currency_code) {
        showToast(`${po.po_number} is in ${po.currency_code}; selected POs are in ${others[0].currency_code}. Use one currency per costing.`, 'danger');
        $poSel.val(($poSel.val() || []).filter(id => String(id) !== String(po.po_id))).trigger('change');
        return;
    }

    const buyerVal = document.getElementById('buyer_id').value;
    if (buyerVal && po.buyer_id && String(po.buyer_id) !== buyerVal) {
        showToast(`Note: ${po.po_number} belongs to ${po.buyer_name}, a different buyer.`, 'warning');
    } else if (po.costing_ids.length) {
        showToast(`Note: ${po.po_number} is already used in costing #${po.costing_ids.join(', #')}.`, 'warning');
    }

    // Keep the Style field in step with the POs picked
    const styles = ($styleSel.val() || []).map(String);
    if (po.style_id && !styles.includes(String(po.style_id))) {
        $styleSel.val([...styles, String(po.style_id)]).trigger('change.select2');
    }
});

$poSel.on('change', syncOrderLines);

// Removing a style drops its POs (clearing all styles clears all POs); adding a style lists its POs
$styleSel.on('change', function () {
    const styles = ($styleSel.val() || []).map(String);
    const keep = ($poSel.val() || []).filter(id => styles.includes(String(PO_BY_ID[String(id)]?.style_id)));
    $poSel.val(keep);
    buildPoOptions();
    syncOrderLines();
});

// Each cost section keeps at least one row, so its + button is always there:
// removing the last row replaces it with a blank one (blank rows are not saved).
function removeRow(btn) {
    const tr = btn.closest('tr');
    const tbody = tr.parentElement;
    const type = tr.closest('table')?.id.replace('table-', '');
    if (tbody.rows.length === 1 && type && type !== 'style') {
        addRow(type, null, tr);
    }
    tr.remove();
    calcTotal();
}

/* ── Calculation ── */
const COST_CATEGORIES = [
    { type: 'fabric',    label: 'Fabric',             color: 'var(--cat-fabric)' },
    { type: 'accessory', label: 'Trims & accessories', color: 'var(--cat-accessory)' },
    { type: 'wash',      label: 'Wash',               color: 'var(--cat-wash)' },
    { type: 'embl',      label: 'Embellishment',      color: 'var(--cat-embl)' },
    { type: 'other',     label: 'Other costs & CM',   color: 'var(--cat-other)' },
];
const MARGIN_TARGET = 10; // % margin regarded as healthy

function setText(id, text) { const el = document.getElementById(id); if (el) el.textContent = text; }

// Same rule as BulkCostingService::itemQuantity(): rounding first stops float noise (0.3 × 900 = 270.00000000000006) from adding a unit
function itemQuantity(cons, orderQty) {
    if (cons <= 0 || orderQty <= 0) return 0;
    return Math.ceil(Math.round(cons * orderQty * 1e6) / 1e6);
}

function calcTotal() {
    let grossValue = 0, orderQty = 0;
    document.querySelectorAll('#table-style tbody tr[data-po-id]').forEach(row => {
        const qty = parseFloat(row.querySelector('.qty-input')?.value) || 0;
        const amt = qty * (parseFloat(row.querySelector('.price-input')?.value) || 0);
        const disp = row.querySelector('.amount-display');
        if (disp) disp.textContent = fmt(amt);
        grossValue += amt;
        orderQty += qty;
    });
    setText('subtotal-style', fmt(grossValue));

    // Item quantity = Cons. × total order quantity, rounded up to whole purchase units
    document.querySelectorAll('.order-qty-ref').forEach(el => el.textContent = orderQty.toLocaleString());
    COST_CATEGORIES.forEach(({ type }) => {
        document.querySelectorAll(`#table-${type} tbody tr`).forEach(row => {
            const consEl = row.querySelector('.cons-input');
            const qtyEl = row.querySelector('.qty-row-input');
            if (!qtyEl) return;
            if (qtyEl.classList.contains('per-garment')) {
                qtyEl.value = orderQty || ''; // wash / embellishment: one per garment
            } else if (consEl) {
                qtyEl.value = itemQuantity(parseFloat(consEl.value) || 0, orderQty) || '';
            }
        });
    });

    const costs = {};
    COST_CATEGORIES.forEach(({ type }) => {
        let sum = 0;
        document.querySelectorAll(`#table-${type} tbody tr`).forEach(row => {
            const total = (parseFloat(row.querySelector('.qty-row-input')?.value) || 0) * (parseFloat(row.querySelector('.price-row-input')?.value) || 0);
            const disp = row.querySelector('.total-display');
            if (disp) disp.value = fmt(total);
            sum += total;
        });
        costs[type] = sum;
        setText(`subtotal-${type}`, fmt(sum));
    });
    const totalCost = Object.values(costs).reduce((a, b) => a + b, 0);

    const dedPct = ['local_commission_pct','foreign_commission_pct','early_payment_cost_pct']
        .reduce((acc, n) => acc + Math.min(100, Math.max(0, parseFloat(document.getElementById(n)?.value) || 0)), 0);
    const deduction = grossValue * dedPct / 100;
    const netValue  = grossValue - deduction;
    const profit    = netValue - totalCost;
    const margin    = netValue > 0 ? (profit / netValue * 100) : 0;

    setText('summary_gross', fmt(grossValue));
    setText('summary_deduction', fmt(deduction));
    setText('summary_order_value', fmt(netValue));
    setText('summary_total_cost', fmt(totalCost));
    setText('summary_profit', (profit < 0 ? '−' : '') + fmt(Math.abs(profit)));
    setText('summary_margin', margin.toFixed(1));
    document.getElementById('display_order_value').value = netValue.toFixed(2);
    document.getElementById('hidden_total_cost').value   = totalCost.toFixed(2);
    document.getElementById('hidden_profit').value       = profit.toFixed(2);

    // Margin status: icon + words, not colour alone
    const wrap = document.getElementById('summary_margin_wrap');
    let state, icon, text;
    if (netValue <= 0)        { state = 'idle'; icon = 'fa-circle-info';          text = 'Select PO numbers to see the margin'; }
    else if (totalCost <= 0)  { state = 'idle'; icon = 'fa-circle-info';          text = 'Add cost lines to see the margin'; }
    else if (profit < 0)      { state = 'loss'; icon = 'fa-circle-xmark';         text = `${margin.toFixed(1)}% margin, costs exceed the net value`; }
    else if (margin < MARGIN_TARGET) { state = 'thin'; icon = 'fa-triangle-exclamation'; text = `${margin.toFixed(1)}% margin, below ${MARGIN_TARGET}%`; }
    else                      { state = 'good'; icon = 'fa-circle-check';         text = `${margin.toFixed(1)}% margin`; }
    wrap.className = `bc-margin is-${state}`;
    wrap.querySelector('i').className = `fas ${icon}`;
    setText('summary_margin_text', text);

    // Sticky dock (narrower screens)
    setText('dock_net', fmt(netValue));
    setText('dock_cost', fmt(totalCost));
    setText('dock_profit', (profit < 0 ? '−' : '') + fmt(Math.abs(profit)));
    const dockMargin = document.getElementById('dock_margin');
    if (dockMargin) {
        dockMargin.className = `bc-margin is-${state}`;
        dockMargin.innerHTML = state === 'idle' ? '' : `<i class="fas ${icon}" aria-hidden="true"></i>${margin.toFixed(1)}%`;
    }

    renderCostBar(costs, totalCost, netValue);
}

// Cost split of the net order value; the empty track is what is left as profit
function renderCostBar(costs, totalCost, netValue) {
    const bar = document.getElementById('cost-bar');
    const legend = document.getElementById('cost-legend');
    const cur = sheetCurrency || 'USD';
    const base = Math.max(netValue, totalCost); // over budget: the bar fills completely
    const share = v => base > 0 ? (v / base * 100) : 0;

    bar.innerHTML = COST_CATEGORIES
        .filter(c => costs[c.type] > 0)
        .map(c => `<span style="width:${share(costs[c.type]).toFixed(3)}%;background:${c.color}" title="${esc(c.label)}: ${cur} ${fmt(costs[c.type])} (${share(costs[c.type]).toFixed(1)}%)"></span>`)
        .join('');

    const rows = COST_CATEGORIES.map(c => `
        <li class="${costs[c.type] > 0 ? '' : 'is-zero'}">
            <span class="swatch" style="background:${c.color}" aria-hidden="true"></span>
            <span>${esc(c.label)}</span>
            <span class="amt num">${fmt(costs[c.type])}</span>
            <span class="share num">${share(costs[c.type]).toFixed(1)}%</span>
        </li>`);
    const remaining = netValue - totalCost;
    rows.push(`
        <li class="is-remaining">
            <span class="swatch" aria-hidden="true"></span>
            <span>${remaining >= 0 ? 'Left as profit' : 'Over net value'}</span>
            <span class="amt num">${fmt(Math.abs(remaining))}</span>
            <span class="share num">${netValue > 0 ? (Math.abs(remaining) / base * 100).toFixed(1) + '%' : '—'}</span>
        </li>`);
    legend.innerHTML = rows.join('');

    bar.setAttribute('aria-label', netValue > 0
        ? `Costs take ${share(totalCost).toFixed(1)}% of the net order value of ${cur} ${fmt(netValue)}`
        : 'No net order value yet');
}

function fmt(n) {
    return n.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function setStatusBadge(status) {
    const el = document.getElementById('form-status-badge');
    const labels = { new: 'New', draft: 'Draft', approved: 'Approved', rejected: 'Rejected' };
    el.className = `bc-status bc-status--${labels[status] ? status : 'draft'} ms-auto`;
    el.textContent = labels[status] || 'Draft';
}

/* ── Approval: draft -> approved / rejected; approved or rejected sheets are read-only until reopened ── */
function setReadOnly(readOnly) {
    const form = document.getElementById('bulkCostingForm');
    Array.from(form.elements).forEach(el => {
        // Hidden fields, the status buttons and Discard (back to the list) stay usable
        if (el.id === 'current_id' || el.type === 'hidden' || el.closest('#status-actions') || el.hasAttribute('data-readonly-keep')) return;
        el.disabled = readOnly;
    });
    form.classList.toggle('bc-readonly', readOnly);
    if (window.jQuery) { $styleSel.prop('disabled', readOnly); $poSel.prop('disabled', readOnly); }
}

function applyStatus(status, data = {}) {
    setStatusBadge(status);
    const id = document.getElementById('current_id').value;
    const numberEl = document.getElementById('form-costing-number');
    if (numberEl) numberEl.textContent = data.costing_number || '';
    const note = document.getElementById('status-note');
    let text = '';
    if (status === 'approved') {
        text = 'Approved' + (data.approved_at ? ' on ' + String(data.approved_at).slice(0, 10) : '') + '. Reopen it as a draft to change it.';
    } else if (status === 'rejected') {
        text = 'Rejected' + (data.rejected_at ? ' on ' + String(data.rejected_at).slice(0, 10) : '')
            + (data.rejection_reason ? ': ' + data.rejection_reason : '') + '. Reopen it as a draft to change it.';
    }
    if (note) { note.textContent = text; note.classList.toggle('d-none', !text); }
    setReadOnly(status === 'approved' || status === 'rejected');

    const box = document.getElementById('status-actions');
    if (!box) return;
    box.replaceChildren();
    if (!id || box.dataset.mayApprove !== '1') return;
    const moves = { draft: [['approve', 'Approve', 'btn-success'], ['reject', 'Reject', 'btn-outline-danger']],
                    approved: [['reject', 'Reject', 'btn-outline-danger'], ['reopen', 'Reopen as draft', 'btn-outline-secondary']],
                    rejected: [['reopen', 'Reopen as draft', 'btn-outline-secondary']] }[status] || [];
    moves.forEach(([action, label, cls]) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = `btn btn-sm ${cls}`;
        b.textContent = label;
        b.addEventListener('click', () => changeStatus(id, action, label));
        box.appendChild(b);
    });
}

async function changeStatus(id, action, label) {
    let reason = '';
    if (action === 'reject') {
        reason = prompt('Reason for rejecting this costing:') || '';
        if (!reason.trim()) return;
    } else if (!confirm(`${label}?`)) {
        return;
    }
    try {
        const resp = await fetch(`${window.BASE_URL}/merchandising/bulk-costing/${id}/status?action=${encodeURIComponent(action)}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify({ reason })
        });
        const res = await resp.json().catch(() => ({}));
        if (!resp.ok || !res.success) throw new Error(res.message || 'The costing could not be changed.');
        showToast(res.message, 'success');
        setTimeout(() => location.reload(), 900);
    } catch (err) {
        showToast(err.message, 'danger');
    }
}

/* ── Reset ── */
function resetForm() {
    document.getElementById('bulkCostingForm').reset();
    document.getElementById('current_id').value = '';
    applyStatus('new');
    document.getElementById('save-btn').textContent = 'Save sheet';
    ['fabric','accessory','wash','embl','other'].forEach(t => {
        document.querySelector(`#table-${t} tbody`).innerHTML = '';
        counters[t] = 0;
    });
    // Clear header Style / PO Number selections (also empties the order-line table)
    poSelectionOrder = [];
    $styleSel.val([]);
    $poSel.val([]);
    buildPoOptions();
    syncOrderLines();

    addRow('fabric'); addRow('accessory');
    addRow('wash'); addRow('embl'); addRow('other');
    calcTotal();
}

/* ── Load edit ── */
async function loadEdit(id) {
    try {
        const resp = await fetch(`${window.BASE_URL}/merchandising/bulk-costing/${id}`, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        if (!resp.ok) throw new Error('Server error');
        const data = (await resp.json()).data;

        resetForm();
        document.getElementById('current_id').value = id;
        document.getElementById('save-btn').textContent = 'Save changes';

        const form = document.getElementById('bulkCostingForm');
        ['factory_id','buyer_id','allocation_no','sc_no','job_no','costing_date',
         'local_commission_pct','foreign_commission_pct','early_payment_cost_pct'].forEach(f => {
            if (form[f]) form[f].value = data[f] ?? '';
        });
        if (data.buyer_id) loadTemplatesForBuyer(data.buyer_id);

        // Header Style / PO Number from the saved lines (POs show their current values)
        const lines = (data.styles || []).filter(l => l.po_id);
        lines.forEach(line => {
            const key = String(line.po_id);
            if (!PO_BY_ID[key]) {
                // PO no longer offered (e.g. cancelled): keep it selectable from the saved line
                const po = { po_id: line.po_id, po_number: line.po_number || line.order_no, allocation_number: line.allocation_number,
                             style_id: line.style_id, style_code: line.style_code, style_name: line.style_name,
                             buyer_id: data.buyer_id, buyer_name: data.buyer_name, factory_id: data.factory_id,
                             quantity: line.quantity, unit_price: line.unit_price, shipment_date: line.shipment_date,
                             currency_code: data.currency || 'USD', costing_ids: [] };
                PRODUCTION_ORDERS.push(po);
                PO_BY_ID[key] = po;
            }
            if (line.style_id && !$styleSel.find(`option[value="${line.style_id}"]`).length) {
                $styleSel.append(new Option(`${line.style_code || line.style_id} — ${line.style_name || ''}`, line.style_id));
            }
        });
        poSelectionOrder = lines.map(l => String(l.po_id));
        $styleSel.val([...new Set(lines.map(l => String(l.style_id)).filter(v => v && v !== 'null'))]);
        $poSel.val(poSelectionOrder);
        buildPoOptions();
        $poSel.val(poSelectionOrder).trigger('change.select2');
        $styleSel.trigger('change.select2');
        syncOrderLines();
        // Saved header values win over the PO defaults applied by syncOrderLines
        ['factory_id','buyer_id','allocation_no'].forEach(f => { if (data[f]) form[f].value = data[f]; });

        // Cost item lines
        const map = { fabric: data.fabrics, accessory: data.accessories,
                      wash: data.wash_costs, embl: data.embl_costs, other: data.other_costs };
        Object.entries(map).forEach(([t, list]) => {
            const tbody = document.querySelector(`#table-${t} tbody`);
            tbody.innerHTML = ''; counters[t] = 0;
            (list || []).forEach(item => addRow(t, item));
            if (!list || list.length === 0) addRow(t);
        });
        calcTotal();
        // Last: an approved or rejected sheet opens read-only
        applyStatus(data.status || 'draft', data);

        switchToTab('entry');
    } catch (e) {
        showToast('Could not open this costing sheet. Reload the page and try again.', 'danger');
    }
}

/* ── Delete ── */
const deleteModal = new bootstrap.Modal(document.getElementById('deleteModal'));
function deleteCosting(id, label) {
    deleteTargetId = id;
    document.getElementById('delete-sheet-label').textContent = label || `#${id}`;
    deleteModal.show();
}
document.getElementById('confirmDeleteBtn').addEventListener('click', async () => {
    const btn = document.getElementById('confirmDeleteBtn');
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Deleting…';
    btn.disabled = true;
    try {
        const r = await fetch(`${window.BASE_URL}/merchandising/bulk-costing/${deleteTargetId}`, { method: 'DELETE' });
        const d = await r.json();
        if (d.success) {
            showToast('Costing sheet deleted.', 'success');
            deleteModal.hide();
            setTimeout(() => location.reload(), 900);
        } else {
            throw new Error(d.message);
        }
    } catch (e) {
        showToast(e.message || 'Delete failed.', 'danger');
        btn.innerHTML = 'Delete sheet';
        btn.disabled = false;
    }
});

/* ── Save (Create / Update) ── */
document.getElementById('bulkCostingForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const id  = document.getElementById('current_id').value;
    const btn = document.getElementById('save-btn');
    const orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving…';
    btn.disabled  = true;

    const formData = new FormData(this);
    const payload  = {};
    formData.forEach((v, k) => {
        const p = k.split('[');
        if (p.length === 1) { payload[k] = v; return; }
        let cur = payload;
        for (let i = 0; i < p.length; i++) {
            let s = p[i].replace(']', '');
            if (i === p.length - 1) { cur[s] = v; }
            else {
                if (!cur[s]) cur[s] = isNaN(p[i+1].replace(']','')) ? {} : [];
                cur = cur[s];
            }
        }
    });

    try {
        const resp = await fetch(`${window.BASE_URL}/merchandising/bulk-costing${id ? '/'+id : ''}`, {
            method: id ? 'PUT' : 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        });
        const res = await resp.json();
        if (res.success) {
            showToast(id ? 'Changes saved.' : 'Costing sheet saved.', 'success');
            setTimeout(() => location.reload(), 900);
        } else {
            throw new Error(res.message || 'The sheet was not saved. Check the fields and try again.');
        }
    } catch (err) {
        showToast(err.message, 'danger');
        btn.innerHTML = orig;
        btn.disabled  = false;
    }
});


/* ── Trims Template Integration ── */
document.getElementById('buyer_id').addEventListener('change', function() {
    loadTemplatesForBuyer(this.value);
});

async function loadTemplatesForBuyer(buyerId) {
    const area = document.getElementById('template-loader-area');
    const select = document.getElementById('trims_template_id');

    if (!buyerId) {
        area.classList.add('d-none');
        area.classList.remove('d-flex');
        return;
    }

    try {
        const resp = await fetch(`${window.BASE_URL}/master_library/trims_costing_template/templates-by-buyer?buyer_id=${buyerId}`);
        const res = await resp.json();

        if (res.success && res.data.length > 0) {
            select.innerHTML = '<option value="">-- Load Trims Template --</option>';
            res.data.forEach(t => {
                select.innerHTML += `<option value="${t.template_id}">${t.template_name}</option>`;
            });
            area.classList.remove('d-none');
            area.classList.add('d-flex');
        } else {
            area.classList.add('d-none');
            area.classList.remove('d-flex');
        }
    } catch (e) {
        console.error('Template load error', e);
    }
}

async function applyTrimsTemplate() {
    const templateId = document.getElementById('trims_template_id').value;
    if (!templateId) {
        showToast('Please select a template first.', 'warning');
        return;
    }

    Swal.fire({
        title: 'Apply Trims Template?',
        text: 'This will add all items from the template to your accessories list. Existing items will remain.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#6366f1',
        confirmButtonText: 'Yes, Apply Now'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const resp = await fetch(`${window.BASE_URL}/master_library/trims_costing_template/show?id=${templateId}`);
                const res = await resp.json();

                if (res.success && res.data.items) {
                    res.data.items.forEach(item => {
                        addRow('accessory', {
                            description: item.trims_group + ': ' + item.item_name,
                            uom: item.uom,
                            consumption: item.consumption,
                            unit_price: item.unit_price,
                            quantity: 0
                        });
                    });
                    showToast(`${res.data.items.length} items applied from template!`, 'success');
                } else {
                    showToast('Template has no items or could not be loaded.', 'warning');
                }
            } catch (e) {
                showToast('Failed to load template items.', 'danger');
            }
        }
    });
}

/* ── Init ── */
$(document).ready(function() {
    $('.select2').select2({
        theme: 'bootstrap-5',
        width: '100%',
        dropdownParent: $('#entry-pane')
    });
    [$styleSel, $poSel].forEach($el => $el.select2({
        theme: 'bootstrap-5',
        width: '100%',
        placeholder: $el.data('placeholder'),
        closeOnSelect: false,
        allowClear: true,
        dropdownParent: $('#entry-pane')
    }));
});
resetForm();

// Deep links from other pages: ?edit={id} opens that sheet, ?new=1 opens a blank one
(function () {
    const params = new URLSearchParams(window.location.search);
    const editId = parseInt(params.get('edit'), 10);
    if (editId > 0) {
        setMode('entry');
        loadEdit(editId);
    } else if (params.has('new')) {
        setMode('entry');
        switchToTab('entry');
    }
})();
