// Script for app/Views/visitor/visitor_log.twig

$(document).ready(function() {
    // Initialize DataTables if available
    if ($.fn.DataTable) {
        $('#visitorTable').DataTable({
            "order": [[ 6, "desc" ]]
        });
    }
});
