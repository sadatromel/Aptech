// Script for app/Views/finance/accounts.twig

function openOpeningModal(id, name) {
    document.getElementById('openingAccountId').value = id;
    document.getElementById('openingAccountName').value = name;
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
