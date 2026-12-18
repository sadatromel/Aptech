// Line balancing calculator (Production › Line Planning).
// Each operation produces operators x 60 / SMV pieces an hour; the slowest
// one (the bottleneck) sets the line's output. Balance efficiency =
// total SMV / (bottleneck cycle time x total operators).

(function () {
    var body = document.querySelector('#lbTable tbody');
    if (!body) {
        return;
    }
    var result = document.getElementById('lbResult');
    var hours = document.getElementById('lbHours');

    function addRow(name, smv, ops) {
        var tr = document.createElement('tr');
        tr.innerHTML =
            '<td><input type="text" class="form-control form-control-sm lb-name" maxlength="80" placeholder="e.g. Attach back pocket"></td>' +
            '<td><input type="number" class="form-control form-control-sm lb-smv" min="0.01" step="0.01"></td>' +
            '<td><input type="number" class="form-control form-control-sm lb-ops" min="1" step="1"></td>' +
            '<td class="text-end lb-rate">-</td>' +
            '<td class="text-end"><button type="button" class="btn btn-sm btn-outline-danger lb-del" title="Remove">&times;</button></td>';
        tr.querySelector('.lb-name').value = name || '';
        tr.querySelector('.lb-smv').value = smv || '';
        tr.querySelector('.lb-ops').value = ops || 1;
        body.appendChild(tr);
        update();
    }

    function update() {
        var rows = Array.prototype.slice.call(body.querySelectorAll('tr'));
        var totalSmv = 0, totalOps = 0, bottleneck = null;
        rows.forEach(function (tr) {
            var smv = parseFloat(tr.querySelector('.lb-smv').value);
            var ops = parseInt(tr.querySelector('.lb-ops').value, 10);
            var cell = tr.querySelector('.lb-rate');
            tr.classList.remove('table-danger');
            if (!(smv > 0) || !(ops > 0)) {
                cell.textContent = '-';
                return;
            }
            var rate = ops * 60 / smv;
            cell.textContent = rate.toFixed(1);
            totalSmv += smv;
            totalOps += ops;
            if (bottleneck === null || rate < bottleneck.rate) {
                bottleneck = { rate: rate, row: tr, name: tr.querySelector('.lb-name').value || 'Unnamed operation', cycle: smv / ops };
            }
        });
        if (bottleneck === null) {
            result.className = 'alert alert-info mb-0';
            result.textContent = 'Add operations to see the bottleneck.';
            return;
        }
        bottleneck.row.classList.add('table-danger');
        var perDay = bottleneck.rate * (parseFloat(hours.value) || 0);
        var efficiency = totalSmv / (bottleneck.cycle * totalOps) * 100;
        result.className = 'alert ' + (efficiency >= 85 ? 'alert-success' : 'alert-warning') + ' mb-0';
        result.innerHTML = '';
        [
            'Bottleneck: ' + bottleneck.name + ' (' + bottleneck.rate.toFixed(1) + ' pcs/hour).',
            'Line output: ' + Math.floor(bottleneck.rate) + ' pcs/hour, ' + Math.floor(perDay).toLocaleString() + ' pcs/day.',
            'Total SMV ' + totalSmv.toFixed(2) + ' min with ' + totalOps + ' operators; balance efficiency ' + efficiency.toFixed(1) + '%.'
        ].forEach(function (text) {
            var div = document.createElement('div');
            div.textContent = text;
            result.appendChild(div);
        });
    }

    body.addEventListener('input', update);
    hours.addEventListener('input', update);
    body.addEventListener('click', function (e) {
        if (e.target.closest('.lb-del')) {
            e.target.closest('tr').remove();
            update();
        }
    });
    document.getElementById('lbAdd').addEventListener('click', function () { addRow('', '', 1); });
    addRow('', '', 1);
})();
