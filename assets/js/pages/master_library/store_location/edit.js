// Script for app/Views/master_library/store_location/edit.twig

document.addEventListener('DOMContentLoaded', function () {
    const factorySelect = document.getElementById('factory_id');
    const warehouseSelect = document.getElementById('warehouse_id');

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
});
