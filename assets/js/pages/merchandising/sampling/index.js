// Script for app/Views/merchandising/sampling/index.twig

document.addEventListener('DOMContentLoaded', () => {
    const sampleForm = document.getElementById('sampleForm');
    const sampleAlert = document.getElementById('sampleAlert');
    const formTitle = document.getElementById('formTitle');
    const sampleSubmitBtn = document.getElementById('sampleSubmitBtn');
    const btnResetForm = document.getElementById('btnResetForm');
    const requisitionOffcanvasEl = document.getElementById('requisitionOffcanvas');
    const requisitionOffcanvas = requisitionOffcanvasEl ? new bootstrap.Offcanvas(requisitionOffcanvasEl) : null;
    const btnNewRequisition = document.getElementById('btnNewRequisition');
    const btnAddSizeRow = document.getElementById('btnAddSizeRow');
    const sizeBreakdownBody = document.getElementById('sizeBreakdownBody');
    const totalQtyDisplay = document.getElementById('totalQtyDisplay');
            const quantityInput = document.getElementById('quantity');

    // --- TomSelect & Cascade Logic ---
    const buyerSelectEl = document.getElementById('buyer_id');
    const styleSelectEl = document.getElementById('style_id');

    // Save original style options
    const originalStyleOptions = Array.from(styleSelectEl.options).slice(1).map(opt => ({
        value: opt.value,
        text: opt.textContent,
        buyerId: opt.dataset.buyer
    }));

    let buyerTom = new TomSelect(buyerSelectEl, {
        create: false,
        sortField: { field: "text", direction: "asc" }
    });

    let styleTom = new TomSelect(styleSelectEl, {
        create: false,
        sortField: { field: "text", direction: "asc" },
        searchField: ['text']
    });

    buyerTom.on('change', function(value) {
        styleTom.clear();
        styleTom.clearOptions();

        originalStyleOptions.forEach(opt => {
            if (!value || opt.buyerId === value) {
                styleTom.addOption(opt);
            }
        });
        styleTom.refreshOptions(false);
    });

    const viewModalEl = document.getElementById('viewModal');
    const viewModal = viewModalEl ? bootstrap.Modal.getOrCreateInstance(viewModalEl) : null;

    function showAlert(message, type = 'danger') {
        sampleAlert.className = `alert alert-${type}`;
        sampleAlert.textContent = message;
        sampleAlert.classList.remove('d-none');
    }

    function hideAlert() {
        sampleAlert.classList.add('d-none');
    }

    function calculateTotalQty() {
        let total = 0;
        sizeBreakdownBody.querySelectorAll('.item-qty').forEach(input => {
            total += parseInt(input.value) || 0;
        });
        totalQtyDisplay.value = total;
        quantityInput.value = total;
    }

    function addSizeRow(size = '', qty = 1) {
        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td><input type="text" class="form-control form-control-sm" name="sizes[]" value="${size}" placeholder="Size" required></td>
            <td><input type="number" class="form-control form-control-sm item-qty" name="qtys[]" min="1" value="${qty}" required></td>
            <td class="text-end"><button type="button" class="btn btn-sm btn-link text-danger p-0 btn-remove-row"><i class="fas fa-times"></i></button></td>
        `;
        sizeBreakdownBody.appendChild(tr);

        tr.querySelector('.item-qty').addEventListener('input', calculateTotalQty);
        tr.querySelector('.btn-remove-row').addEventListener('click', () => {
            tr.remove();
            calculateTotalQty();
        });
        calculateTotalQty();
    }

    btnAddSizeRow.addEventListener('click', () => addSizeRow());

    // Initial row setup for new entries
    sizeBreakdownBody.querySelectorAll('.item-qty').forEach(input => {
        input.addEventListener('input', calculateTotalQty);
    });

    function resetForm() {
        sampleForm.reset();
        sampleForm.sample_id.value = '';
        buyerTom.setValue('', true);

        styleTom.clearOptions();
        originalStyleOptions.forEach(opt => styleTom.addOption(opt));
        styleTom.setValue('', true);
        styleTom.refreshOptions(false);
        sampleForm.shell_fabric_available.checked = false;
        sampleForm.pocketing_available.checked = false;
        sampleForm.lining_interlining_available.checked = false;
        sampleForm.sewing_accessories_available.checked = false;
        sampleForm.finishing_accessories_available.checked = false;
        sizeBreakdownBody.innerHTML = `
            <tr>
                <td><input type="text" class="form-control form-control-sm" name="sizes[]" placeholder="Size" required></td>
                <td><input type="number" class="form-control form-control-sm item-qty" name="qtys[]" min="1" value="1" required></td>
                <td></td>
            </tr>
        `;
        sizeBreakdownBody.querySelector('.item-qty').addEventListener('input', calculateTotalQty);
        calculateTotalQty();
        formTitle.innerHTML = '<i class="fas fa-plus-circle me-2 text-primary"></i>New Sample Requisition';
        sampleSubmitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save';
        btnResetForm.classList.add('d-none');
        hideAlert();
    }

    btnNewRequisition?.addEventListener('click', () => {
        resetForm();
        requisitionOffcanvas?.show();
    });

    btnResetForm?.addEventListener('click', resetForm);

    window.editSample = function(sampleId) {
        const row = document.querySelector(`tr[data-sample*='"sample_id":${sampleId}']`);
        if (!row) return;
        const sample = JSON.parse(row.dataset.sample);

        sampleForm.sample_id.value = sample.sample_id;

        // Find the style to determine buyer
        const styleOpt = originalStyleOptions.find(o => o.value == sample.style_id);
        if (styleOpt && styleOpt.buyerId) {
            buyerTom.setValue(styleOpt.buyerId, true); // true = silent (no event)

            // Repopulate styles silently
            styleTom.clearOptions();
            originalStyleOptions.forEach(opt => {
                if (opt.buyerId === styleOpt.buyerId) styleTom.addOption(opt);
            });
        } else {
            buyerTom.setValue('', true);
        }

        styleTom.setValue(sample.style_id, true);
        sampleForm.sample_type.value = sample.sample_type;
        sampleForm.status.value = sample.status;
        sampleForm.request_date.value = sample.request_date;
        sampleForm.due_date.value = sample.due_date;
        sampleForm.shell_fabric_available.checked = !!sample.shell_fabric_available;
        sampleForm.pocketing_available.checked = !!sample.pocketing_available;
        sampleForm.lining_interlining_available.checked = !!sample.lining_interlining_available;
        sampleForm.sewing_accessories_available.checked = !!sample.sewing_accessories_available;
        sampleForm.finishing_accessories_available.checked = !!sample.finishing_accessories_available;
        sampleForm.notes.value = sample.notes || '';

        // Render breakdown rows
        sizeBreakdownBody.innerHTML = '';
        if (sample.breakdown && sample.breakdown.length > 0) {
            sample.breakdown.forEach((item, index) => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td><input type="text" class="form-control form-control-sm" name="sizes[]" value="${item.size}" placeholder="Size" required></td>
                    <td><input type="number" class="form-control form-control-sm item-qty" name="qtys[]" min="1" value="${item.qty}" required></td>
                    <td class="text-end">
                        ${index > 0 ? `<button type="button" class="btn btn-sm btn-link text-danger p-0 btn-remove-row"><i class="fas fa-times"></i></button>` : ''}
                    </td>
                `;
                sizeBreakdownBody.appendChild(tr);
                tr.querySelector('.item-qty').addEventListener('input', calculateTotalQty);
                if (index > 0) {
                    tr.querySelector('.btn-remove-row').addEventListener('click', () => {
                        tr.remove();
                        calculateTotalQty();
                    });
                }
            });
        } else {
            addSizeRow(sample.sample_size, sample.quantity);
        }
        calculateTotalQty();

        formTitle.innerHTML = `<i class="fas fa-edit me-2 text-info"></i>Edit Requisition: ${sample.requisition_no}`;
        sampleSubmitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Update';
        btnResetForm.classList.remove('d-none');

        requisitionOffcanvas?.show();
        hideAlert();
    };

    window.viewSample = async function(sampleId) {
        try {
            const response = await fetch(`${BASE_URL}/merchandising/sampling/${sampleId}`);
            if (!response.ok) throw new Error('Unable to load sample');
            const { data } = await response.json();
            renderSampleDetails(data);
            viewModal?.show();
        } catch (error) {
            alert('Unable to load sample details.');
        }
    };

    function renderSampleDetails(sample) {
        const container = document.getElementById('viewDetails');
        const breakdownContainer = document.getElementById('viewSizeBreakdown');
        container.innerHTML = '';
        breakdownContainer.innerHTML = '';

        const meta = {
            'Req No.': sample.requisition_no || '—',
            'Style': `${sample.style_code || ''} • ${sample.style_name || ''}`,
            'Sample Type': sample.sample_type,
            'Status': (sample.status || '').replace('_', ' ').toUpperCase(),
            'Request Date': sample.request_date,
            'Due Date': sample.due_date,
            'Materials': `<span class="badge ${sample.shell_fabric_available ? 'bg-success' : 'bg-secondary'} me-1">Shell</span> <span class="badge ${sample.pocketing_available ? 'bg-success' : 'bg-secondary'} me-1">Pock.</span> <span class="badge ${sample.lining_interlining_available ? 'bg-success' : 'bg-secondary'} me-1">Lining</span> <span class="badge ${sample.sewing_accessories_available ? 'bg-success' : 'bg-secondary'} me-1">S.Acc</span> <span class="badge ${sample.finishing_accessories_available ? 'bg-success' : 'bg-secondary'}">F.Acc</span>`,
            'Total Qty': sample.quantity,
            'Notes': sample.notes || '—'
        };
        Object.entries(meta).forEach(([label, value]) => {
            container.insertAdjacentHTML('beforeend', `<dt class="col-4 small text-muted">${label}</dt><dd class="col-8 small">${value}</dd>`);
        });

        if (sample.breakdown && sample.breakdown.length > 0) {
            let tableHtml = `<table class="table table-sm table-bordered mt-2">
                <thead class="table-light"><tr><th class="small">Size</th><th class="small text-center">Qty</th></tr></thead>
                <tbody>`;
            sample.breakdown.forEach(item => {
                tableHtml += `<tr><td class="small">${item.size}</td><td class="small text-center">${item.qty}</td></tr>`;
            });
            tableHtml += `</tbody></table>`;
            breakdownContainer.innerHTML = tableHtml;
        } else {
            breakdownContainer.innerHTML = `<div class="alert alert-light border small text-center">No size breakdown available</div>`;
        }
    }

    sampleForm?.addEventListener('submit', async (event) => {
        event.preventDefault();
        hideAlert();

        const formData = new FormData(sampleForm);
        const payload = Object.fromEntries(formData.entries());

        // Extract size breakdown
        const sizes = formData.getAll('sizes[]');
        const qtys = formData.getAll('qtys[]');
        payload.size_breakdown = sizes.map((size, index) => ({
            size: size,
            qty: parseInt(qtys[index]) || 0
        })).filter(item => item.size.trim() !== '');

        const isEdit = Boolean(payload.sample_id);
        const endpoint = isEdit ? `${BASE_URL}/merchandising/sampling/${payload.sample_id}` : `${BASE_URL}/merchandising/sampling`;
        const method = isEdit ? 'PUT' : 'POST';

        sampleSubmitBtn.disabled = true;
        sampleSubmitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Saving...';

        try {
            const response = await fetch(endpoint, {
                method,
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            if (!response.ok) throw data;
            location.reload();
        } catch (error) {
            showAlert(error?.message || 'Unable to save sample.');
            sampleSubmitBtn.disabled = false;
            sampleSubmitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save';
        }
    });

    window.deleteSample = async function(sampleId) {
        const row = document.querySelector(`tr[data-sample*='"sample_id":${sampleId}']`);
        const sample = row ? JSON.parse(row.dataset.sample) : { style_code: 'this request' };

        if (!confirm(`Are you sure you want to delete the sample request for ${sample.style_code}?`)) return;

        try {
            const response = await fetch(`${BASE_URL}/merchandising/sampling/${sampleId}`, { method: 'DELETE' });
            if (response.ok) {
                location.reload();
            } else {
                throw new Error('Deletion failed');
            }
        } catch (error) {
            alert('Failed to delete sample requisition.');
        }
    };

    document.getElementById('exportSamplingCsv')?.addEventListener('click', () => {
        const rows = [['Req No', 'Style', 'Sample Type', 'Sample Size', 'Quantity', 'Request Date', 'Due Date', 'Status', 'Notes']];
        document.querySelectorAll('#samplingTable tbody tr').forEach(tr => {
            if (tr.querySelector('td[colspan]')) return;
            const sample = JSON.parse(tr.dataset.sample);
            rows.push([
                sample.requisition_no || '',
                `${sample.style_code} - ${sample.style_name}`,
                sample.sample_type,
                sample.sample_size || '',
                sample.quantity,
                sample.request_date,
                sample.due_date,
                sample.status,
                sample.notes || ''
            ]);
        });
        const csv = rows.map(r => r.map(col => `"${String(col).replace(/"/g, '""')}"`).join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = `sampling_export_${new Date().toISOString().split('T')[0]}.csv`;
        link.click();
    });
});
