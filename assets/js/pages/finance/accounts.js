// Script for app/Views/finance/accounts.twig

// Opens the opening-balance dialog for the account on the button (data-id, data-name,
// data-side, data-amount: its current opening balance, if any)
function openOpeningModal(btn) {
    document.getElementById('openingAccountId').value = btn.dataset.id;
    document.getElementById('openingAccountName').value = btn.dataset.name;
    document.getElementById('openingSide').value = btn.dataset.side || 'debit';
    document.getElementById('openingAmount').value = btn.dataset.amount || '';
    var modal = new bootstrap.Modal(document.getElementById('openingBalanceModal'));
    modal.show();
}

// Local search filtering for daybook table
document.getElementById('daybookSearch').addEventListener('keyup', function() {
    var val = this.value.toLowerCase();
    var rows = document.querySelectorAll('#daybook-pane tbody tr');
    rows.forEach(function(row) {
        if(row.innerText.toLowerCase().indexOf(val) > -1) {
            row.style.display = '';
        } else {
            row.style.display = 'none';
        }
    });
});
