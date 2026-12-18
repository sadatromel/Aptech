// Script for app/Views/master_library/trims_costing_template/edit.twig

let rowCount = pageData.itemCount;

function addRow() {
    const tbody = document.getElementById('itemsTableBody');
    const newRow = document.createElement('tr');
    newRow.className = 'item-row';

    newRow.innerHTML = document.getElementById('trimsItemRowTemplate').innerHTML.replace(/__ROW__/g, rowCount);

    tbody.appendChild(newRow);
    rowCount++;
}

function removeRow(button) {
    const tbody = document.getElementById('itemsTableBody');
    if (tbody.rows.length > 1) {
        button.closest('tr').remove();
        calculateGrandTotal();
    } else {
        Swal.fire({ icon: 'error', title: 'Action Denied', text: 'At least one item row must remain.' });
    }
}

function calculateRow(row) {
    const consumptionPerGarment = parseFloat(row.querySelector('.consumption-per-garment').value) || 0;
    const excessPercentage = parseFloat(row.querySelector('.excess-percentage').value) || 0;
    const purchaseRate = parseFloat(row.querySelector('.purchase-rate').value) || 0;

    const totalConsumption = consumptionPerGarment * (1 + (excessPercentage / 100));
    const amount = purchaseRate * totalConsumption;

    row.querySelector('.total-consumption').value = totalConsumption.toFixed(4);
    row.querySelector('.amount').value = amount.toFixed(2);

    calculateGrandTotal();
}

function calculateGrandTotal() {
    let grandTotal = 0;
    document.querySelectorAll('.amount').forEach(input => {
        grandTotal += parseFloat(input.value) || 0;
    });
    document.getElementById('grandTotal').innerText = grandTotal.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2});
}

// Event Listeners
document.addEventListener('DOMContentLoaded', function() {
    document.addEventListener('input', function(e) {
        if (e.target.classList.contains('consumption-per-garment') ||
            e.target.classList.contains('excess-percentage') ||
            e.target.classList.contains('purchase-rate')) {
            calculateRow(e.target.closest('tr'));
        }
    });

    calculateGrandTotal();

    document.getElementById('editTemplateForm').addEventListener('submit', function(e) {
        const templateName = document.getElementById('templateName').value;
        const buyer = document.getElementById('relatedBuyers').value;

        if (!templateName || !buyer) {
            e.preventDefault();
            Swal.fire({ icon: 'error', title: 'Incomplete Form', text: 'Please fill in all required fields.' });
        }
    });
});
