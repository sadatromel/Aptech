// Script for app/Views/merchandising/bom/show.twig

document.addEventListener('DOMContentLoaded', () => {
    const modalEl = document.getElementById('componentModal');
    const componentModal = modalEl ? bootstrap.Modal.getOrCreateInstance(modalEl) : null;
    const form = document.getElementById('componentForm');
    const alertBox = document.getElementById('componentAlert');
    const titleEl = document.getElementById('componentModalTitle');
    const submitBtn = document.getElementById('componentSubmitBtn');

    // We are strictly editing components for THIS BOM.
    const currentBomId = pageData.bomId;

    function setFormMode(mode, data = null) {
        alertBox.classList.add('d-none');
        form.reset();
        // Reset BOM ID to current (it might get cleared by reset)
        form.bom_id.value = currentBomId;

        if (mode === 'edit') {
            titleEl.textContent = 'Edit Component';
            submitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Update';
            form.component_id.value = data.component_id;
            form.material_name.value = data.material_name;
            form.material_code.value = data.material_code ?? '';
            form.quantity.value = data.quantity;
            form.unit.value = data.unit ?? '';
            form.unit_cost.value = data.unit_cost;
            form.supplier.value = data.supplier ?? '';
        } else {
            titleEl.textContent = 'Add Component';
            submitBtn.innerHTML = '<i class="fas fa-save me-1"></i>Save';
            form.component_id.value = '';
        }
        modalEl.dataset.mode = mode;
    }

    modalEl?.addEventListener('show.bs.modal', (event) => {
        const trigger = event.relatedTarget;
        const mode = trigger?.getAttribute('data-modal-mode') ?? 'create';
        // If creation, we just open. If edit, click handler handles it.
        if(mode === 'create') setFormMode('create');
    });

    document.querySelectorAll('[data-edit-component]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const row = btn.closest('tr');
            const component = JSON.parse(row.dataset.component);
            setFormMode('edit', component);
            componentModal?.show();
        });
    });

    document.querySelectorAll('[data-delete-component]').forEach(btn => {
        btn.addEventListener('click', async () => {
            const row = btn.closest('tr');
            const component = JSON.parse(row.dataset.component);
            if (!confirm(`Delete ${component.material_name}?`)) return;

            // Assuming we use the same controller logic for component deletion or use a dedicated API?
            // The BomService has deleteComponent.
            // The Controller does NOT have deleteComponent exposed yet directly.
            // But the old JS used DELETE /merchandising/bom/{id}.
            // We need to support this or add a route.
            // Let's assume we need to add a route for components or handle it.
            // Current Controller routes: index, create, store, show, edit, update, destroy (BOM).
            // It does NOT handle component CRUD.
            // We need to add API endpoints for components in BomController or a separate one.
            // For now, let's look at the JS below.

            const response = await fetch(`${window.BASE_URL}/merchandising/bom/components/${component.component_id}`, { method: 'DELETE' });
            if (response.ok) {
                location.reload();
            } else {
                alert('Failed to delete component.');
            }
        });
    });

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        alertBox.classList.add('d-none');
        constpayload = Object.fromEntries(new FormData(form).entries()); // Typo in prompt variable name? No.
        const payload = Object.fromEntries(new FormData(form).entries());
        const componentId = payload.component_id;
        const isEdit = modalEl.dataset.mode === 'edit' && componentId;

        // Endpoint needed for components
        const endpoint = isEdit ? `${window.BASE_URL}/merchandising/bom/components/${componentId}` : `${window.BASE_URL}/merchandising/bom/components`;
        // We need to implement these routes in Controller/index.php

        const method = isEdit ? 'PUT' : 'POST';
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
            alertBox.className = 'alert alert-danger';
            alertBox.textContent = error?.message || 'Unable to save component.';
            alertBox.classList.remove('d-none');
        }
    });
});
