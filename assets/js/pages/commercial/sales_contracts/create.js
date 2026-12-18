// Script for app/Views/commercial/sales_contracts/create.twig

document.addEventListener('DOMContentLoaded', () => {
    const fetchOrdersBtn = document.getElementById('fetchOrdersBtn');
    const allocationInput = document.getElementById('allocationSearchInput');
    const availableList = document.getElementById('availableOrdersList');
    const selectedList = document.getElementById('selectedOrdersList');
    const addBtn = document.getElementById('addSelectedToContractBtn');
    const selectAllAvailable = document.getElementById('selectAllAvailable');
    const totalOrdersCount = document.getElementById('totalOrdersCount');
    const totalAmountDisplay = document.getElementById('totalContractAmountDisplay');
    const totalAmountHidden = document.getElementById('total_amount_hidden');
    const itemsJsonInput = document.getElementById('items_json');
    const contractForm = document.getElementById('salesContractForm');

    let availableOrders = [];
    let selectedOrders = [];

    // Fetch Orders by Allocation
    fetchOrdersBtn.addEventListener('click', async () => {
        const allocation = allocationInput.value.trim();
        if (!allocation) {
            alert('Please enter an allocation number');
            return;
        }

        fetchOrdersBtn.disabled = true;
        fetchOrdersBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Loading...';

        try {
            const response = await fetch(`${window.BASE_URL}/commercial/sales-contracts/allocation/${allocation}`);
            availableOrders = await response.json();
            renderAvailable();
        } catch (error) {
            console.error('Error:', error);
            availableList.innerHTML = '<tr><td colspan="4" class="text-center text-danger">Error loading orders</td></tr>';
        } finally {
            fetchOrdersBtn.disabled = false;
            fetchOrdersBtn.innerHTML = '<i class="fas fa-sync-alt me-2"></i>Add Order Information';
        }
    });

    function renderAvailable() {
        if (availableOrders.length === 0) {
            availableList.innerHTML = '<tr><td colspan="4" class="text-center py-4">No orders found for this allocation</td></tr>';
            addBtn.disabled = true;
            return;
        }

        availableList.innerHTML = availableOrders.map(order => {
            const isSelected = selectedOrders.some(so => so.po_id === order.po_id);
            if (isSelected) return ''; // Don't show already selected

            const value = (parseFloat(order.unit_price) * parseInt(order.quantity_ordered)).toFixed(2);
            return `
                <tr>
                    <td><input type="checkbox" class="form-check-input order-check" data-id="${order.po_id}"></td>
                    <td>
                        <div class="fw-bold">${order.style_code}</div>
                        <small class="text-muted">${order.po_number}</small>
                    </td>
                    <td class="text-end">${order.quantity_ordered}</td>
                    <td class="text-end">$${value}</td>
                </tr>
            `;
        }).join('');

        // Filter out empty strings if all were selected
        if (availableList.innerHTML.trim() === '') {
            availableList.innerHTML = '<tr><td colspan="4" class="text-center py-4">All orders from this allocation are already added</td></tr>';
        }

        addBtn.disabled = false;
        attachCheckListeners();
    }

    function attachCheckListeners() {
        const checks = document.querySelectorAll('.order-check');
        checks.forEach(check => {
            check.addEventListener('change', () => {
                const anyChecked = Array.from(checks).some(c => c.checked);
                addBtn.disabled = !anyChecked;
            });
        });
    }

    selectAllAvailable.addEventListener('change', () => {
        document.querySelectorAll('.order-check').forEach(c => c.checked = selectAllAvailable.checked);
        addBtn.disabled = !selectAllAvailable.checked;
    });

    // Add Selected to Contract
    addBtn.addEventListener('click', () => {
        const checkedIds = Array.from(document.querySelectorAll('.order-check:checked')).map(c => c.dataset.id);
        const toAdd = availableOrders.filter(o => checkedIds.includes(o.po_id.toString()));

        selectedOrders = [...selectedOrders, ...toAdd];
        availableOrders = availableOrders.filter(o => !checkedIds.includes(o.po_id.toString()));

        selectAllAvailable.checked = false;
        renderAvailable();
        renderSelected();
        updateContractTotals();
    });

    function renderSelected() {
        if (selectedOrders.length === 0) {
            selectedList.innerHTML = `
                <tr class="empty-placeholder">
                    <td colspan="4" class="text-center py-5 text-muted">
                        <i class="fas fa-shopping-cart fa-2x mb-3 d-block opacity-25"></i>
                        No orders added to contract yet
                    </td>
                </tr>
            `;
            return;
        }

        selectedList.innerHTML = selectedOrders.map(order => {
            const value = (parseFloat(order.unit_price) * parseInt(order.quantity_ordered)).toFixed(2);
            return `
                <tr>
                    <td>
                        <div class="fw-bold text-primary">${order.style_code}</div>
                        <small class="text-muted">${order.po_number}</small>
                    </td>
                    <td class="text-end">${order.quantity_ordered}</td>
                    <td class="text-end fw-bold">$${value}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-link btn-sm text-danger p-0 remove-order" data-id="${order.po_id}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        }).join('');

        document.querySelectorAll('.remove-order').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = btn.dataset.id;
                selectedOrders = selectedOrders.filter(o => o.po_id.toString() !== id);
                renderSelected();
                updateContractTotals();
                renderAvailable();
            });
        });
    }

    function updateContractTotals() {
        const count = selectedOrders.length;
        const total = selectedOrders.reduce((sum, o) => sum + (parseFloat(o.unit_price) * parseInt(o.quantity_ordered)), 0);

        totalOrdersCount.textContent = count;
        totalAmountDisplay.textContent = `$${total.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2})}`;
        totalAmountHidden.value = total;
        itemsJsonInput.value = JSON.stringify(selectedOrders);
    }

    // Form Submission
    contractForm.addEventListener('submit', (e) => {
        if (selectedOrders.length === 0) {
            e.preventDefault();
            alert('Please add at least one order to the contract.');
        }
    });
});
