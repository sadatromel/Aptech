// Script for app/Views/master_library/store_location/create.twig

document.addEventListener('DOMContentLoaded', function () {
    const factorySelect = document.getElementById('factory_id');
    const warehouseSelect = document.getElementById('warehouse_id');
    const storeHelp = document.getElementById('storeHelp');
    const addRowBtn = document.getElementById('addRowBtn');
    const locationRows = document.getElementById('locationRows');

    let rowIndex = 1;

    // Handle dynamic dropdown cascade
    if (factorySelect) {
        factorySelect.addEventListener('change', function () {
            const factoryId = this.value;
            warehouseSelect.innerHTML = '<option value="">-- Loading Stores... --</option>';
            warehouseSelect.disabled = true;

            if (!factoryId) {
                warehouseSelect.innerHTML = '<option value="">-- Select Store --</option>';
                return;
            }

            fetch(`${window.BASE_URL}/master_library/store_locations/get-stores?factory_id=${factoryId}`)
                .then(response => response.json())
                .then(data => {
                    warehouseSelect.innerHTML = '<option value="">-- Select Store --</option>';
                    if (data && data.length > 0) {
                        data.forEach(store => {
                            const option = document.createElement('option');
                            option.value = store.location_id;
                            option.textContent = `${store.location_name} (${store.location_code})`;
                            warehouseSelect.appendChild(option);
                        });
                        warehouseSelect.disabled = false;
                    } else {
                        warehouseSelect.innerHTML = '<option value="">No Active Stores Found</option>';
                    }
                })
                .catch(error => {
                    console.error('Error fetching stores:', error);
                    warehouseSelect.innerHTML = '<option value="">Error Loading Stores</option>';
                });
        });
    }

    // Handle adding dynamic rows
    if (addRowBtn) {
        addRowBtn.addEventListener('click', function () {
            const newRow = document.createElement('tr');
            newRow.className = 'location-row';
            newRow.innerHTML = `
                <td>
                    <input type="text" name="locations[${rowIndex}][rack_code]" class="form-control" placeholder="e.g. A-02" required>
                </td>
                <td>
                    <input type="text" name="locations[${rowIndex}][rack_name]" class="form-control" placeholder="e.g. Shelf A Row 2" required>
                </td>
                <td>
                    <input type="text" name="locations[${rowIndex}][zone]" class="form-control" placeholder="A">
                </td>
                <td>
                    <input type="text" name="locations[${rowIndex}][aisle]" class="form-control" placeholder="1">
                </td>
                <td>
                    <input type="text" name="locations[${rowIndex}][level]" class="form-control" placeholder="1">
                </td>
                <td>
                    <input type="text" name="locations[${rowIndex}][bin]" class="form-control" placeholder="2">
                </td>
                <td>
                    <input type="number" name="locations[${rowIndex}][capacity_weight]" class="form-control" step="0.01" placeholder="0.00">
                </td>
                <td>
                    <input type="number" name="locations[${rowIndex}][capacity_volume]" class="form-control" step="0.01" placeholder="0.00">
                </td>
                <td>
                    <select name="locations[${rowIndex}][status]" class="form-select">
                        <option value="active" selected>Active</option>
                        <option value="inactive">Inactive</option>
                        <option value="maintenance">Maint.</option>
                    </select>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-outline-danger btn-sm rounded-circle remove-row-btn">
                        <i class="fas fa-times"></i>
                    </button>
                </td>
            `;
            locationRows.appendChild(newRow);
            rowIndex++;
            toggleRemoveButtons();
        });
    }

    // Handle removing dynamic rows
    locationRows.addEventListener('click', function (e) {
        if (e.target.closest('.remove-row-btn')) {
            const row = e.target.closest('tr');
            row.remove();
            toggleRemoveButtons();
        }
    });

    function toggleRemoveButtons() {
        const rows = locationRows.querySelectorAll('.location-row');
        const removeButtons = locationRows.querySelectorAll('.remove-row-btn');
        if (rows.length === 1) {
            removeButtons[0].setAttribute('disabled', 'true');
        } else {
            removeButtons.forEach(btn => btn.removeAttribute('disabled'));
        }
    }
});
