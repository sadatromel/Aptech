// Script for app/Views/merchandising/bookings/form.twig
(function () {
    const table = document.getElementById('linesTable');
    if (!table) return;
    const body = table.querySelector('tbody');
    const template = document.getElementById('lineTemplate');
    let next = body.querySelectorAll('tr.line').length;

    const num = (el) => parseFloat(el && el.value) || 0;
    const fmt = (n, d) => n.toLocaleString(undefined, { minimumFractionDigits: d, maximumFractionDigits: d });

    // Required follows garments x consumption x (1 + wastage); the booked quantity
    // follows it until someone types their own
    function recalc(row) {
        const required = num(row.querySelector('.gmts')) * num(row.querySelector('.cons')) * (1 + num(row.querySelector('.wastage')) / 100);
        row.querySelector('.required').textContent = required ? fmt(required, 3) : '-';
        const booked = row.querySelector('.booked');
        if (!booked.dataset.touched) {
            booked.value = required ? Math.round(required * 1000) / 1000 : '';
        }
        const amount = num(booked) * num(row.querySelector('.price'));
        row.querySelector('.amount').textContent = fmt(amount, 2);
        total();
    }

    function total() {
        let sum = 0;
        body.querySelectorAll('tr.line').forEach(row => {
            if (row.querySelector('.pick').checked) {
                sum += num(row.querySelector('.booked')) * num(row.querySelector('.price'));
            }
        });
        document.getElementById('grandTotal').textContent = fmt(sum, 2);
    }

    function pick(row) {
        const on = row.querySelector('.pick').checked;
        row.classList.toggle('table-secondary', !on);
        row.classList.toggle('text-muted', !on);
        total();
    }

    body.addEventListener('input', (e) => {
        const row = e.target.closest('tr.line');
        if (!row) return;
        if (e.target.classList.contains('booked')) {
            e.target.dataset.touched = '1';
        }
        if (e.target.classList.contains('calc')) recalc(row);
    });
    body.addEventListener('change', (e) => {
        if (e.target.classList.contains('pick')) pick(e.target.closest('tr.line'));
    });
    body.addEventListener('click', (e) => {
        const btn = e.target.closest('.remove');
        if (!btn) return;
        btn.closest('tr.line').remove();
        total();
    });

    document.getElementById('addLine').addEventListener('click', () => {
        const html = template.innerHTML.replaceAll('__N__', String(next++));
        body.insertAdjacentHTML('beforeend', html);
        const none = document.getElementById('noLines');
        if (none) none.remove();
        const row = body.lastElementChild;
        recalc(row);
        row.querySelector('input[type="text"]').focus();
    });

    // Show the figures for the lines the page started with; a booked quantity
    // that differs from the calculated one counts as typed in
    body.querySelectorAll('tr.line').forEach(row => {
        const booked = row.querySelector('.booked');
        const required = num(row.querySelector('.gmts')) * num(row.querySelector('.cons')) * (1 + num(row.querySelector('.wastage')) / 100);
        if (booked.value !== '' && Math.abs(num(booked) - required) > 0.001) booked.dataset.touched = '1';
        recalc(row);
    });
})();
