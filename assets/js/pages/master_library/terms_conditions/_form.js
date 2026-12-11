// Script for app/Views/master_library/terms_conditions/_form.twig

// Term codes: upper-case letters, digits, dash and underscore only
document.getElementById('term_code').addEventListener('input', function () {
    this.value = this.value.toUpperCase().replace(/[^A-Z0-9\-_]/g, '');
});

// Effective To cannot be before Effective From
document.getElementById('termForm').addEventListener('submit', function (e) {
    var from = document.getElementById('effective_from').value;
    var to = document.getElementById('effective_to').value;
    if (from && to && to < from) {
        e.preventDefault();
        alert('Effective To date cannot be earlier than Effective From date.');
        document.getElementById('effective_to').focus();
    }
});
