// Script for app/Views/cutting/index.twig

// Generic search filter
function filterTable(inputId, tableId) {
    document.getElementById(inputId)?.addEventListener('keyup', function() {
        const term = this.value.toLowerCase();
        document.querySelectorAll('#' + tableId + ' tbody tr').forEach(row => {
            row.style.display = row.innerText.toLowerCase().includes(term) ? '' : 'none';
        });
    });
}
filterTable('planSearch', 'plansTable');
filterTable('markerSearch', 'markersTable');
filterTable('bundleSearch', 'bundlesTable');

// Open update plan modal
function openUpdatePlan(planId, currentStatus, currentQty) {
    const form = document.getElementById('updatePlanForm');
    form.action = window.BASE_URL + '/cutting/plans/' + planId + '/update-status';
    form.querySelector('[name="status"]').value = currentStatus;
    document.getElementById('updateCompletedQty').value = currentQty;
    new bootstrap.Modal(document.getElementById('updatePlanModal')).show();
}
