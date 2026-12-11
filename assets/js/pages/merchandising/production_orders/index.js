// Script for app/Views/merchandising/production_orders/index.twig

document.addEventListener('DOMContentLoaded', () => {
    const BASE_URL = window.BASE_URL;

    // Tab Elements
    const listTabBtn = new bootstrap.Tab(document.getElementById('list-tab-btn'));
    const formTabBtn = new bootstrap.Tab(document.getElementById('form-tab-btn'));
    const formTabBtnEl = document.getElementById('form-tab-btn');
    const listTabBtnEl = document.getElementById('list-tab-btn');

    const statusModalEl = document.getElementById('statusModal');
    const statusModal = statusModalEl ? bootstrap.Modal.getOrCreateInstance(statusModalEl) : null;
    const viewModalEl = document.getElementById('viewModal');
    const viewModal = viewModalEl ? bootstrap.Modal.getOrCreateInstance(viewModalEl) : null;

    const poForm = document.getElementById('poForm');
    const poAlert = document.getElementById('poAlert');
    const formTabTitle = document.getElementById('formTabTitle');
    const poSubmitBtn = document.getElementById('poSubmitBtn');
    const cancelFormBtn = document.getElementById('cancelFormBtn');
    const deleteConfirmModalEl = document.getElementById('deleteConfirmModal');
    const deleteConfirmModal = deleteConfirmModalEl ? bootstrap.Modal.getOrCreateInstance(deleteConfirmModalEl) : null;
    let poToDelete = null;

    const lineItemsList = document.getElementById('lineItemsList');
    const lineItemsHeader = document.getElementById('lineItemsHeader');
    const lineItemsFooterInput = document.getElementById('lineItemsFooterInput');
    const statusForm = document.getElementById('statusForm');
    const statusAlert = document.getElementById('statusAlert');
    const currencySelect = document.getElementById('currencySelect');
    const conversionRateInput = document.getElementById('conversionRateInput');

    let lineItemCounter = 0;
    let currentStyleSizes = []; // Store fetched sizes for the selected style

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

    // Event listener for currency change to auto-fill conversion rate
    if (currencySelect && conversionRateInput) {
        currencySelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const rate = selectedOption ? selectedOption.getAttribute('data-rate') : '';
            if(rate) {
                conversionRateInput.value = rate;
            } else {
                conversionRateInput.value = '';
            }
            updateTotals(); // Recalculate converted amount when rate changes
        });
        conversionRateInput.addEventListener('input', updateTotals);
    }

    function showAlert(box, message) {
        box.className = 'alert alert-danger';
        box.textContent = message;
        box.classList.remove('d-none');
    }

    function hideAlert(box) {
        box.classList.add('d-none');
    }

    function switchToListTab() {
         listTabBtn.show();
         formTabTitle.textContent = 'New Production Order';
         formTabBtnEl.innerHTML = '<i class="fas fa-plus me-2"></i>New Production Order';
         formTabBtnEl.classList.remove('active');
         listTabBtnEl.classList.add('active');
    }

    function switchToFormTab(isEdit = false) {
         formTabBtn.show();
         formTabTitle.textContent = isEdit ? 'Edit Production Order' : 'New Production Order';
         formTabBtnEl.innerHTML = isEdit ? '<i class="fas fa-edit me-2"></i>Edit Production Order' : '<i class="fas fa-plus me-2"></i>New Production Order';
         formTabBtnEl.classList.add('active');
         listTabBtnEl.classList.remove('active');
    }

    if(cancelFormBtn) {
        cancelFormBtn.addEventListener('click', () => {
            switchToListTab();
        });
    }

    // Reset form when clicking "New Production Order" tab manually
    formTabBtnEl.addEventListener('click', () => {
         if (formTabBtnEl.textContent.includes('New Production Order')) {
             populatePOForm(null);
         }
    });

    async function fetchStyleSizes(styleId, addDefaultRow = true) {
        if (!styleId) {
            currentStyleSizes = [];
            updateMatrixColumns([], addDefaultRow);
            return;
        }
        try {
            const response = await fetch(`${BASE_URL}/merchandising/production-orders/style-details/${styleId}`);
            const data = await response.json();

            const sizeRangeInput = document.getElementById('sizeRangeInput');
            const sizeRangeId = document.getElementById('sizeRangeId');
            const sizeDetailsInput = document.getElementById('sizeDetailsInput');

            if (data.range_id) {
                if (sizeRangeInput) {
                    sizeRangeInput.value = data.range_name || '';
                    sizeRangeId.value = data.range_id;
                    if (data.sizes && Array.isArray(data.sizes)) {
                        sizeDetailsInput.readOnly = true;
                        updateMatrixColumns(data.sizes, addDefaultRow);
                    }
                }
            } else {
                if (sizeRangeInput) {
                    sizeRangeInput.value = '';
                    sizeRangeId.value = '';
                    sizeDetailsInput.value = '';
                    sizeDetailsInput.readOnly = false;
                    updateMatrixColumns([], addDefaultRow);
                }
            }
        } catch (error) {
            console.error('Error fetching style sizes:', error);
            currentStyleSizes = [];
            updateMatrixColumns([], addDefaultRow);
        }
    }

    function updateTotals() {
        let sizeTotals = {};
        let qty = 0;
        let val = 0;
        const rows = lineItemsList.querySelectorAll('.line-item-row');
        rows.forEach(row => {
            const price = Math.max(0, parseFloat(row.querySelector('[name$="[unit_price]"]').value) || 0);

            const qtyInputs = row.querySelectorAll('.qty-input');
            let rowQty = 0;
            qtyInputs.forEach(input => {
                const inputVal = Math.max(0, parseFloat(input.value) || 0);
                rowQty += inputVal;
                if (input.dataset.size) {
                    sizeTotals[input.dataset.size] = (sizeTotals[input.dataset.size] || 0) + inputVal;
                }
            });

            const rowTotalEl = row.querySelector('.row-total-qty');
            if (rowTotalEl) rowTotalEl.textContent = rowQty;

            qty += rowQty;
            val += rowQty * price;
        });

        let symbol = '$';
        if(currencySelect && currencySelect.selectedIndex > 0) {
             symbol = currencySelect.options[currencySelect.selectedIndex].getAttribute('data-symbol') || '$';
        }

        let enteredPrices = [];
        rows.forEach(row => {
            const pInput = row.querySelector('[name$="[unit_price]"]');
            const p = pInput ? parseFloat(pInput.value) : 0;
            if (!isNaN(p) && p > 0) {
                enteredPrices.push(p);
            }
        });
        const avgPrice = qty > 0
            ? (val / qty)
            : (enteredPrices.length > 0 ? (enteredPrices.reduce((a, b) => a + b, 0) / enteredPrices.length) : 0);

        let convertedValHtml = '';
        let avgConvertedHtml = '';
        if (conversionRateInput && conversionRateInput.value && !isNaN(parseFloat(conversionRateInput.value))) {
            const rate = parseFloat(conversionRateInput.value);
            const convertedVal = val * rate;
            const convertedAvg = avgPrice * rate;

            convertedValHtml = `<div class="small text-muted mt-1" style="font-size:0.75rem">(Conv: $${convertedVal.toFixed(2)})</div>`;
            avgConvertedHtml = `<div class="small text-muted mt-1" style="font-size:0.75rem">(Conv: $${convertedAvg.toFixed(2)})</div>`;
        }

        // Update Quick Summary Badges
        const quickTotalQty = document.getElementById('quickTotalQty');
        const quickAvgPrice = document.getElementById('quickAvgPrice');
        const quickTotalVal = document.getElementById('quickTotalVal');
        if (quickTotalQty) quickTotalQty.textContent = qty > 0 ? qty.toLocaleString() : '0';
        if (quickAvgPrice) quickAvgPrice.textContent = avgPrice > 0 ? symbol + avgPrice.toFixed(2) : symbol + '0.00';
        if (quickTotalVal) quickTotalVal.textContent = val > 0 ? symbol + val.toFixed(2) : symbol + '0.00';

        let footerHtml = '';
        if (currentStyleSizes && currentStyleSizes.length > 0) {
            footerHtml += `
            <tr>
                <td colspan="3" class="text-end align-middle pe-3 fw-bold">Totals:</td>
                <td class="p-2"><div class="d-flex gap-2 justify-content-center">`;
            currentStyleSizes.forEach(size => {
                const sizeTotal = sizeTotals[size] || 0;
                footerHtml += `
                    <div class="text-center" style="flex: 1; min-width: 50px;">
                        <span class="fs-6 fw-bold text-dark">${sizeTotal > 0 ? sizeTotal : ''}</span>
                    </div>`;
            });
            footerHtml += `</div></td>
                <td class="text-center align-middle fw-bold fs-6 text-dark">${qty > 0 ? qty : '—'}</td>
                <td class="text-center align-middle pe-2">
                    <div class="small text-muted" style="font-size:0.75rem">Avg Price</div>
                    <span class="fw-bold fs-6 text-primary">${avgPrice > 0 ? symbol + avgPrice.toFixed(2) : '—'}</span>
                    ${avgConvertedHtml}
                </td>
                <td class="text-center align-middle pe-2">
                    <div class="small text-muted" style="font-size:0.75rem">Total Val</div>
                    <span class="fw-bold fs-6 text-success">${val > 0 ? symbol + val.toFixed(2) : '—'}</span>
                    ${convertedValHtml}
                </td>
            </tr>`;
        } else {
            footerHtml += `
            <tr>
                <td colspan="4" class="text-end align-middle pe-3 fw-bold">Totals:</td>
                <td class="text-center align-middle fw-bold fs-6 text-dark">${qty > 0 ? qty : '—'}</td>
                <td class="text-center align-middle pe-2">
                    <div class="small text-muted" style="font-size:0.75rem">Avg Price</div>
                    <span class="fw-bold fs-6 text-primary">${avgPrice > 0 ? symbol + avgPrice.toFixed(2) : '—'}</span>
                    ${avgConvertedHtml}
                </td>
                <td class="text-center align-middle pe-2">
                    <div class="small text-muted" style="font-size:0.75rem">Total Val</div>
                    <span class="fw-bold fs-6 text-success">${val > 0 ? symbol + val.toFixed(2) : '—'}</span>
                    ${convertedValHtml}
                </td>
            </tr>`;
        }

        lineItemsFooterInput.innerHTML = footerHtml;
    }

    function getCurrentLineItemsData() {
        if (!lineItemsList) return [];
        const rows = lineItemsList.querySelectorAll('.line-item-row');
        const items = [];
        rows.forEach(row => {
            const colorInput = row.querySelector('[name*="[color]"]');
            const colorTypeInput = row.querySelector('[name*="[color_type]"]');
            const inseamInput = row.querySelector('[name*="[inseam]"]');
            const priceInput = row.querySelector('.price-input, [name*="[unit_price]"]');

            const rowData = {
                color: colorInput ? colorInput.value : '',
                color_type: colorTypeInput ? colorTypeInput.value : '',
                inseam: inseamInput ? inseamInput.value : '',
                unit_price: priceInput ? priceInput.value : '',
                quantities: {}
            };

            const qtyInputs = row.querySelectorAll('.qty-input');
            qtyInputs.forEach(input => {
                if (input.dataset.size) {
                    if (input.value !== '') {
                        rowData.quantities[input.dataset.size] = input.value;
                    }
                } else {
                    const sizeInput = row.querySelector('[name*="[size]"]');
                    if (sizeInput && sizeInput.value) {
                        rowData.size = sizeInput.value;
                        if (input.value !== '') {
                            rowData.quantities[sizeInput.value] = input.value;
                            rowData.quantity = input.value;
                        }
                    }
                }
            });

            items.push(rowData);
        });
        return items;
    }

    function updateMatrixColumns(sizes, addDefaultRow = true, updateInput = true, preserveExisting = true) {
        const existingData = preserveExisting ? getCurrentLineItemsData() : [];

        currentStyleSizes = sizes || [];
        const sizeDetailsInput = document.getElementById('sizeDetailsInput');
        if(sizeDetailsInput && updateInput) {
             sizeDetailsInput.value = currentStyleSizes.join(', ');
        }

        // Update Table Header
        let headerHtml = `
            <th style="width: 120px;">Color</th>
            <th style="width: 120px;">Type</th>
            <th style="width: 80px;">Inseam</th>
        `;

        if (currentStyleSizes.length > 0) {
             headerHtml += `
                 <th>Size Matrix (${currentStyleSizes.join(', ')})</th>
                 <th style="width: 80px;">Row Total</th>
             `;
        } else {
             headerHtml += `
                 <th style="width: 100px;">Size</th>
                 <th style="width: 100px;">Qty</th>
             `;
        }

        headerHtml += `
            <th style="width: 110px;">Unit Price</th>
            <th style="width: 100px;">Actions</th>
        `;
        lineItemsHeader.innerHTML = `<tr>${headerHtml}</tr>`;

        // Reset and Re-render Rows preserving all entered data
        lineItemsList.innerHTML = '';
        if (existingData.length > 0) {
            existingData.forEach(itemData => {
                addLineItem(itemData);
            });
        } else if (addDefaultRow) {
            addLineItem();
        }

        updateTotals();
    }

    function addLineItem(data = {}, insertAfterElement = null) {
        const id = lineItemCounter++;
        const row = document.createElement('tr');
        row.className = 'line-item-row align-middle';
        row.dataset.lineId = id;

        let innerHtml = `
            <td>
                <input type="text" class="form-control form-control-sm" placeholder="Color" name="line_items[${id}][color]" value="${data.color || ''}" required>
            </td>
            <td>
                <input type="text" class="form-control form-control-sm" placeholder="Type" name="line_items[${id}][color_type]" value="${data.color_type || ''}" list="colorTypeOptions">
            </td>
            <td>
                <input type="text" class="form-control form-control-sm" placeholder="Inseam" name="line_items[${id}][inseam]" value="${data.inseam || ''}">
            </td>
        `;

        if (currentStyleSizes && currentStyleSizes.length > 0) {
            // MATRIX MODE
            let matrixHtml = '<td><div class="d-flex gap-2 justify-content-center">';
            currentStyleSizes.forEach(size => {
                const qtyVal = (data.quantities && data.quantities[size] !== undefined && data.quantities[size] !== null) ? data.quantities[size] : '';
                matrixHtml += `
                    <div class="text-center" style="flex: 1; min-width: 50px;">
                        <label class="form-label mb-0 small text-muted d-block fw-bold" style="font-size: 0.75rem;">${size}</label>
                        <input type="number" class="form-control form-control-sm qty-input text-center fw-bold"
                               placeholder="0"
                               name="matrix[${id}][${size}]"
                               data-size="${size}"
                               min="0"
                               value="${qtyVal}">
                    </div>`;
            });
            matrixHtml += '</div></td>';
            innerHtml += matrixHtml;
            innerHtml += `<td class="text-center fw-bold"><span class="row-total-qty">0</span></td>`;
        } else {
            // SIMPLE MODE
             innerHtml += `
                <td>
                    <input type="text" class="form-control form-control-sm" placeholder="Size" name="line_items[${id}][size]" value="${data.size || ''}" required>
                </td>
                <td>
                    <input type="number" class="form-control form-control-sm qty-input" placeholder="Qty" name="line_items[${id}][quantity]" value="${data.quantity_ordered || data.quantity || ''}" min="1" required>
                </td>
            `;
        }

        // Unit Price and Actions
        innerHtml += `
            <td>
                <input type="number" step="0.01" class="form-control form-control-sm price-input" placeholder="Price" name="line_items[${id}][unit_price]" value="${data.unit_price || ''}">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm text-primary add-line-after p-0 me-2" title="Add row below"><i class="fas fa-plus fa-lg"></i></button>
                <button type="button" class="btn btn-sm text-danger remove-line-item p-0" title="Remove row"><i class="fas fa-times fa-lg"></i></button>
            </td>
        `;

        row.innerHTML = innerHtml;

        if (insertAfterElement) insertAfterElement.after(row);
        else lineItemsList.appendChild(row);

        row.querySelector('.remove-line-item').addEventListener('click', () => { row.remove(); updateTotals(); });
        row.querySelector('.add-line-after').addEventListener('click', () => addLineItem({}, row));

        const qtyInputs = row.querySelectorAll('.qty-input');
        const priceInputEl = row.querySelector('.price-input');

        qtyInputs.forEach(qi => qi.addEventListener('input', () => {
            if (currentStyleSizes.length > 0) {
                 let rowSum = 0;
                 qtyInputs.forEach(q => rowSum += parseFloat(q.value) || 0);
                 const totalEl = row.querySelector('.row-total-qty');
                 if(totalEl) totalEl.textContent = rowSum;
            } else {
                 const totalEl = row.querySelector('.row-total-qty');
                 // In Simple mode 'Quantity' input is key, but here we query all qty-input.
                 // The simple mode has 1 input.
                 if(totalEl) totalEl.textContent = qi.value || 0;
            }
            updateTotals();
        }));
        priceInputEl.addEventListener('input', updateTotals);

        // Initial Row Calc
        if (currentStyleSizes.length > 0) {
             let rowSum = 0;
             qtyInputs.forEach(q => rowSum += parseFloat(q.value) || 0);
             const totalEl = row.querySelector('.row-total-qty');
             if(totalEl) totalEl.textContent = rowSum;
        } else {
             const qtyInput = row.querySelector('[name*="[quantity]"]');
             if(qtyInput) {
                  const totalEl = row.querySelector('.row-total-qty');
                  if(totalEl) totalEl.textContent = qtyInput.value || 0;
             }
        }
        updateTotals();
    }

    // --- Event Listeners ---

    poForm.querySelector('[name="style_id"]').addEventListener('change', function() {
        // Buyer follows the style it belongs to
        const buyerId = this.selectedOptions[0]?.dataset.buyer;
        if (buyerId) poForm.buyer_id.value = buyerId;
        fetchStyleSizes(this.value);
    });

    // Date Logic
    const requiredDateInput = document.getElementById('requiredDateInput');
    const exFactoryDateInput = document.getElementById('exFactoryDateInput');

    if (requiredDateInput && exFactoryDateInput) {
        requiredDateInput.addEventListener('change', function() {
            if (this.value) {
                const shipmentDate = new Date(this.value);
                shipmentDate.setDate(shipmentDate.getDate() - 7);
                const year = shipmentDate.getFullYear();
                const month = String(shipmentDate.getMonth() + 1).padStart(2, '0');
                const day = String(shipmentDate.getDate()).padStart(2, '0');
                exFactoryDateInput.value = `${year}-${month}-${day}`;
            }
        });
    }

    // Location Logic
    const countrySelect = document.getElementById('countrySelect');
    const citySelect = document.getElementById('citySelect');

    async function fetchCities(countryId, selectedCityId = null) {
        if (!citySelect) return;
        citySelect.innerHTML = '<option value="">Loading...</option>';
        citySelect.disabled = true;
        if (!countryId) {
            citySelect.innerHTML = '<option value="">Select City (Choose Country First)</option>';
            return;
        }
        try {
            const response = await fetch(`${BASE_URL}/merchandising/production-orders/get-cities/${countryId}`);
            const cities = await response.json();
            let html = '<option value="">Select City</option>';
            cities.forEach(city => {
                const selected = (selectedCityId && String(city.city_id) === String(selectedCityId)) ? 'selected' : '';
                html += `<option value="${city.city_id}" ${selected}>${city.city_name}</option>`;
            });
            citySelect.innerHTML = html;
            citySelect.disabled = false;
        } catch (error) {
            console.error('Error fetching cities:', error);
            citySelect.innerHTML = '<option value="">Error loading cities</option>';
        }
    }

    if (countrySelect) {
        countrySelect.addEventListener('change', function() {
            fetchCities(this.value);
        });
    }

    // Size Range Logic
    const sizeRangeInput = document.getElementById('sizeRangeInput');
    const sizeRangeList = document.getElementById('sizeRangeList');
    const sizeDetailsInput = document.getElementById('sizeDetailsInput');
    const sizeRangeId = document.getElementById('sizeRangeId');

    if (sizeRangeInput) {
        sizeRangeInput.addEventListener('input', function() {
            const val = this.value;
            let foundOption = null;
            if (sizeRangeList) {
                for (let option of sizeRangeList.options) {
                    if (option.value === val) {
                        foundOption = option;
                        break;
                    }
                }
            }
            if (foundOption) {
                sizeRangeId.value = foundOption.getAttribute('data-id');
                const sizesJson = foundOption.getAttribute('data-sizes');
                const sizes = sizesJson ? JSON.parse(sizesJson) : [];
                sizeDetailsInput.readOnly = true;
                updateMatrixColumns(sizes);
            } else {
                sizeRangeId.value = '';
                sizeDetailsInput.readOnly = false;
                if (val === '') {
                    updateMatrixColumns([]);
                }
            }
        });
    }

    if (sizeDetailsInput) {
        sizeDetailsInput.addEventListener('input', function() {
            const txt = this.value;
            const sizes = txt.split(',').map(s => s.trim()).filter(s => s.length > 0);
            const isSame = sizes.length === currentStyleSizes.length && sizes.every((s, i) => s === currentStyleSizes[i]);
            if (isSame) {
                return;
            }
            updateMatrixColumns(sizes, true, false, true);
        });
    }

    // Populate Form
    async function populatePOForm(po = null) {
        poForm.reset();
        document.getElementById('poSubmitBtn').textContent = 'Save PO';
        hideAlert(poAlert);
        lineItemsList.innerHTML = '';
        lineItemCounter = 0;

        if (sizeRangeInput) sizeRangeInput.value = '';
        if (sizeRangeId) sizeRangeId.value = '';
        if (sizeDetailsInput) {
            sizeDetailsInput.value = '';
            sizeDetailsInput.readOnly = false;
        }
        if(countrySelect) countrySelect.value = '';
        if(citySelect) {
            citySelect.innerHTML = '<option value="">Select City (Choose Country First)</option>';
            citySelect.disabled = true;
        }

        if (po) {
            const order = po.order || po;
            const items = po.line_items || po.breakdowns || [];

            switchToFormTab(true);
            document.getElementById('poSubmitBtn').textContent = 'Update PO';
            if ((order.costing_ids || []).length) {
                poAlert.className = 'alert alert-info';
                poAlert.innerHTML = `<i class="fas fa-link me-2"></i>Used by costing sheet #${order.costing_ids.join(', #')}. Saving will update quantity, price, style and shipment date on those sheets.`;
            }
            poForm.po_id.value = order.po_id;
            poForm.buyer_id.value = order.buyer_id || '';
            poForm.style_id.value = order.style_id;
            poForm.allocation_number.value = order.allocation_number || '';
            poForm.factory_id.value = order.factory_id || 1;
            poForm.order_date.value = order.order_date;
            poForm.required_date.value = order.required_date;
            poForm.ex_factory_date.value = order.ex_factory_date || '';
            poForm.priority.value = order.priority;
            poForm.status.value = order.status;

            if (currencySelect) currencySelect.value = order.currency_id || '';
            if (conversionRateInput) conversionRateInput.value = order.conversion_rate || '';

            if (order.country_id) {
                if (countrySelect) countrySelect.value = order.country_id;
                await fetchCities(order.country_id, order.city_id);
            }

            // Prioritize saved PO size details, fallback to Style default
            if (order.size_details) {
                if (sizeRangeInput) sizeRangeInput.value = order.size_range_name || '';
                if (sizeRangeId) sizeRangeId.value = order.size_range_id || '';
                if (sizeDetailsInput) {
                    sizeDetailsInput.value = order.size_details;
                    sizeDetailsInput.readOnly = !!order.size_range_id; // Readonly if linked to a range ID
                }

                const sizes = order.size_details.split(',').map(s => s.trim()).filter(s => s);
                updateMatrixColumns(sizes, false);
            } else {
                await fetchStyleSizes(order.style_id, false);
            }

            // items already extracted above


            if (currentStyleSizes.length > 0) {
                const grouped = {};
                items.forEach(item => {
                    const key = `${item.color}|${item.color_type || ''}|${item.inseam || ''}|${item.unit_price || 0}`;
                    if (!grouped[key]) {
                        grouped[key] = {
                            color: item.color,
                            color_type: item.color_type,
                            inseam: item.inseam,
                            unit_price: item.unit_price,
                            quantities: {}
                        };
                    }
                    grouped[key].quantities[item.size] = parseFloat(item.quantity || item.quantity_ordered || 0);
                });

                Object.values(grouped).forEach(group => addLineItem(group));
                if (Object.keys(grouped).length === 0) addLineItem();

            } else {
                if (items.length > 0) {
                    items.forEach(item => addLineItem(item));
                } else {
                    addLineItem();
                }
            }

        } else {
            switchToFormTab(false);
            poForm.po_id.value = '';
            poForm.order_date.value = new Date().toISOString().split('T')[0];
            currentStyleSizes = [];
            addLineItem();
        }
    }

    // Edit Handler
    document.querySelectorAll('[data-edit-po]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const po = JSON.parse(btn.closest('tr').dataset.po);
            try {
                const res = await fetch(`${BASE_URL}/merchandising/production-orders/show/${po.po_id}`);
                if (!res.ok) throw new Error('Unable to load PO');
                const { data } = await res.json();
                await populatePOForm(data);
            } catch (error) {
                alert('Failed to load production order details.');
                console.error(error);
            }
        });
    });

    // Submit Handler
    poForm?.addEventListener('submit', async event => {
        event.preventDefault();
        hideAlert(poAlert);
        const formData = new FormData(poForm);

        const payload = {
            po_id: formData.get('po_id'),
            style_id: formData.get('style_id'),
            allocation_number: formData.get('allocation_number'),
            factory_id: formData.get('factory_id'),
            buyer_id: formData.get('buyer_id'),
            order_date: formData.get('order_date'),
            required_date: formData.get('required_date'),
            ex_factory_date: formData.get('ex_factory_date'),
            country_id: formData.get('country_id'),
            city_id: formData.get('city_id'),
            setStatus: formData.get('status'), // Not used directly in payload map, just in case
            priority: formData.get('priority'),
            status: formData.get('status'),
            currency_id: formData.get('currency_id') || null,
            conversion_rate: formData.get('conversion_rate') || null,
            size_range_name: formData.get('size_range_name'),
            size_range_id: formData.get('size_range_id'),
            size_details: formData.get('size_details'),
            line_items: []
        };

        const rows = lineItemsList.querySelectorAll('.line-item-row');

        rows.forEach(row => {
           const color = row.querySelector('[name$="[color]"]').value;
           const colorType = row.querySelector('[name$="[color_type]"]').value;
           const inseam = row.querySelector('[name$="[inseam]"]').value;
            const price = parseFloat(row.querySelector('[name$="[unit_price]"]').value) || 0;

           if (currentStyleSizes.length > 0) {
               const qtyInputs = row.querySelectorAll('.qty-input');
               qtyInputs.forEach(input => {
                   const qty = parseFloat(input.value);
                   const size = input.dataset.size;
                   if (qty > 0 && size) {
                       payload.line_items.push({
                           color: color,
                           color_type: colorType,
                           inseam: inseam,
                           size: size,
                           quantity: qty,
                           unit_price: price
                       });
                   }
               });
           } else {
               const size = row.querySelector('[name$="[size]"]').value;
               const qty = parseFloat(row.querySelector('[name$="[quantity]"]').value);
               if (qty > 0 && size) {
                   payload.line_items.push({
                       color: color,
                       color_type: colorType,
                       inseam: inseam,
                       size: size,
                       quantity: qty,
                       unit_price: price
                   });
               }
           }
        });

        const isEdit = Boolean(payload.po_id);
        const endpoint = isEdit
            ? `${BASE_URL}/merchandising/production-orders/update/${payload.po_id}`
            : `${BASE_URL}/merchandising/production-orders/store`;

        payload.quantity = payload.line_items.reduce((sum, item) => sum + item.quantity, 0);
        const totalValue = payload.line_items.reduce((sum, item) => sum + (item.quantity * (item.unit_price || 0)), 0);
        payload.unit_price = payload.quantity > 0 ? parseFloat((totalValue / payload.quantity).toFixed(4)) : 0;

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            if (!data.success) throw data;

            showToast(`Production order ${isEdit ? 'updated' : 'created'} successfully!`, 'success');
            setTimeout(() => location.reload(), 1000);
        } catch (error) {
            showAlert(poAlert, error?.message || 'Unable to save production order.');
        }
    });

    // ... (Remaining handlers for view/status/delete) ...
    document.querySelectorAll('[data-view-po]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const po = JSON.parse(btn.closest('tr').dataset.po);
            try {
                const response = await fetch(`${BASE_URL}/merchandising/production-orders/show/${po.po_id}`);
                if (!response.ok) throw new Error('Unable to load PO');
                const { data } = await response.json();
                renderPODetails(data);
                viewModal?.show();
            } catch (error) {
                alert('Failed to load production order details.');
            }
        });
    });

    function renderPODetails(po) {
        const container = document.getElementById('poDetails');
        container.innerHTML = '';
        const symbol = po.currency_symbol || '$';
        const items = po.line_items || po.breakdowns || [];

        let totalQty = 0;
        let totalVal = 0;

        const tbody = document.getElementById('lineItemsBody');
        const tfoot = document.getElementById('lineItemsFooter');
        tbody.innerHTML = '';
        tfoot.innerHTML = '';

        items.forEach(item => {
            const qty = Number(item.quantity_ordered || item.quantity || 0);
            const price = Number(item.unit_price || 0);
            const total = qty * price;
            totalQty += qty;
            totalVal += total;

            tbody.insertAdjacentHTML('beforeend', `
                <tr>
                    <td>${item.color}</td>
                    <td>${item.color_type || '—'}</td>
                    <td>${item.inseam || '—'}</td>
                    <td>${item.size}</td>
                    <td>${qty.toLocaleString()}</td>
                    <td>${symbol}${price.toFixed(2)}</td>
                    <td>${symbol}${total.toFixed(2)}</td>
                </tr>
            `);
        });

        const avgPrice = totalQty > 0 ? (totalVal / totalQty) : Number(po.unit_price || 0);

        const meta = {
            'PO Number': po.po_number,
            'Allocation': po.allocation_number || '—',
            'Style': `${po.style_code} - ${po.style_name}`,
            'Buyer': po.buyer_name || '—',
            'Factory': po.factory_name || '—',
            'Total Quantity': Number(po.quantity_ordered || totalQty).toLocaleString(),
            'Avg Unit Price': `${symbol}${avgPrice.toFixed(2)}`,
            'Total Value': `${symbol}${totalVal.toFixed(2)}`,
            'Order Date': po.order_date,
            'Shipment Date': po.required_date || '—',
            'Ex-Factory Date': po.ex_factory_date || '—',
            'Priority': po.priority,
            'Status': po.status,
            'Currency': po.currency_code ? `${po.currency_code} (Rate: ${po.conversion_rate ?? '—'})` : '—',
            'Costing': (po.costings || []).length
                ? po.costings.map(c => `<a href="${BASE_URL}/merchandising/costing/${c.costing_id}">#${c.costing_id} ${c.costing_name || ''}</a> <span class="badge bg-light text-muted border">${c.status}</span>`).join('<br>')
                : '<span class="text-muted">Not costed yet</span>'
        };
        Object.entries(meta).forEach(([label, value]) => {
            container.insertAdjacentHTML('beforeend', `<dt class="col-3">${label}</dt><dd class="col-9">${value}</dd>`);
        });

        if (!items.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="text-center text-muted">No line items</td></tr>';
            return;
        }

        let convertedValHtml = '';
        if (po.conversion_rate && !isNaN(parseFloat(po.conversion_rate))) {
            const rate = parseFloat(po.conversion_rate);
            const convertedVal = totalVal * rate;
            convertedValHtml = `<div class="small text-muted mt-1">(Conv: $${convertedVal.toFixed(2)})</div>`;
        }

        tfoot.innerHTML = `
            <tr class="fw-bold bg-light">
                <td colspan="4" class="text-end">Totals:</td>
                <td>${totalQty.toLocaleString()}</td>
                <td class="text-primary">${symbol}${avgPrice.toFixed(2)} <span class="small text-muted fw-normal">(Avg)</span></td>
                <td class="text-success">
                    ${symbol}${totalVal.toFixed(2)}
                    ${convertedValHtml}
                </td>
            </tr>
        `;
    }

    document.querySelectorAll('[data-status-po]').forEach(btn => {
        btn.addEventListener('click', () => {
            const po = JSON.parse(btn.closest('tr').dataset.po);
            statusForm.po_id.value = po.po_id;
            statusForm.status.value = po.status;
            hideAlert(statusAlert);
            statusModal?.show();
        });
    });

    statusForm?.addEventListener('submit', async event => {
        event.preventDefault();
        hideAlert(statusAlert);
        const payload = Object.fromEntries(new FormData(statusForm).entries());
        const poId = payload.po_id;
        try {
            const response = await fetch(`${BASE_URL}/merchandising/production-orders/update-status/${poId}`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            const data = await response.json();
            if (!data.success) throw data;

            showToast('Status updated successfully!', 'success');
            setTimeout(() => location.reload(), 1000);
            statusModal?.hide();
        } catch (error) {
            showAlert(statusAlert, error?.message || 'Unable to update status.');
        }
    });

    document.querySelectorAll('[data-delete-po]').forEach(btn => {
        btn.addEventListener('click', () => {
            poToDelete = JSON.parse(btn.closest('tr').dataset.po);
            deleteConfirmModal?.show();
        });
    });

    document.getElementById('confirmDeleteBtn')?.addEventListener('click', async function() {
        if (!poToDelete) return;
        const originalText = this.innerHTML;
        this.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Deleting...';
        this.disabled = true;

        try {
            const response = await fetch(`${BASE_URL}/merchandising/production-orders/delete/${poToDelete.po_id}`, { method: 'POST' });
            const data = await response.json();
            if (!data.success) throw data;

            showToast('Production order deleted successfully.', 'success');
            setTimeout(() => location.reload(), 1000);
            deleteConfirmModal?.hide();
        } catch (error) {
            alert(error?.message || 'Failed to delete production order.');
        } finally {
            this.innerHTML = originalText;
            this.disabled = false;
            poToDelete = null;
        }
    });

    // Interactive Table Sorting
    const table = document.getElementById('poTable');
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
                const dataA = JSON.parse(a.dataset.po);
                const dataB = JSON.parse(b.dataset.po);
                let valA, valB;

                switch (column) {
                    case 'po_number': valA = dataA.po_number; valB = dataB.po_number; break;
                    case 'style': valA = dataA.style_code; valB = dataB.style_code; break;
                    case 'buyer': valA = dataA.buyer_name || ''; valB = dataB.buyer_name || ''; break;
                    case 'quantity': valA = Number(dataA.quantity_ordered || 0); valB = Number(dataB.quantity_ordered || 0); break;
                    case 'unit_price': valA = Number(dataA.avg_unit_price || dataA.unit_price || 0); valB = Number(dataB.avg_unit_price || dataB.unit_price || 0); break;
                    case 'date': valA = dataA.order_date; valB = dataB.order_date; break;
                    case 'priority': valA = dataA.priority; valB = dataB.priority; break;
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

    document.getElementById('exportPOCsv')?.addEventListener('click', () => {
        const rows = [['PO Number', 'Allocation', 'Style', 'Buyer', 'Quantity', 'Avg Unit Price', 'Order Date', 'Required Date', 'Priority', 'Status']];
        document.querySelectorAll('#poTable tbody tr').forEach(tr => {
            if (tr.querySelector('td[colspan]')) return;
            let po;
            try { po = JSON.parse(tr.dataset.po); } catch(e) { return; }
            rows.push([
                po.po_number,
                po.allocation_number || '',
                `${po.style_code} - ${po.style_name}`,
                po.buyer_name || '',
                po.quantity_ordered,
                Number(po.avg_unit_price || po.unit_price || 0).toFixed(2),
                po.order_date,
                po.required_date,
                po.priority,
                po.status
            ]);
        });
        const csv = rows.map(r => r.map(col => `"${String(col).replace(/"/g, '""')}"`).join(',')).join('\n');
        const blob = new Blob([csv], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        link.href = URL.createObjectURL(blob);
        link.download = 'production-orders.csv';
        link.click();
    });
});
