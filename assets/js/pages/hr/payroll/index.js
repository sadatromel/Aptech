// Script for app/Views/hr/payroll/index.twig

document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.approve-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if(confirm('Approve this payroll record?')) {
                apiCall(window.BASE_URL + '/hr/payroll/' + this.dataset.id + '/approve');
            }
        });
    });

    document.querySelectorAll('.pay-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if(confirm('Mark this record as Paid?')) {
                apiCall(window.BASE_URL + '/hr/payroll/' + this.dataset.id + '/pay');
            }
        });
    });

     document.querySelectorAll('.delete-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            if(confirm('Delete this payroll record?')) {
                apiCall(window.BASE_URL + '/hr/payroll/' + this.dataset.id + '/destroy');
            }
        });
    });

    function apiCall(url) {
        fetch(url, { method: 'POST' })
            .then(res => res.json())
            .then(data => {
                if(data.success) location.reload();
                else alert(data.message || 'Error');
            });
    }
});
