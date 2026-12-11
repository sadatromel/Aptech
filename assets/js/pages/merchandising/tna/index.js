// Script for app/Views/merchandising/tna/index.twig

document.addEventListener('DOMContentLoaded', function() {
    const tnaModal = new bootstrap.Modal(document.getElementById('tnaModal'));
    const modalPoNum = document.getElementById('modalPoNum');
    const milestonesLoading = document.getElementById('milestonesLoading');
    const milestonesContainer = document.getElementById('milestonesContainer');
    const milestonesTableBody = document.getElementById('milestonesTableBody');

    document.querySelectorAll('.btn-view-tna').forEach(btn => {
        btn.addEventListener('click', function() {
            const poId = this.getAttribute('data-po-id');
            const poNumber = this.getAttribute('data-po-number');

            modalPoNum.textContent = poNumber;
            milestonesLoading.classList.remove('d-none');
            milestonesContainer.classList.add('d-none');
            tnaModal.show();

            fetch(`${window.BASE_URL}/merchandising/tna/${poId}`)
                .then(r => r.json())
                .then(data => {
                    milestonesLoading.classList.add('d-none');
                    milestonesContainer.classList.remove('d-none');

                    if (data.success && data.milestones) {
                        renderMilestones(data.milestones);
                    } else {
                        milestonesTableBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Failed to load milestones.</td></tr>';
                    }
                })
                .catch(err => {
                    milestonesLoading.classList.add('d-none');
                    milestonesContainer.classList.remove('d-none');
                    milestonesTableBody.innerHTML = '<tr><td colspan="6" class="text-center text-danger py-4">Network error loading milestones.</td></tr>';
                });
        });
    });

    function renderMilestones(milestones) {
        milestonesTableBody.innerHTML = '';
        milestones.forEach(m => {
            const tr = document.createElement('tr');
            tr.id = `row-milestone-${m.id}`;
            tr.innerHTML = `
                <td class="ps-3">
                    <span class="fw-bold text-dark d-block">${escapeHtml(m.milestone_name)}</span>
                    <small class="text-muted">${escapeHtml(m.milestone_code)}</small>
                </td>
                <td>
                    <input type="text" class="form-control form-control-sm bg-light" id="resp-${m.id}" value="${escapeHtml(m.responsible_person || '')}" placeholder="Assigned Person">
                </td>
                <td>
                    <input type="date" class="form-control form-control-sm" id="target-${m.id}" value="${m.target_date || ''}">
                </td>
                <td>
                    <input type="date" class="form-control form-control-sm" id="actual-${m.id}" value="${m.actual_date || ''}">
                </td>
                <td>
                    <select class="form-select form-select-sm" id="status-${m.id}">
                        <option value="pending" ${m.status === 'pending' ? 'selected' : ''}>Pending</option>
                        <option value="in_progress" ${m.status === 'in_progress' ? 'selected' : ''}>In Progress</option>
                        <option value="completed" ${m.status === 'completed' ? 'selected' : ''}>Completed</option>
                        <option value="delayed" ${m.status === 'delayed' ? 'selected' : ''}>Delayed</option>
                    </select>
                </td>
                <td class="text-end pe-3">
                    <button type="button" class="btn btn-sm btn-success rounded-pill px-3 btn-save-milestone" data-id="${m.id}">
                        <i class="fas fa-save me-1"></i>Save
                    </button>
                </td>
            `;
            milestonesTableBody.appendChild(tr);
        });

        // Add save listeners
        document.querySelectorAll('.btn-save-milestone').forEach(btn => {
            btn.addEventListener('click', function() {
                const id = this.getAttribute('data-id');
                saveMilestone(id, this);
            });
        });
    }

    function saveMilestone(id, btnElement) {
        const payload = {
            target_date: document.getElementById(`target-${id}`).value,
            actual_date: document.getElementById(`actual-${id}`).value,
            status: document.getElementById(`status-${id}`).value,
            responsible_person: document.getElementById(`resp-${id}`).value,
            _csrf: document.querySelector('meta[name="csrf-token"]').content
        };

        btnElement.disabled = true;
        btnElement.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i>Saving';

        fetch(`${window.BASE_URL}/merchandising/tna/update-milestone/${id}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify(payload)
        })
        .then(r => r.json())
        .then(res => {
            btnElement.disabled = false;
            btnElement.innerHTML = '<i class="fas fa-check me-1"></i>Saved';
            setTimeout(() => { btnElement.innerHTML = '<i class="fas fa-save me-1"></i>Save'; }, 2000);
        })
        .catch(err => {
            btnElement.disabled = false;
            btnElement.innerHTML = '<i class="fas fa-exclamation-triangle me-1"></i>Error';
        });
    }

    function escapeHtml(str) {
        return (str || '').replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/"/g, "&quot;");
    }
});
