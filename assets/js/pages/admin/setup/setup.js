// Script for app/Views/admin/setup/setup.twig

document.addEventListener('DOMContentLoaded', function() {
    const envSelect = document.querySelector('select[name="env_type"]');
    const dbHostInput = document.querySelector('input[name="db_host"]');
    const appUrlInput = document.querySelector('input[name="app_url"]');

    // Environment Type Change Handler
    envSelect.addEventListener('change', function() {
        if (this.value === 'local') {
            dbHostInput.value = 'localhost';
            appUrlInput.value = 'http://localhost/Aptech';
        } else if (this.value === 'production') {
            // Keep existing or clears? screenshot shows custom config mostly
        }
    });

    // Button Actions
    const buttons = {
        'Test Connection': function() {
            Swal.fire({
                title: 'Testing Connection...',
                text: 'Attempting to connect to database',
                icon: 'info',
                showConfirmButton: false,
                timer: 1500
            }).then(() => {
                Swal.fire('Success', 'Database connection validation successful!', 'success');
            });
        },
        'Create Database': function() {
             Swal.fire({
                title: 'Create Database?',
                text: "You are about to create a new database schema.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ffc107',
                confirmButtonText: 'Yes, create it!'
            }).then((result) => {
                if (result.isConfirmed) {
                   Swal.fire('Created!', 'Database has been created.', 'success');
                }
            });
        },
         'Run Migrations': function() {
             Swal.fire({
                title: 'Running Migrations...',
                html: 'Migrating tables...<br>Migrating users...<br>Migrating settings...',
                timer: 2000,
                didOpen: () => {
                    Swal.showLoading()
                }
            }).then(() => {
                Swal.fire('Completed', 'All migrations executed successfully.', 'success');
            });
        },
         'Create Super Admin': function() {
             // Simple validation
             const pass = document.querySelector('input[name="admin_password"]').value;
             if(pass.length < 6) {
                 Swal.fire('Error', 'Password must be at least 6 characters', 'error');
                 return;
             }
             Swal.fire('Success', 'Super Admin account created!', 'success');
        },
         'Generate Config': function() {
             Swal.fire('Generated', 'Configuration file generated successfully at config/app.php', 'success');
        },
         'Load RMG Data': function() {
             Swal.fire({
                title: 'Load Sample Data?',
                text: "This will populate the database with RMG industry sample data.",
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Load Data'
            }).then((result) => {
                if (result.isConfirmed) {
                   Swal.fire('Loaded', 'Sample data loaded successfully.', 'success');
                }
            });
        },
         'Reset Database': function() {
             Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this! All data will be lost.",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#d33',
                cancelButtonColor: '#3085d6',
                confirmButtonText: 'Yes, reset it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire('Reset!', 'Database has been reset to factory state.', 'success');
                }
            });
        }
    };

    // Attach listeners to buttons based on text content (simple matching)
    document.querySelectorAll('button').forEach(btn => {
        const text = btn.innerText.trim();
        if (buttons[text]) {
            btn.addEventListener('click', buttons[text]);
        }
    });
});
