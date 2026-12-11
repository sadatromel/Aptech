// Script for app/Views/merchandising/transfer/index.twig

let sourceSKUs = [];
let targetSKUs = [];

// Auto-select source PO if provided in URL
document.addEventListener('DOMContentLoaded', function() {
    const urlParams = new URLSearchParams(window.location.search);
    const sourcePOId = urlParams.get('source');
    if (sourcePOId) {
        document.getElementById('sourcePO').value = sourcePOId;
        loadSKUs('source');
    }
});

function loadSKUs(type) {
    const poId = document.getElementById(type + 'PO').value;
    const infoDiv = document.getElementById(type + 'POInfo');
    const skusDiv = document.getElementById(type + 'SKUs');

    if (!poId) {
        infoDiv.innerHTML = '';
        skusDiv.innerHTML = `
            <div class="text-center text-muted p-4">
                <i class="fas fa-inbox fa-3x mb-3"></i>
                <p>Select a ${type} PO to view quantities</p>
            </div>
        `;
        return;
    }

    const select = document.getElementById(type + 'PO');
    const selectedOption = select.options[select.selectedIndex];
    infoDiv.innerHTML = `${selectedOption.dataset.style} - ${selectedOption.dataset.buyer}`;

    fetch(`${window.BASE_URL}/merchandising/transfer/skus?po_id=${poId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (type === 'source') {
                    sourceSKUs = data.skus;
                    displaySourceSKUs(data.skus);
                } else {
                    targetSKUs = data.skus;
                    displayTargetSKUs(data.skus);
                }
            }
        })
        .catch(error => console.error('Error:', error));
}

function displaySourceSKUs(skus) {
    const container = document.getElementById('sourceSKUs');

    if (skus.length === 0) {
        container.innerHTML = '<p class="text-center text-muted">No SKUs found</p>';
        return;
    }

    // Group SKUs by color and inseam
    const grouped = {};
    skus.forEach(sku => {
        const key = `${sku.color}_${sku.inseam}`;
        if (!grouped[key]) {
            grouped[key] = { color: sku.color, inseam: sku.inseam, sizes: {} };
        }
        grouped[key].sizes[sku.size] = sku;
    });

    let html = '<table class="table table-sm sku-grid"><thead><tr><th>Color / Inseam</th>';

    // Get all unique sizes
    const allSizes = [...new Set(skus.map(s => s.size))].sort();
    allSizes.forEach(size => {
        html += `<th>${size}</th>`;
    });
    html += '</tr></thead><tbody>';

    Object.values(grouped).forEach(group => {
        html += `<tr>
            <td>
                <strong>${group.color}</strong><br>
                <small class="text-muted">${group.inseam}</small>
            </td>`;

        allSizes.forEach(size => {
            const sku = group.sizes[size];
            if (sku) {
                html += `<td>
                    <div class="quantity-info">Available: ${sku.quantity_ordered}</div>
                    <input type="number"
                        class="form-control form-control-sm transfer-input"
                        name="transfer_items[${sku.line_id}]"
                        min="0"
                        max="${sku.quantity_ordered}"
                        placeholder="0"
                        onchange="updateTransferTotal()">
                </td>`;
            } else {
                html += '<td>-</td>';
            }
        });

        html += '</tr>';
    });

    html += '</tbody></table>';
    container.innerHTML = html;
}

function displayTargetSKUs(skus) {
    const container = document.getElementById('targetSKUs');

    if (skus.length === 0) {
        container.innerHTML = '<p class="text-center text-muted">No SKUs found</p>';
        return;
    }

    // Group SKUs by color and inseam
    const grouped = {};
    skus.forEach(sku => {
        const key = `${sku.color}_${sku.inseam}`;
        if (!grouped[key]) {
            grouped[key] = { color: sku.color, inseam: sku.inseam, sizes: {} };
        }
        grouped[key].sizes[sku.size] = sku;
    });

    let html = '<table class="table table-sm sku-grid"><thead><tr><th>Color / Inseam</th>';

    // Get all unique sizes
    const allSizes = [...new Set(skus.map(s => s.size))].sort();
    allSizes.forEach(size => {
        html += `<th>${size}</th>`;
    });
    html += '</tr></thead><tbody>';

    Object.values(grouped).forEach(group => {
        html += `<tr>
            <td>
                <strong>${group.color}</strong><br>
                <small class="text-muted">${group.inseam}</small>
            </td>`;

        allSizes.forEach(size => {
            const sku = group.sizes[size];
            if (sku) {
                html += `<td>
                    <div class="badge bg-success">Current: ${sku.quantity_ordered}</div>
                </td>`;
            } else {
                html += '<td>-</td>';
            }
        });

        html += '</tr>';
    });

    html += '</tbody></table>';
    container.innerHTML = html;
}

function updateTransferTotal() {
    const inputs = document.querySelectorAll('input[name^="transfer_items"]');
    let total = 0;

    inputs.forEach(input => {
        total += parseInt(input.value || 0);
    });

    document.getElementById('totalTransferQty').textContent = total;
}

function validateTransfer() {
    const sourcePO = document.getElementById('sourcePO').value;
    const targetPO = document.getElementById('targetPO').value;

    if (sourcePO === targetPO) {
        alert('Source and Target PO cannot be the same!');
        return false;
    }

    const totalTransfer = parseInt(document.getElementById('totalTransferQty').textContent);
    if (totalTransfer === 0) {
        alert('Please enter quantities to transfer!');
        return false;
    }

    return confirm(`Are you sure you want to transfer ${totalTransfer} items?`);
}

// Handle form submission with AJAX
document.getElementById('transferForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());

    // Parse transfer_items
    data.transfer_items = {};
    for (let [key, value] of formData.entries()) {
        if (key.startsWith('transfer_items[')) {
            const lineId = key.match(/\d+/)[0];
            data.transfer_items[lineId] = parseInt(value);
        }
    }

    fetch(window.BASE_URL + '/merchandising/transfer', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(result => {
        if (result.success) {
            window.location.reload();
        } else {
            alert(result.error || 'Transfer failed');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred during transfer');
    });
});
