// Script for app/Views/merchandising/sample_production/index.twig

document.addEventListener('DOMContentLoaded', () => {
    // Core refs
    const trackingOffcanvasEl = document.getElementById('trackingOffcanvas');
    const trackingOffcanvas = trackingOffcanvasEl ? new bootstrap.Offcanvas(trackingOffcanvasEl) : null;

    const form          = document.getElementById('recordForm');
    const alertBox      = document.getElementById('alertBox');
    const formTitle     = document.getElementById('formTitle');
    const submitBtn     = document.getElementById('submitBtn');
    const recordIdInput = document.getElementById('recordId');

    // Selects
    const buyerSelect   = document.getElementById('buyerSelect');
    const styleSelect   = document.getElementById('styleSelect');
    const reqSelect     = document.getElementById('requisitionSelect');
    const reqHint       = document.getElementById('requisitionHint');

    const allStyleOptions = Array.from(styleSelect.options).slice(1);

    window.openNewTracking = function() {
        form.reset();
        recordIdInput.value = '';
        formTitle.innerHTML = '<i class="fas fa-file-signature me-2 text-primary"></i>Track Efficiency';
        submitBtn.innerHTML = '<i class="fas fa-save me-2"></i>Save Final Entry';
        alertBox.classList.add('d-none');
        resetStyleOptions();
        clearRequisitions();
        trackingOffcanvas.show();
    };

    function showAlert(msg, type = 'danger') {
        alertBox.className = `alert alert-${type} fw-bold small`;
        alertBox.textContent = msg;
        alertBox.classList.remove('d-none');
    }

    // Filter styles by buyer id mapping
    function resetStyleOptions(buyerId = '') {
        styleSelect.innerHTML = '<option value="">— Select Style —</option>';
        allStyleOptions.forEach(opt => {
            if (!buyerId || opt.dataset.buyer === String(buyerId)) {
                styleSelect.appendChild(opt.cloneNode(true));
            }
        });
    }

    buyerSelect.addEventListener('change', function () {
        resetStyleOptions(this.value);
        clearRequisitions();
        if (this.value) {
            loadRequisitions(this.value, '');
        }
    });

    styleSelect.addEventListener('change', function () {
        const buyerId = buyerSelect.value;
        clearRequisitions();
        if (this.value) {
            loadRequisitions(buyerId, this.value);
        }
    });

    function clearRequisitions() {
        reqSelect.innerHTML = '<option value="">— Unlinked / None —</option>';
        reqHint.textContent = 'Select Buyer and Style to view Requisitions.';
    }

    async function loadRequisitions(buyerId, styleId) {
        reqHint.textContent = 'Scanning database...';
        try {
            const url = `${BASE_URL}/merchandising/sample-production/requisitions?buyer_id=${buyerId}&style_id=${styleId}`;
            const res = await fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const items = await res.json();

            reqSelect.innerHTML = '<option value="">— Unlinked / None —</option>';
            if (items.length === 0) {
                reqHint.textContent = 'No Requisitions found for matching style.';
            } else {
                items.forEach(item => {
                    const opt = document.createElement('option');
                    opt.value = item.sample_id;
                    opt.textContent = `${item.requisition_no} (${item.sample_type ?? ''} – ${item.style_code ?? ''})`;
                    reqSelect.appendChild(opt);
                });
                reqHint.textContent = `Attached ${items.length} active Requisition links.`;
            }
        } catch (e) {
            reqHint.textContent = 'Network error loading requisitions.';
        }
    }

    // Edit Mode Hook
    document.querySelectorAll('[data-edit-record]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const rec = JSON.parse(btn.closest('tr').dataset.record);

            formTitle.innerHTML = '<i class="fas fa-edit me-2 text-primary"></i>Modify Entry';
            submitBtn.innerHTML = '<i class="fas fa-check me-2"></i>Update Entry Output';
            alertBox.classList.add('d-none');

            recordIdInput.value          = rec.id;
            form.tracking_date.value     = rec.tracking_date;
            form.target_qty.value        = rec.target_qty;
            form.actual_qty.value        = rec.actual_qty;

            buyerSelect.value = rec.buyer_id || '';
            resetStyleOptions(rec.buyer_id);
            styleSelect.value = rec.style_id || '';

            clearRequisitions();
            if (rec.buyer_id || rec.style_id) {
                await loadRequisitions(rec.buyer_id || '', rec.style_id || '');
            }
            reqSelect.value = rec.sample_id || '';

            trackingOffcanvas.show();
        });
    });

    // Delete Hook
    document.querySelectorAll('[data-delete-record]').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm('Permanently delete this tracking record?')) return;
            const rec = JSON.parse(btn.closest('tr').dataset.record);
            try {
                const response = await fetch(`${BASE_URL}/merchandising/sample-production/${rec.id}`, {
                    method: 'DELETE',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const res = await response.json();
                if (res.success) {
                    location.reload();
                } else {
                    throw new Error(res.message || 'Deletion failed');
                }
            } catch (e) {
                alert(e.message || 'Failed to delete record.');
            }
        });
    });

    // Save Form Logic
    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox.classList.add('d-none');

        const formData = new FormData(form);
        const data     = Object.fromEntries(formData.entries());
        const isEdit   = !!data.id;
        const endpoint = isEdit
            ? `${BASE_URL}/merchandising/sample-production/${data.id}`
            : `${BASE_URL}/merchandising/sample-production`;
        const method   = isEdit ? 'PUT' : 'POST';

        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Transmitting...';

        try {
            const res = await fetch(endpoint, {
                method,
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(data)
            });

            const result = await res.json();
            if (!res.ok) throw new Error(result.message || 'Failed to record entry.');

            if (result.success) {
                location.reload();
            } else {
                showAlert(result.message);
            }
        } catch (err) {
            showAlert(err.message);
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = isEdit
                ? '<i class="fas fa-check me-2"></i>Update Entry Output'
                : '<i class="fas fa-save me-2"></i>Save Final Entry';
        }
    });
});
