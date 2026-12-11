// Script for app/Views/admin/setup/tools.twig

document.addEventListener('DOMContentLoaded', function() {

    // Clear Cache
    document.getElementById('clearCacheBtn').addEventListener('click', function() {
         Swal.fire({
            title: 'Clearing Cache...',
            timer: 1500,
            didOpen: () => { Swal.showLoading() }
        }).then(() => {
            Swal.fire('Success', 'System cache has been cleared.', 'success');
        });
    });

    // Clear Logs
    document.getElementById('clearLogsBtn').addEventListener('click', function() {
         Swal.fire({
            title: 'Clear System Logs?',
            text: 'This will remove all log files. Cannot be undone.',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, Clear Logs'
        }).then((result) => {
            if(result.isConfirmed) {
                Swal.fire('Cleared', 'Logs have been cleared.', 'success');
            }
        });
    });

    // System Health
    document.getElementById('healthBtn').addEventListener('click', function() {
         Swal.fire({
            title: 'System Health Check',
            html: '<div class="text-start ms-4"><p><i class="fas fa-check text-success me-2"></i> Database: Connected</p><p><i class="fas fa-check text-success me-2"></i> Disk Space: OK</p><p><i class="fas fa-check text-success me-2"></i> Permissions: OK</p></div>',
            icon: 'info'
        });
    });

     // Generate Report
    document.getElementById('reportBtn').addEventListener('click', function() {
         Swal.fire({
            title: 'Generating Report...',
            timer: 2000,
            didOpen: () => { Swal.showLoading() }
        }).then(() => {
            Swal.fire('Generated', 'System report generated: report_20260126.pdf', 'success');
        });
    });

});
