// Script for app/Views/layouts/list_page.twig

// Quick search: hide table rows whose text does not contain the query.
document.querySelectorAll('[data-table-search]').forEach(function (input) {
    var rows = document.querySelectorAll(input.dataset.tableSearch + ' tbody tr');
    input.addEventListener('input', function () {
        var query = input.value.toLowerCase().trim();
        rows.forEach(function (row) {
            if (row.cells.length === 1) return; // the "nothing found" row
            row.style.display = row.textContent.toLowerCase().indexOf(query) === -1 ? 'none' : '';
        });
    });
});
