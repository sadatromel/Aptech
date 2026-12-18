// Script for app/Views/commercial/invoices/create.twig

let rowCount = 1;

function addRow() {
    const tbody = document.querySelector('#itemsTable tbody');
    const newRow = document.createElement('tr');
    newRow.innerHTML = `
        <td class="ps-4">
            <input type="text" name="items[${rowCount}][description]" class="form-control form-control-sm" required placeholder="Item description">
        </td>
        <td>
            <input type="number" name="items[${rowCount}][quantity]" class="form-control form-control-sm quantity" required min="1" step="0.01" onchange="calculate()">
        </td>
        <td>
            <input type="number" name="items[${rowCount}][unit_price]" class="form-control form-control-sm price" required min="0" step="0.01" onchange="calculate()">
        </td>
        <td class="text-end fw-bold px-3">
            <span class="row-total">0.00</span>
        </td>
        <td class="text-center pe-3">
            <button type="button" class="btn btn-link text-danger p-0" onclick="removeRow(this)">
                <i class="fas fa-trash"></i>
            </button>
        </td>
    `;
    tbody.appendChild(newRow);
    rowCount++;
    updateRemoveButtons();
}

function removeRow(btn) {
    btn.closest('tr').remove();
    calculate();
    updateRemoveButtons();
}

function updateRemoveButtons() {
    const buttons = document.querySelectorAll('#itemsTable tbody button');
    buttons.forEach(btn => btn.disabled = (buttons.length === 1));
}

function calculate() {
    let subtotal = 0;
    document.querySelectorAll('#itemsTable tbody tr').forEach(row => {
        const qty = parseFloat(row.querySelector('.quantity').value) || 0;
        const price = parseFloat(row.querySelector('.price').value) || 0;
        const total = qty * price;
        row.querySelector('.row-total').textContent = total.toFixed(2);
        subtotal += total;
    });

    const taxRate = parseFloat(document.querySelector('input[name="tax_rate"]').value) || 0;
    const discount = parseFloat(document.querySelector('input[name="discount"]').value) || 0;
    const taxAmount = (subtotal * taxRate) / 100;
    const grandTotal = subtotal + taxAmount - discount;

    document.querySelector('#subtotal').textContent = '$' + subtotal.toFixed(2);
    document.querySelector('#taxAmount').textContent = '$' + taxAmount.toFixed(2);
    document.querySelector('#grandTotal').textContent = '$' + grandTotal.toFixed(2);
}

document.querySelector('#invoiceForm').addEventListener('submit', async (e) => {
    e.preventDefault();

    const formData = new FormData(e.target);
    const data = {
        customer_id: formData.get('customer_id'),
        order_id: formData.get('order_id'),
        invoice_date: formData.get('invoice_date'),
        due_date: formData.get('due_date'),
        tax_rate: formData.get('tax_rate'),
        discount: formData.get('discount'),
        notes: formData.get('notes'),
        items: []
    };

    // Collect items from each row's own inputs (a removed row leaves a gap in the
    // items[n] numbering, so the row's position is not its index)
    document.querySelectorAll('#itemsTable tbody tr').forEach(row => {
        data.items.push({
            description: row.querySelector('input[name$="[description]"]').value,
            quantity: row.querySelector('input[name$="[quantity]"]').value,
            unit_price: row.querySelector('input[name$="[unit_price]"]').value
        });
    });

    try {
        const response = await fetch(window.BASE_URL + '/commercial/invoices', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();
        if (result.success) {
            window.location.href = window.BASE_URL + '/commercial/invoices/' + result.invoice_id;
        } else {
            alert(result.message || 'Failed to save invoice');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An unexpected error occurred');
    }
});

// Auto-fill customer if order is selected
document.querySelector('select[name="order_id"]').addEventListener('change', function() {
    const option = this.options[this.selectedIndex];
    if (option.value) {
        const customerId = option.dataset.customer;
        document.querySelector('select[name="customer_id"]').value = customerId;

        // Auto add row with order details if items table is empty or first row is empty
        const firstRowDesc = document.querySelector('input[name="items[0][description]"]');
        if (firstRowDesc && !firstRowDesc.value) {
            firstRowDesc.value = "Order #" + option.text.split('-')[0].trim();
            document.querySelector('input[name="items[0][quantity]"]').value = 1;
            document.querySelector('input[name="items[0][unit_price]"]').value = option.dataset.value;
            calculate();
        }
    }
});
