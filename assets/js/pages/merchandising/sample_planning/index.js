// Script for app/Views/merchandising/sample_planning/index.twig

document.addEventListener('DOMContentLoaded', () => {
    const approvalOffcanvasEl = document.getElementById('approvalOffcanvas');
    const approvalOffcanvas = approvalOffcanvasEl ? new bootstrap.Offcanvas(approvalOffcanvasEl) : null;

    const approvalForm = document.getElementById('approvalForm');
    const approveReqNumber = document.getElementById('approveReqNumber');
    const approveStyleCode = document.getElementById('approveStyleCode');
    const btnConfirmApprove = document.getElementById('btnConfirmApprove');

    const assignModal = document.getElementById('assignModal');
    const assignForm = document.getElementById('assignForm');
    const alertBox = document.getElementById('alertBox');
    const submitBtn = document.getElementById('submitBtn');

    // --- Approve & Assign Logic ---
    window.prepareApproval = function(req) {
        document.getElementById('approveSampleId').value = req.sample_id;
        document.getElementById('approveBuyerId').value = req.buyer_id || '';
        document.getElementById('approveStyleId').value = req.style_id;

        approveReqNumber.textContent = req.requisition_no;
        approveStyleCode.textContent = req.style_code ? `${req.style_code} • ${req.style_name}` : req.style_name;

        approvalOffcanvas?.show();
    };

    approvalForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        btnConfirmApprove.disabled = true;
        btnConfirmApprove.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Processing...';

        try {
            const formData = new FormData(approvalForm);
            const data = Object.fromEntries(formData.entries());

            const res = await fetch(`${BASE_URL}/merchandising/sample-planning`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });

            const result = await res.json();
            if (result.success) {
                location.reload();
            } else {
                alert('Error: ' + (result.message || 'Failed to process request'));
                btnConfirmApprove.disabled = false;
                btnConfirmApprove.innerHTML = '<i class="fas fa-check-circle me-2"></i>Confirm Assignment';
            }
        } catch (err) {
            alert('A network error occurred.');
            btnConfirmApprove.disabled = false;
            btnConfirmApprove.innerHTML = '<i class="fas fa-check-circle me-2"></i>Confirm Assignment';
        }
    });

    // --- Daily Activity Log Logic ---
    assignModal?.addEventListener('show.bs.modal', (e) => {
        const btn = e.relatedTarget;
        const req = JSON.parse(btn.dataset.req);

        document.getElementById('modalSampleId').value = req.sample_id;
        document.getElementById('modalBuyerId').value = req.buyer_id;
        document.getElementById('modalStyleId').value = req.style_id;
        document.getElementById('modalReqSub').textContent = `${req.requisition_no} • ${req.style_code}`;

        if (req.logs && req.logs.length > 0) {
            const lastLog = req.logs[0];
            assignForm.pattern_master_id.value = lastLog.pattern_master_id || '';
            assignForm.sample_man_id.value = lastLog.sample_man_id || '';
        } else {
            assignForm.pattern_master_id.value = '';
            assignForm.sample_man_id.value = '';
        }

        assignForm.pattern_master_achievement.value = 0;
        assignForm.sample_man_achievement.value = 0;
        alertBox?.classList.add('d-none');
    });

    assignForm?.addEventListener('submit', async (e) => {
        e.preventDefault();
        alertBox?.classList.add('d-none');
        submitBtn.disabled = true;
        submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving...';

        try {
            const formData = new FormData(assignForm);
            const data = Object.fromEntries(formData.entries());

            const res = await fetch(`${BASE_URL}/merchandising/sample-planning`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(data)
            });

            const result = await res.json();
            if (result.success) {
                location.reload();
            } else {
                alertBox.textContent = result.message || 'Failed to save log';
                alertBox.className = 'alert alert-danger';
                alertBox.classList.remove('d-none');
            }
        } catch (err) {
            alertBox.textContent = 'A network error occurred.';
            alertBox.classList.remove('d-none');
        } finally {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="fas fa-save me-1"></i> Save';
        }
    });
});
