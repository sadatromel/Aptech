// Script for app/Views/master_library/trims_costing_template/index.twig

function loadTemplatesByBuyer(buyerId) {
    if (!buyerId) {
        const select = document.getElementById('searchTemplate');
        select.innerHTML = '<option value="">-- Choose Template --</option>';
        return;
    }

    // Add loading state
    const select = document.getElementById('searchTemplate');
    select.disabled = true;
    select.innerHTML = '<option value="">Loading...</option>';

    fetch(`${window.BASE_URL}/master_library/trims_costing_template/templates-by-buyer?buyer_id=${buyerId}`)
        .then(response => response.json())
        .then(data => {
            select.disabled = false;
            select.innerHTML = '<option value="">-- Choose Template --</option>';

            if (data.success && data.data.length > 0) {
                data.data.forEach(template => {
                    select.innerHTML += `<option value="${template.template_id}">${template.template_name}</option>`;
                });
            } else {
                select.innerHTML = '<option value="">No templates found</option>';
            }
        })
        .catch(err => {
            select.disabled = false;
            select.innerHTML = '<option value="">Error loading</option>';
            console.error('Fetch error:', err);
        });
}

function showTemplate() {
    const templateId = document.getElementById('searchTemplate').value;
    if (!templateId) {
        Swal.fire({ icon: 'warning', title: 'Selection Required', text: 'Please select a template to open.' });
        return;
    }
    window.location.href = `${window.BASE_URL}/master_library/trims_costing_template/${templateId}/edit`;
}

function copyTemplate() {
    const sourceTemplateId = document.getElementById('searchTemplate').value;
    if (!sourceTemplateId) {
        Swal.fire({ icon: 'warning', title: 'Selection Required', text: 'Please select a source template to clone.' });
        return;
    }

    const sourceBuyerId = document.getElementById('searchBuyer').value;

    Swal.fire({
        title: 'Clone Template',
        text: 'Enter a name for the new template:',
        input: 'text',
        inputPlaceholder: 'e.g. New Seasonal Template',
        showCancelButton: true,
        confirmButtonText: 'Clone Now',
        showLoaderOnConfirm: true,
        preConfirm: (newTemplateName) => {
            if (!newTemplateName) {
                Swal.showValidationMessage('Template name is required');
                return false;
            }
            return fetch(window.BASE_URL + '/master_library/trims_costing_template/copy', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    source_template_id: sourceTemplateId,
                    new_template_name: newTemplateName,
                    new_buyer_id: sourceBuyerId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (!data.success) { throw new Error(data.message || 'Cloning failed'); }
                return data;
            })
            .catch(error => {
                Swal.showValidationMessage(`Request failed: ${error}`);
            });
        },
        allowOutsideClick: () => !Swal.isLoading()
    }).then((result) => {
        if (result.isConfirmed) {
            Swal.fire({ icon: 'success', title: 'Success!', text: 'Template cloned successfully.' }).then(() => {
                location.reload();
            });
        }
    });
}

function confirmDelete(button) {
    Swal.fire({
        title: 'Are you sure?',
        text: "You won't be able to revert this!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        cancelButtonColor: '#3085d6',
        confirmButtonText: 'Yes, delete it!'
    }).then((result) => {
        if (result.isConfirmed) {
            button.closest('form').submit();
        }
    });
}

// Event Listeners
document.addEventListener('DOMContentLoaded', function() {
    document.getElementById('searchBuyer').addEventListener('change', function() {
        loadTemplatesByBuyer(this.value);
    });
});
