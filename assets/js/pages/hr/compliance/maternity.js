// Script for app/Views/hr/compliance/maternity.twig

function approveCase(id) {
    Swal.fire({
        title: 'Approve Maternity Case?',
        text: 'This will authorize the calculation parameters and enable payouts.',
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#2ecc71',
        confirmButtonText: 'Yes, Approve'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(window.BASE_URL + '/hr/rmg-compliance/maternity/' + id + '/approve', {
                method: 'POST'
            }).then(response => response.json())
            .then(data => {
                if(data.success) {
                    Swal.fire('Approved!', 'The case has been authorized.', 'success')
                    .then(() => location.reload());
                } else {
                    Swal.fire('Failed!', 'Approval failed.', 'error');
                }
            });
        }
    });
}

function payout(id, installment) {
    Swal.fire({
        title: 'Confirm Payment?',
        text: 'Are you sure you want to record the payout for ' + (installment === 1 ? '1st Half' : '2nd Half') + '?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#2ecc71',
        confirmButtonText: 'Confirm Payout'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(window.BASE_URL + '/hr/rmg-compliance/maternity/' + id + '/payout?installment=' + installment, {
                method: 'POST'
            }).then(response => response.json())
            .then(data => {
                if(data.success) {
                    Swal.fire('Paid!', 'The payment has been successfully recorded in the ledger.', 'success')
                    .then(() => location.reload());
                } else {
                    Swal.fire('Failed!', 'Payment registration failed.', 'error');
                }
            });
        }
    });
}

function deleteCase(id) {
    Swal.fire({
        title: 'Delete Maternity Case?',
        text: 'This action is permanent and will delete all payment history for this case!',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#d33',
        confirmButtonText: 'Yes, Delete'
    }).then((result) => {
        if (result.isConfirmed) {
            fetch(window.BASE_URL + '/hr/rmg-compliance/maternity/' + id, {
                method: 'DELETE'
            }).then(response => response.json())
            .then(data => {
                if(data.success) {
                    Swal.fire('Deleted!', 'Maternity case deleted.', 'success')
                    .then(() => location.reload());
                } else {
                    Swal.fire('Failed!', 'Failed to delete case.', 'error');
                }
            });
        }
    });
}
