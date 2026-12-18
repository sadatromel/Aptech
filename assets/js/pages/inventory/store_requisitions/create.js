// Script for app/Views/inventory/store_requisitions/create.twig

document.addEventListener('DOMContentLoaded', () => {
    addItemRow();
    if(typeof jQuery !== 'undefined' && $.fn.select2) {
        $('.select2').select2({ theme: 'bootstrap-5' });
    }
});

function addItemRow() {
    const template = document.getElementById('itemRowTemplate');
    const tbody = document.querySelector('#itemsTable tbody');
    const clone = template.content.cloneNode(true);
    tbody.appendChild(clone);

    // initialize select2 for the new row if it exists
    if(typeof jQuery !== 'undefined' && $.fn.select2) {
        const select = tbody.lastElementChild.querySelector('.item-select');
        $(select).select2({ theme: 'bootstrap-5' });
    }
}

function updateRow(selectElement) {
    const row = selectElement.closest('tr');
    const option = selectElement.options[selectElement.selectedIndex];
    const unitLabel = row.querySelector('.unit-label');

    if (option && option.dataset.uom) {
        unitLabel.textContent = option.dataset.uom;
    } else {
        unitLabel.textContent = '-';
    }
}

async function submitRequisition(e) {
    e.preventDefault();

    const form = e.target;
    const submitBtn = document.getElementById('submitBtn');

    // Gather items
    const items = [];
    let hasValidItems = false;

    document.querySelectorAll('#itemsTable tbody tr').forEach(row => {
        const sel = row.querySelector('.item-select');
        const itemId = sel ? sel.value : null;
        const qty = row.querySelector('.qty-input').value;
        const remarks = row.querySelector('.remarks-input').value;

        if (itemId && qty > 0) {
            items.push({
                item_id: itemId,
                quantity_requested: parseFloat(qty),
                remarks: remarks
            });
            hasValidItems = true;
        }
    });

    if (!hasValidItems) {
        alert('Please add at least one valid item with a quantity greater than zero.');
        return;
    }

    // Build payload
    const payload = {
        location_id: form.location_id.value,
        department_id: form.department_id.value,
        requisition_date: form.requisition_date.value,
        required_date: form.required_date.value,
        reference_no: form.reference_no.value,
        purpose: form.purpose.value,
        remarks: form.remarks.value,
        items: items
    };

    try {
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

        const response = await fetch(window.BASE_URL + '/store_requisition/create', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const result = await response.json();

        if (result.success) {
            window.location.href = window.BASE_URL + '/store_requisition';
        } else {
            alert('Error: ' + (result.message || 'Failed to save requisition'));
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bx bx-save me-1"></i> Save Requisition';
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An unexpected error occurred.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = '<i class="bx bx-save me-1"></i> Save Requisition';
    }
}
