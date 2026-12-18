// Script for app/Views/admin/setup/configuration.twig

document.addEventListener('DOMContentLoaded', function() {

    // Refresh Configuration Button
    document.getElementById('refreshBtn').addEventListener('click', function() {
        // Reload the page to refresh content
         const btn = this;
         const originalContent = btn.innerHTML;
         btn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> Refreshing...';
         btn.disabled = true;

         setTimeout(() => {
             location.reload();
         }, 500);
    });

});
