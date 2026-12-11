// Script for app/Views/admin/setup/backups.twig

document.addEventListener('DOMContentLoaded', function() {

    // Manual Backup
    document.getElementById('manualBackupBtn').addEventListener('click', function() {
          Swal.fire({
            title: 'Creating Backup...',
            text: 'Please wait while the database backup is being generated.',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading()
            },
            timer: 2000
        }).then(() => {
            Swal.fire({
                icon: 'success',
                title: 'Backup Created!',
                text: 'backup_2026_01_26_manual.sql has been created successfully.',
            });
        });
    });

    // Restore Backup
    document.getElementById('restoreBtn').addEventListener('click', function() {
        const fileInput = document.querySelector('input[name="backup_file"]');
        if (fileInput.files.length === 0) {
             Swal.fire('Error', 'Please select a backup file first.', 'error');
             return;
        }

         Swal.fire({
            title: 'Are you sure?',
            text: "This will OVERWRITE your current database. This action cannot be undone!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, Restore Database!'
        }).then((result) => {
            if (result.isConfirmed) {
                 Swal.fire({
                    title: 'Restoring...',
                    text: 'Restoring database from backup file...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading()
                    },
                    timer: 3000
                }).then(() => {
                    Swal.fire('Restored!', 'Database has been successfully restored.', 'success');
                });
            }
        });
    });

    // Save Settings
    document.getElementById('autoBackupForm').addEventListener('submit', function(e) {
        e.preventDefault();
         Swal.fire({
            icon: 'success',
            title: 'Settings Saved',
            text: 'Automated backup settings have been updated.',
            timer: 1500,
            showConfirmButton: false
        });
    });
});
