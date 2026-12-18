// Script for app/Views/transport/parts_inventory/index.twig

// Add Part
document.getElementById('addPartForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());

    try {
        const response = await fetch(window.BASE_URL + '/transport/parts-inventory', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();
        if (result.success) {
            bootstrap.Modal.getInstance(document.getElementById('addPartModal')).hide();
            location.reload();
        } else {
            alert(result.message || 'Error adding part');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
});

// Edit Part
async function editPart(id) {
    try {
        const response = await fetch(`${window.BASE_URL}/transport/parts-inventory/${id}`);
        const result = await response.json();

        if (result.success) {
            const part = result.data;
            document.getElementById('edit_part_id').value = part.part_id;
            document.getElementById('edit_part_name').value = part.part_name;
            document.getElementById('edit_part_number').value = part.part_number;
            document.getElementById('edit_description').value = part.description || '';
            document.getElementById('edit_quantity').value = part.quantity_on_hand;
            document.getElementById('edit_min_stock_level').value = part.min_stock_level;
            document.getElementById('edit_unit_price').value = part.unit_price;
            document.getElementById('edit_supplier').value = part.supplier;
            document.getElementById('edit_location').value = part.location || '';
            document.getElementById('edit_status').value = part.status || 'active';

            new bootstrap.Modal(document.getElementById('editPartModal')).show();
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
}

// Update Part
document.getElementById('editPartForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());
    const id = data.part_id;
    delete data.part_id;

    try {
        const response = await fetch(`${window.BASE_URL}/transport/parts-inventory/${id}`, {
            method: 'PUT',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();
        if (result.success) {
            bootstrap.Modal.getInstance(document.getElementById('editPartModal')).hide();
            location.reload();
        } else {
            alert(result.message || 'Error updating part');
        }
    } catch (error) {
        alert('Error: ' + error.message);
    }
});

// Delete Part
function deletePart(id, name) {
    document.getElementById('delete_part_name').textContent = name;
    document.getElementById('confirmDeleteBtn').onclick = async () => {
        try {
            const response = await fetch(`${window.BASE_URL}/transport/parts-inventory/${id}`, {
                method: 'DELETE'
            });

            const result = await response.json();
            if (result.success) {
                bootstrap.Modal.getInstance(document.getElementById('deletePartModal')).hide();
                location.reload();
            } else {
                alert(result.message || 'Error deleting part');
            }
        } catch (error) {
            alert('Error: ' + error.message);
        }
    };

    new bootstrap.Modal(document.getElementById('deletePartModal')).show();
}
