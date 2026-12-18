// Script for app/Views/inventory/stock/index.twig

(function() {
    const stockForm = document.getElementById('stockForm');
    const stockAlert = document.getElementById('stockAlert');
    const adjustForm = document.getElementById('adjustForm');
    const adjustAlert = document.getElementById('adjustAlert');
    const adjustModalEl = document.getElementById('adjustModal');
    const adjustModal = adjustModalEl ? bootstrap.Modal.getOrCreateInstance(adjustModalEl) : null;

    stockForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        stockAlert.classList.add('d-none');
        const formData = new FormData(stockForm);
        const payload = Object.fromEntries(formData.entries());

        try {
            const response = await fetch(window.BASE_URL + '/inventory/stock', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            if (!response.ok) throw data;
            location.reload();
        } catch (error) {
            stockAlert.className = 'alert alert-danger';
            stockAlert.textContent = error?.message || 'Failed to add stock record.';
            stockAlert.classList.remove('d-none');
        }
    });

    document.querySelectorAll('[data-adjust-stock]').forEach(btn => {
        btn.addEventListener('click', () => {
            const stock = JSON.parse(btn.getAttribute('data-stock'));
            adjustForm.stock_id.value = stock.stock_id;
            document.getElementById('adjustItemName').textContent = stock.item_name;
            document.getElementById('adjustWarehouse').textContent = `${stock.warehouse_name} (${stock.warehouse_code})`;
            document.getElementById('currentQuantity').value = `${stock.quantity_on_hand} ${stock.uom}`;
            adjustForm.quantity_on_hand.value = stock.quantity_on_hand;
            adjustForm.reorder_level.value = stock.reorder_level;
            adjustForm.max_level.value = stock.max_level;
            adjustAlert.classList.add('d-none');
            adjustModal?.show();
        });
    });

    adjustForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        adjustAlert.classList.add('d-none');
        const formData = new FormData(adjustForm);
        const payload = Object.fromEntries(formData.entries());
        const stockId = payload.stock_id;
        delete payload.stock_id;

        try {
            const response = await fetch(`${window.BASE_URL}/inventory/stock/${stockId}/adjust`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            if (!response.ok) throw data;
            location.reload();
        } catch (error) {
            adjustAlert.className = 'alert alert-danger';
            adjustAlert.textContent = error?.message || 'Failed to adjust stock.';
            adjustAlert.classList.remove('d-none');
        }
    });

    document.querySelectorAll('[data-delete-stock]').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm('Delete this stock record?')) return;
            const response = await fetch(`${window.BASE_URL}/inventory/stock/${btn.dataset.stockId}`, { method: 'DELETE' });
            if (response.ok) {
                location.reload();
            } else {
                alert('Failed to delete stock record.');
            }
        });
    });
})();
