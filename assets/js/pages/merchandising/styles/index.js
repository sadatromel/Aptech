// Script for app/Views/merchandising/styles/index.twig

document.addEventListener('DOMContentLoaded', () => {
    const styleModalEl = document.getElementById('styleModal');
    const styleModal = styleModalEl ? bootstrap.Modal.getOrCreateInstance(styleModalEl) : null;
    const styleForm = document.getElementById('styleForm');
    const styleAlert = document.getElementById('styleAlert');
    const styleTitle = document.getElementById('styleModalTitle');
    const styleSubmitBtn = document.getElementById('styleSubmitBtn');
    const viewModalEl = document.getElementById('viewStyleModal');
    const viewModal = viewModalEl ? bootstrap.Modal.getOrCreateInstance(viewModalEl) : null;
    const styleDetails = document.getElementById('styleDetails');

    // Toast logic
    const toastEl = document.getElementById('systemToast');
    const systemToast = toastEl ? bootstrap.Toast.getOrCreateInstance(toastEl) : null;
    const toastBody = document.getElementById('systemToastBody');

    function showToast(message, type = 'success') {
        if (!toastEl || !systemToast) return;
        toastEl.className = `toast align-items-center text-white border-0 bg-${type}`;
        toastBody.textContent = message;
        systemToast.show();
    }

    // Check for session flash messages rendered as JS
    if (pageData.sessionSuccess) showToast(pageData.sessionSuccess, "success");
    if (pageData.sessionError) showToast(pageData.sessionError, "danger");

    function showAlert(box, message) {
        box.className = 'alert alert-danger';
        box.textContent = message;
        box.classList.remove('d-none');
    }

    function hideAlert(box) {
        box.classList.add('d-none');
    }

    const photoInput = document.getElementById('style_photo_input');
    const previewDiv = document.getElementById('modalPhotoPreview');
    const clearPhotoBtn = document.getElementById('clearPhotoBtn');
    let currentStylePhoto = null; // Track DB photo to revert to if needed

    // Live Photo Preview Logic
    photoInput.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                previewDiv.classList.remove('d-none');
                previewDiv.querySelector('img').src = e.target.result;
                clearPhotoBtn.classList.remove('d-none');
            }
            reader.readAsDataURL(file);
        } else {
            revertPhotoPreview();
        }
    });

    clearPhotoBtn.addEventListener('click', () => {
        photoInput.value = ''; // clear file input
        revertPhotoPreview();
    });

    function revertPhotoPreview() {
        if (currentStylePhoto) {
            previewDiv.classList.remove('d-none');
            previewDiv.querySelector('img').src = `${window.BASE_URL}/public/${currentStylePhoto}`;
            clearPhotoBtn.classList.add('d-none');
        } else {
            previewDiv.classList.add('d-none');
            previewDiv.querySelector('img').src = '';
            clearPhotoBtn.classList.add('d-none');
        }
    }

    function populateForm(style = null) {
        styleForm.reset();
        hideAlert(styleAlert);
        if (style) {
            styleTitle.textContent = 'Edit Style';
            styleSubmitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Update Style';
            styleForm.style_id.value = style.style_id;
            styleForm.style_code.value = style.style_code;
            styleForm.style_name.value = style.style_name;
            styleForm.article_number.value = style.article_number || '';
            styleForm.buyer_id.value = style.buyer_id || '';
            styleForm.season.value = style.season || '';
            styleForm.price.value = style.price || '';
            styleForm.category.value = style.category || '';
            styleForm.status.value = style.status || 'design';
            styleForm.style_description.value = style.style_description || '';
            styleForm.garment_type.value = style.garment_type || '';
            styleForm.description.value = style.description || '';

            currentStylePhoto = style.photo_path || null;
            revertPhotoPreview();
        } else {
            styleTitle.textContent = 'New Style';
            styleSubmitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save Style';
            styleForm.style_id.value = '';
            styleForm.status.value = 'design';
            currentStylePhoto = null;
            revertPhotoPreview();
        }
    }

    styleModalEl?.addEventListener('show.bs.modal', event => {
        const trigger = event.relatedTarget;
        if (trigger?.dataset.modalMode === 'create') {
            populateForm();
        } else {
            const style = JSON.parse(trigger.closest('tr').dataset.style);
            populateForm(style);
        }
    });

    document.querySelectorAll('[data-edit-style]').forEach(btn => {
        btn.addEventListener('click', () => {
            const style = JSON.parse(btn.closest('tr').dataset.style);
            populateForm(style);
            styleModal?.show();
        });
    });

    styleForm?.addEventListener('submit', async event => {
        event.preventDefault();
        hideAlert(styleAlert);

        const btn = styleSubmitBtn;
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing...';
        btn.disabled = true;

        const formData = new FormData(styleForm);
        const isEdit = Boolean(formData.get('style_id'));
        const endpoint = isEdit ? `${window.BASE_URL}/merchandising/styles/${formData.get('style_id')}` : window.BASE_URL + '/merchandising/styles';

        const method = 'POST';
        if (isEdit) formData.append('_method', 'PUT');

        try {
            const response = await fetch(endpoint, {
                method: method,
                body: formData
            });

            if (response.ok) {
                showToast(`Style ${isEdit ? 'updated' : 'created'} successfully!`, 'success');
                setTimeout(() => location.reload(), 800);
                styleModal?.hide();
                return;
            }

            let data;
            try { data = await response.json(); } catch(e) { data = {message: 'Server error: ' + response.statusText}; }
            throw data;
        } catch (error) {
            showAlert(styleAlert, error?.message || 'Unable to save style.');
            btn.innerHTML = originalHtml;
            btn.disabled = false;
        }
    });

    document.querySelectorAll('[data-view-style]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const style = JSON.parse(btn.closest('tr').dataset.style);
            try {
                const response = await fetch(`${window.BASE_URL}/merchandising/styles/${style.style_id}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!response.ok) throw new Error('Unable to load style');
                const { data } = await response.json();
                renderStyleDetails(data);
                viewModal?.show();
            } catch (error) {
                alert('Failed to load style details.');
            }
        });
    });

    function renderStyleDetails(style) {
        styleDetails.innerHTML = '';

        const photoContainer = document.getElementById('styleViewPhoto');
        if (style.photo_path) {
            photoContainer.innerHTML = `<img src="${window.BASE_URL}/public/${style.photo_path}" alt="Photo" class="img-fluid rounded shadow-sm border clickable-photo" style="max-height: 200px; object-fit: contain; cursor: pointer;" data-full-photo="${window.BASE_URL}/public/${style.photo_path}">`;
        } else {
            photoContainer.innerHTML = `<div class="rounded bg-light border d-flex align-items-center justify-content-center text-muted shadow-sm mx-auto" style="height: 150px; width: 100%;"><i class="fas fa-image fa-3x"></i></div>`;
        }

        const mapping = {
            'Style Code': style.style_code,
            'Style Name': style.style_name,
            'Article Number': style.article_number || '—',
            'Buyer': style.buyer_name || '—',
            'Season': style.season || '—',
            'Status': style.status,
            'Category': style.category || '—',
            'Garment Type': style.garment_type || '—',
            'Target Price': `$${Number(style.price || 0).toFixed(2)}`,
            'Description': style.style_description || '—'
        };
        Object.entries(mapping).forEach(([label, value]) => {
            styleDetails.insertAdjacentHTML('beforeend', `<dt class="col-sm-5 text-muted">${label}</dt><dd class="col-sm-7 fw-medium">${value}</dd>`);
        });
    }

    const deleteConfirmModalEl = document.getElementById('deleteConfirmModal');
    const deleteConfirmModal = deleteConfirmModalEl ? bootstrap.Modal.getOrCreateInstance(deleteConfirmModalEl) : null;
    let styleToDelete = null;

    document.querySelectorAll('[data-delete-style]').forEach(btn => {
        btn.addEventListener('click', () => {
            styleToDelete = JSON.parse(btn.closest('tr').dataset.style);
            document.getElementById('deleteStyleCode').textContent = styleToDelete.style_code;
            deleteConfirmModal?.show();
        });
    });

    document.getElementById('confirmDeleteBtn')?.addEventListener('click', async () => {
        if (!styleToDelete) return;
        const btn = document.getElementById('confirmDeleteBtn');
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Deleting...';
        btn.disabled = true;

        try {
            const response = await fetch(`${window.BASE_URL}/merchandising/styles/${styleToDelete.style_id}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ _method: 'DELETE' })
            });
            if (response.ok) {
                showToast('Style deleted successfully.', 'success');
                setTimeout(() => location.reload(), 1000);
                deleteConfirmModal?.hide();
            } else {
                throw new Error('Failed to delete style.');
            }
        } catch (error) {
            alert(error.message);
            btn.innerHTML = originalHtml;
            btn.disabled = false;
            deleteConfirmModal?.hide();
        }
    });

    document.getElementById('exportStylesCsv')?.addEventListener('click', () => {
        const rows = [['Style Code', 'Style Name', 'Article', 'Buyer', 'Season', 'Price', 'Status']];
        document.querySelectorAll('#stylesTable tbody tr').forEach(tr => {
            if (tr.querySelector('td[colspan]')) return;
            const style = JSON.parse(tr.dataset.style);
            rows.push([
                style.style_code,
                style.style_name,
                style.article_number || '',
                style.buyer_name || '',
                style.season || '',
                Number(style.price || 0).toFixed(2),
                style.status
            ]);
        });
        const csv = rows.map(r => r.map(col => `"${String(col).replace(/"/g, '""')}"`).join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'styles.csv';
        link.click();
    });

    const lightboxModalEl = document.getElementById('photoLightboxModal');
    const lightboxModal = lightboxModalEl ? bootstrap.Modal.getOrCreateInstance(lightboxModalEl) : null;
    const lightboxImage = document.getElementById('lightboxImage');

    document.addEventListener('click', event => {
        if (event.target.matches('[data-full-photo]')) {
            event.stopPropagation();
            if (lightboxImage && lightboxModal) {
                lightboxImage.src = event.target.dataset.fullPhoto;
                lightboxModal.show();
            }
        }
    });

    // Interactive Table Sorting
    const table = document.getElementById('stylesTable');
    const sortableHeaders = table.querySelectorAll('th.sortable');
    let currentSort = { column: null, direction: 'asc' };

    sortableHeaders.forEach(header => {
        header.addEventListener('click', () => {
            const column = header.dataset.sort;
            const body = table.querySelector('tbody');
            const emptyRow = document.getElementById('emptyStateRow');
            if (emptyRow) return;

            const rows = Array.from(body.querySelectorAll('tr'));

            if (currentSort.column === column) {
                currentSort.direction = currentSort.direction === 'asc' ? 'desc' : 'asc';
            } else {
                currentSort.column = column;
                currentSort.direction = 'asc';
            }

            // Update icons
            sortableHeaders.forEach(th => {
                const icon = th.querySelector('.sort-icon');
                if (th === header) {
                    icon.className = `fas fa-sort-${currentSort.direction === 'asc' ? 'up' : 'down'} ms-1 sort-icon text-primary`;
                } else {
                    icon.className = 'fas fa-sort text-muted ms-1 sort-icon';
                }
            });

            rows.sort((a, b) => {
                const dataA = JSON.parse(a.dataset.style);
                const dataB = JSON.parse(b.dataset.style);
                let valA, valB;

                switch (column) {
                    case 'code': valA = dataA.style_code; valB = dataB.style_code; break;
                    case 'buyer': valA = dataA.buyer_name || ''; valB = dataB.buyer_name || ''; break;
                    case 'season': valA = dataA.season || ''; valB = dataB.season || ''; break;
                    case 'price': valA = Number(dataA.price || 0); valB = Number(dataB.price || 0); break;
                    case 'status': valA = dataA.status; valB = dataB.status; break;
                    default: return 0;
                }

                if (typeof valA === 'string') valA = valA.toLowerCase();
                if (typeof valB === 'string') valB = valB.toLowerCase();

                if (valA < valB) return currentSort.direction === 'asc' ? -1 : 1;
                if (valA > valB) return currentSort.direction === 'asc' ? 1 : -1;
                return 0;
            });

            // Re-append rows
            rows.forEach(row => body.appendChild(row));
        });
    });

    // -------------------------------------------------------------
    // BULK UPLOAD FACILITY LOGIC
    // -------------------------------------------------------------
    const availableBuyers = pageData.buyers;
    const availableStatuses = pageData.statuses;

    // File Upload Dropzone
    const dropzoneBox = document.getElementById('dropzoneBox');
    const bulkFileInput = document.getElementById('bulkFileInput');
    const selectedFileNameDisplay = document.getElementById('selectedFileNameDisplay');
    const selectedFileName = document.getElementById('selectedFileName');
    const btnSubmitFileUpload = document.getElementById('btnSubmitFileUpload');
    const bulkUploadFileForm = document.getElementById('bulkUploadFileForm');
    const bulkFileResult = document.getElementById('bulkFileResult');

    if (dropzoneBox && bulkFileInput) {
        dropzoneBox.addEventListener('click', () => bulkFileInput.click());

        dropzoneBox.addEventListener('dragover', (e) => {
            e.preventDefault();
            dropzoneBox.classList.add('bg-primary-light', 'border-primary');
        });

        dropzoneBox.addEventListener('dragleave', () => {
            dropzoneBox.classList.remove('bg-primary-light', 'border-primary');
        });

        dropzoneBox.addEventListener('drop', (e) => {
            e.preventDefault();
            dropzoneBox.classList.remove('bg-primary-light', 'border-primary');
            if (e.dataTransfer.files.length) {
                bulkFileInput.files = e.dataTransfer.files;
                handleFileSelection();
            }
        });

        bulkFileInput.addEventListener('change', handleFileSelection);

        function handleFileSelection() {
            const file = bulkFileInput.files[0];
            if (file) {
                selectedFileName.textContent = file.name + ' (' + (file.size / 1024).toFixed(1) + ' KB)';
                selectedFileNameDisplay.classList.remove('d-none');
                btnSubmitFileUpload.disabled = false;
            } else {
                selectedFileNameDisplay.classList.add('d-none');
                btnSubmitFileUpload.disabled = true;
            }
        }
    }

    // Handle File Form Submit
    bulkUploadFileForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        if (!bulkFileInput.files.length) return;

        const originalBtnHtml = btnSubmitFileUpload.innerHTML;
        btnSubmitFileUpload.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Processing File...';
        btnSubmitFileUpload.disabled = true;
        bulkFileResult.className = 'alert alert-info d-block rounded-3';
        bulkFileResult.innerHTML = '<i class="fas fa-cog fa-spin me-2"></i>Parsing file and importing styles into database...';

        const formData = new FormData(bulkUploadFileForm);

        try {
            const response = await fetch(window.BASE_URL + '/merchandising/styles/bulk-upload', {
                method: 'POST',
                body: formData
            });

            const data = await response.json();

            if (response.ok && data.success) {
                let html = `<div class="d-flex align-items-center mb-2"><i class="fas fa-check-circle text-success fa-2x me-3"></i><div><h6 class="fw-bold mb-0">${data.message}</h6></div></div>`;

                if (data.errors && data.errors.length) {
                    html += '<hr><div class="small fw-bold text-dark mb-1">Warnings / Row Details:</div><ul class="small mb-0 ps-3 text-danger" style="max-height: 120px; overflow-y: auto;">';
                    data.errors.forEach(err => { html += `<li>${err}</li>`; });
                    html += '</ul>';
                }

                bulkFileResult.className = 'alert alert-success d-block rounded-3';
                bulkFileResult.innerHTML = html;

                showToast('Bulk import completed successfully!', 'success');
                setTimeout(() => location.reload(), 1500);

            } else {
                let errHtml = `<div class="fw-bold"><i class="fas fa-exclamation-triangle me-2"></i>${data.message || 'Import failed.'}</div>`;
                if (data.errors && data.errors.length) {
                    errHtml += '<ul class="small mb-0 mt-2 ps-3 text-danger">';
                    data.errors.forEach(err => { errHtml += `<li>${err}</li>`; });
                    errHtml += '</ul>';
                }
                bulkFileResult.className = 'alert alert-danger d-block rounded-3';
                bulkFileResult.innerHTML = errHtml;
                btnSubmitFileUpload.innerHTML = originalBtnHtml;
                btnSubmitFileUpload.disabled = false;
            }
        } catch (err) {
            bulkFileResult.className = 'alert alert-danger d-block rounded-3';
            bulkFileResult.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>Network or server error occurred during upload.';
            btnSubmitFileUpload.innerHTML = originalBtnHtml;
            btnSubmitFileUpload.disabled = false;
        }
    });

    // -------------------------------------------------------------
    // MANUAL MULTI-ROW BATCH GRID LOGIC
    // -------------------------------------------------------------
    const batchGridBody = document.getElementById('batchGridBody');
    const batchRowCountSpan = document.getElementById('batchRowCount');
    const btnAddBatchRow = document.getElementById('btnAddBatchRow');
    const btnAdd5BatchRows = document.getElementById('btnAdd5BatchRows');
    const btnClearBatchGrid = document.getElementById('btnClearBatchGrid');
    const btnSubmitBatchGrid = document.getElementById('btnSubmitBatchGrid');
    const batchGridResult = document.getElementById('batchGridResult');

    let batchRowCounter = 0;

    function updateBatchRowCount() {
        const rows = batchGridBody ? batchGridBody.querySelectorAll('tr').length : 0;
        if (batchRowCountSpan) batchRowCountSpan.textContent = rows;
    }

    function createBatchRow() {
        batchRowCounter++;
        const tr = document.createElement('tr');

        let buyerOptionsHtml = '<option value="">-- Select Buyer --</option>';
        availableBuyers.forEach(b => {
            buyerOptionsHtml += `<option value="${b.buyer_id}">${b.buyer_name}</option>`;
        });

        let statusOptionsHtml = '';
        availableStatuses.forEach(s => {
            statusOptionsHtml += `<option value="${s.value}" ${s.value === 'design' ? 'selected' : ''}>${s.label}</option>`;
        });

        tr.innerHTML = `
            <td class="text-center text-muted fw-bold row-index">${batchGridBody.querySelectorAll('tr').length + 1}</td>
            <td><input type="text" class="form-control form-control-sm style-code-input" placeholder="e.g. ST-2025-0${batchRowCounter}" required></td>
            <td><input type="text" class="form-control form-control-sm style-name-input" placeholder="Style Name" required></td>
            <td><input type="text" class="form-control form-control-sm article-input" placeholder="ART-000"></td>
            <td><select class="form-select form-select-sm buyer-select" required>${buyerOptionsHtml}</select></td>
            <td><input type="text" class="form-control form-control-sm season-input" placeholder="SS25"></td>
            <td><input type="text" class="form-control form-control-sm category-input" placeholder="Menswear"></td>
            <td><input type="text" class="form-control form-control-sm garment-type-input" placeholder="Jeans"></td>
            <td><input type="number" step="0.01" class="form-control form-control-sm price-input" placeholder="0.00"></td>
            <td><select class="form-select form-select-sm status-select">${statusOptionsHtml}</select></td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-link text-danger p-0 btn-remove-row" title="Remove Row"><i class="fas fa-times-circle"></i></button>
            </td>
        `;

        tr.querySelector('.btn-remove-row').addEventListener('click', () => {
            tr.remove();
            reindexBatchRows();
            updateBatchRowCount();
        });

        batchGridBody.appendChild(tr);
        updateBatchRowCount();
    }

    function reindexBatchRows() {
        if (!batchGridBody) return;
        batchGridBody.querySelectorAll('tr').forEach((tr, idx) => {
            tr.querySelector('.row-index').textContent = idx + 1;
        });
    }

    if (btnAddBatchRow) {
        btnAddBatchRow.addEventListener('click', () => createBatchRow());
    }

    if (btnAdd5BatchRows) {
        btnAdd5BatchRows.addEventListener('click', () => {
            for (let i = 0; i < 5; i++) createBatchRow();
        });
    }

    if (btnClearBatchGrid) {
        btnClearBatchGrid.addEventListener('click', () => {
            if (batchGridBody) batchGridBody.innerHTML = '';
            updateBatchRowCount();
            for (let i = 0; i < 3; i++) createBatchRow();
        });
    }

    // Initialize with 3 rows on start
    if (batchGridBody && batchGridBody.querySelectorAll('tr').length === 0) {
        for (let i = 0; i < 3; i++) createBatchRow();
    }

    // Submit Batch Grid
    btnSubmitBatchGrid?.addEventListener('click', async () => {
        const rows = batchGridBody.querySelectorAll('tr');
        if (!rows.length) {
            alert('Please add at least one style row.');
            return;
        }

        const stylesList = [];
        let isValid = true;

        rows.forEach((tr, idx) => {
            const styleCode = tr.querySelector('.style-code-input').value.trim();
            const styleName = tr.querySelector('.style-name-input').value.trim();
            const buyerId = tr.querySelector('.buyer-select').value;

            if (!styleCode || !styleName || !buyerId) {
                tr.classList.add('table-danger');
                isValid = false;
            } else {
                tr.classList.remove('table-danger');
                stylesList.push({
                    style_code: styleCode,
                    style_name: styleName,
                    article_number: tr.querySelector('.article-input').value.trim(),
                    buyer_id: buyerId,
                    season: tr.querySelector('.season-input').value.trim(),
                    category: tr.querySelector('.category-input').value.trim(),
                    garment_type: tr.querySelector('.garment-type-input').value.trim(),
                    price: tr.querySelector('.price-input').value,
                    status: tr.querySelector('.status-select').value
                });
            }
        });

        if (!isValid) {
            batchGridResult.className = 'alert alert-danger d-block rounded-3';
            batchGridResult.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>Please fill in all required fields (Style Code, Style Name, and Buyer) highlighted in red.';
            return;
        }

        const originalBtnHtml = btnSubmitBatchGrid.innerHTML;
        btnSubmitBatchGrid.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i>Saving Styles...';
        btnSubmitBatchGrid.disabled = true;
        batchGridResult.classList.add('d-none');

        const updateExisting = document.getElementById('updateExistingBatchCheck')?.checked || false;

        try {
            const response = await fetch(window.BASE_URL + '/merchandising/styles/bulk-store', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    styles: stylesList,
                    update_existing: updateExisting
                })
            });

            const data = await response.json();

            if (response.ok && data.success) {
                batchGridResult.className = 'alert alert-success d-block rounded-3';
                batchGridResult.innerHTML = `<i class="fas fa-check-circle me-2"></i>${data.message}`;
                showToast('Batch styles created successfully!', 'success');
                setTimeout(() => location.reload(), 1200);
            } else {
                let errHtml = `<div class="fw-bold"><i class="fas fa-exclamation-triangle me-2"></i>${data.message || 'Failed to store batch.'}</div>`;
                if (data.errors && data.errors.length) {
                    errHtml += '<ul class="small mb-0 mt-2 ps-3 text-danger">';
                    data.errors.forEach(err => { errHtml += `<li>${err}</li>`; });
                    errHtml += '</ul>';
                }
                batchGridResult.className = 'alert alert-danger d-block rounded-3';
                batchGridResult.innerHTML = errHtml;
                btnSubmitBatchGrid.innerHTML = originalBtnHtml;
                btnSubmitBatchGrid.disabled = false;
            }
        } catch (err) {
            batchGridResult.className = 'alert alert-danger d-block rounded-3';
            batchGridResult.innerHTML = '<i class="fas fa-exclamation-circle me-2"></i>Network or server error during batch save.';
            btnSubmitBatchGrid.innerHTML = originalBtnHtml;
            btnSubmitBatchGrid.disabled = false;
        }
    });
});
