// Script for app/Views/inventory/item_master.twig

$(document).ready(function() {
    $('#itemsTable').DataTable({
        order: [[0, 'desc']],
        pageLength: 10
    });
});
