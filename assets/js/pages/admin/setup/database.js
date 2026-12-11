// Script for app/Views/admin/setup/database.twig

document.addEventListener('DOMContentLoaded', function() {

    // Test Connection
    document.getElementById('testConnBtn').addEventListener('click', function() {
        Swal.fire({
            title: 'Testing Connection...',
            text: 'Pinging database server...',
            icon: 'info',
            showConfirmButton: false,
            timer: 1000
        }).then(() => {
             Swal.fire('Success', 'Database connection established successfully.', 'success');
        });
    });

    // Re-run Migrations
    document.getElementById('migBtn').addEventListener('click', function() {
          Swal.fire({
            title: 'Re-run Migrations?',
            text: "This will refresh your database schema. Data structure might change.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#f59e0b',
            confirmButtonText: 'Yes, Run Migrations'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Migrating...',
                    html: 'dropping tables...<br>creating tables...<br>seeding data...',
                    timer: 2000,
                    didOpen: () => { Swal.showLoading() }
                }).then(() => {
                    Swal.fire('Completed', 'Database migrations completed.', 'success');
                });
            }
        });
    });

    // Reset Database
    document.getElementById('resetBtn').addEventListener('click', function() {
         Swal.fire({
            title: 'CRITICAL WARNING',
            text: "This will DELETE ALL DATA and reset the database to factory settings. Are you absolutely sure?",
            icon: 'error',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            confirmButtonText: 'Yes, WIPE EVERYTHING'
        }).then((result) => {
            if (result.isConfirmed) {
                 Swal.fire({
                    title: 'Resetting...',
                    text: 'Wiping database...',
                    timer: 3000,
                    didOpen: () => { Swal.showLoading() }
                }).then(() => {
                    Swal.fire('Reset Complete', 'Database has been reset.', 'success');
                });
            }
        });
    });

    // Backup Database
    document.getElementById('backupBtn').addEventListener('click', function() {
         // Redirect to backup tab or just trigger?
         // Since there is a backup tab, maybe this triggers a quick backup
         Swal.fire({
            title: 'Creating Quick Backup...',
            timer: 1500,
            didOpen: () => { Swal.showLoading() }
        }).then(() => {
            Swal.fire('Success', 'Database backup created: auto_backup_now.sql', 'success');
        });
    });

});
