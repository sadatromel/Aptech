// Script for app/Views/merchandising/bom/index.twig

// Add Component
document.getElementById('addComponentForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());

    fetch(window.BASE_URL + '/merchandising/bom/components', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Failed to add component');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while adding the component');
    });
});

// Edit Component
function editComponent(componentId) {
    fetch(`${window.BASE_URL}/merchandising/bom/components/${componentId}`)
    .then(response => response.json())
    .then(data => {
        const component = data.data;
        document.getElementById('editComponentId').value = component.component_id;
        document.getElementById('editBomId').value = component.bom_id;
        document.getElementById('editMaterialName').value = component.material_name;
        document.getElementById('editMaterialCode').value = component.material_code || '';
        document.getElementById('editSupplier').value = component.supplier || '';
        document.getElementById('editQuantity').value = component.quantity;
        document.getElementById('editUnit').value = component.unit || '';
        document.getElementById('editUnitCost').value = component.unit_cost;

        new bootstrap.Modal(document.getElementById('editComponentModal')).show();
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to load component data');
    });
}

// Update Component
document.getElementById('editComponentForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    // The hidden id field has no name, so it is not in the form data
    const componentId = document.getElementById('editComponentId').value;
    delete data.component_id;

    fetch(`${window.BASE_URL}/merchandising/bom/components/${componentId}`, {
        method: 'PUT',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Failed to update component');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('An error occurred while updating the component');
    });
});

// Delete Component
function deleteComponent(componentId) {
    if (confirm('Are you sure you want to delete this component?')) {
        fetch(`${window.BASE_URL}/merchandising/bom/components/${componentId}`, {
            method: 'DELETE'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert(data.message || 'Failed to delete component');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while deleting the component');
        });
    }
}
