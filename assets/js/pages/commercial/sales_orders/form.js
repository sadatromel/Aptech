// Sales order form (app/Views/commercial/sales_orders/create.twig): add / remove
// lines, live line and order totals, quotation and customer helpers. The
// server works out the totals again (SalesOrderService); these are a preview.
(function () {
    const form = document.getElementById('soForm');
    if (!form) return;
    const body = form.querySelector('#soLines tbody');

    const num = v => { const n = parseFloat(v); return Number.isFinite(n) ? n : 0; };
    const field = (row, name) => row.querySelector(`[name$="[${name}]"]`);

    function renumber() {
        body.querySelectorAll('tr.so-line').forEach((row, i) => {
            // (no attribute selector with "[" in it: not every selector engine reads it)
            row.querySelectorAll('input, select, textarea').forEach(input => {
                if (/^lines\[\d+\]/.test(input.name)) {
                    input.name = input.name.replace(/^lines\[\d+\]/, `lines[${i}]`);
                }
            });
        });
    }

    function recalc() {
        let qty = 0, total = 0;
        body.querySelectorAll('tr.so-line').forEach(row => {
            const q = num(field(row, 'quantity').value);
            const p = num(field(row, 'unit_price').value);
            const d = Math.min(100, Math.max(0, num(field(row, 'discount_percent').value)));
            const gross = q * p;
            const line = Math.round((gross - Math.round(gross * d) / 100) * 100) / 100;
            row.querySelector('.line-total').textContent = line.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            qty += q;
            total += line;
        });
        document.getElementById('soQty').textContent = qty.toLocaleString();
        document.getElementById('soTotal').textContent = total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        document.getElementById('soCurrency').textContent = document.getElementById('so_currency')?.value || '';
    }

    document.getElementById('soAddLine').addEventListener('click', () => {
        const first = body.querySelector('tr.so-line');
        const row = first.cloneNode(true);
        row.querySelectorAll('input').forEach(i => { i.value = ''; });
        body.appendChild(row);
        renumber();
        recalc();
        field(row, 'style_no').focus();
    });

    body.addEventListener('click', e => {
        const btn = e.target.closest('.so-remove');
        if (!btn) return;
        const rows = body.querySelectorAll('tr.so-line');
        const row = btn.closest('tr');
        if (rows.length === 1) {
            row.querySelectorAll('input').forEach(i => { i.value = ''; });
        } else {
            row.remove();
        }
        renumber();
        recalc();
    });

    body.addEventListener('input', recalc);
    document.getElementById('so_currency')?.addEventListener('change', recalc);

    // A new order from a quotation: reload the form filled from it
    const quotation = document.getElementById('quotation_id');
    const customer = document.getElementById('customer_id');
    quotation?.addEventListener('change', () => {
        const opt = quotation.selectedOptions[0];
        if (quotation.dataset.reload && quotation.value) {
            window.location.href = quotation.dataset.reload + encodeURIComponent(quotation.value);
        } else if (opt && opt.dataset.customer) {
            customer.value = opt.dataset.customer;
        }
    });

    // The customer's address as the shipping address when none is entered
    customer?.addEventListener('change', () => {
        const ship = document.getElementById('shipping_address');
        const address = customer.selectedOptions[0]?.dataset.address || '';
        if (ship && !ship.value.trim()) ship.value = address;
    });

    recalc();
})();
