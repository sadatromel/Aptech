// Script for app/Views/admin/setup/backup.twig

// Create Backup
document.getElementById('createBackupBtn').addEventListener('click', function() {
    document.getElementById('backupProgress').style.display = 'block';

    fetch(window.BASE_URL + '/admin/setup/create_backup', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById('backupProgress').style.display = 'none';

        if (data.success) {
            location.reload();
        } else {
            alert(data.message || 'Error creating backup');
        }
    })
    .catch(error => {
        document.getElementById('backupProgress').style.display = 'none';
        console.error('Error:', error);
        alert('Error creating backup');
    });
});

// Create First Backup (same as above)
document.getElementById('createFirstBackupBtn')?.addEventListener('click', function() {
    document.getElementById('createBackupBtn').click();
});

// Delete Backup
document.querySelectorAll('.delete-backup').forEach(button => {
    button.addEventListener('click', function() {
        if (confirm('Are you sure you want to delete this backup?')) {
            const filename = this.dataset.filename;

            fetch(window.BASE_URL + '/admin/setup/delete_backup', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'filename=' + encodeURIComponent(filename)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Error deleting backup');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error deleting backup');
            });
        }
    });
});

// Restore Backup
let restoreFilename = '';
document.querySelectorAll('.restore-backup').forEach(button => {
    button.addEventListener('click', function() {
        restoreFilename = this.dataset.filename;
        document.getElementById('restoreFilename').textContent = restoreFilename;
        new bootstrap.Modal(document.getElementById('restoreModal')).show();
    });
});

document.getElementById('confirmRestoreBtn').addEventListener('click', function() {
    // Implement restore functionality
    alert('Restore functionality would be implemented here. This requires server-side script to restore the SQL file.');
    new bootstrap.Modal(document.getElementById('restoreModal')).hide();
});

// Backup Settings
document.getElementById('backupSettingsForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);

    // Save settings to configuration
    fetch(window.BASE_URL + '/admin/setup/save_config', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Backup settings saved successfully');
        } else {
            alert(data.message || 'Error saving settings');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error saving settings');
    });
});
