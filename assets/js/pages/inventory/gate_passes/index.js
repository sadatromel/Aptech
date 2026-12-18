// Script for app/Views/inventory/gate_passes/index.twig

$(document).ready(function() {
    if ($('#gatePassTable tbody tr:not(.text-center)').length > 0) {
        $('#gatePassTable').DataTable({
            "pageLength": 10,
            "ordering": false, /* Preserving server-side order initially */
            "language": {
                "search": "",
                "searchPlaceholder": "Search passes..."
            },
            "dom": "<'row mb-3'<'col-md-6'l><'col-md-6 d-flex justify-content-end'f>>" +
                   "<'row'<'col-md-12'tr>>" +
                   "<'row mt-3'<'col-md-5'i><'col-md-7'p>>"
        });
        $('.dataTables_filter input').addClass('form-control shadow-sm rounded-pill');
    }
});

// Handle clearing the session flashes logic from client side if needed/desired
setTimeout(() => { $('.alert').alert('close'); }, 5000);
