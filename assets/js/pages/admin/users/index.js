// Script for app/Views/admin/users/index.twig

// Search functionality
document.getElementById('userSearch').addEventListener('input', function() {
    const searchTerm = this.value.toLowerCase();
    const rows = document.querySelectorAll('#usersTable tbody tr');

    rows.forEach(row => {
        const name = row.dataset.name || '';
        const email = row.dataset.email || '';
        const role = row.dataset.role || '';
        const matches = name.includes(searchTerm) || email.includes(searchTerm) || role.includes(searchTerm);
        row.style.display = matches ? '' : 'none';
    });
});

// Filter functionality
document.getElementById('roleFilter').addEventListener('change', applyFilters);
document.getElementById('statusFilter').addEventListener('change', applyFilters);

function applyFilters() {
    const roleFilter = document.getElementById('roleFilter').value;
    const statusFilter = document.getElementById('statusFilter').value;
    const rows = document.querySelectorAll('#usersTable tbody tr');

    rows.forEach(row => {
        let show = true;

        if (roleFilter) {
            // Check role filter logic here
        }

        if (statusFilter) {
            const statusBadge = row.querySelector('.status-badge');
            if (statusBadge && !statusBadge.classList.contains('status-' + statusFilter)) {
                show = false;
            }
        }

        row.style.display = show ? '' : 'none';
    });
}

function resetFilters() {
    document.getElementById('userSearch').value = '';
    document.getElementById('roleFilter').value = '';
    document.getElementById('statusFilter').value = '';
    document.querySelectorAll('#usersTable tbody tr').forEach(row => {
        row.style.display = '';
    });
}


// Access Applications Logic
function approveApp(app) {
    document.getElementById('appId').value = app.id;
    document.getElementById('appFullName').value = app.full_name;
    document.getElementById('appEmail').value = app.email;
    document.getElementById('appEmployeeId').value = app.employee_id;
    document.getElementById('appDesignation').value = app.designation;
    document.getElementById('appUnit').value = app.unit;

    // Auto-generate username suggestion (e.g. first.last or email prefix)
    const username = app.email.split('@')[0];
    document.getElementById('appUsername').value = username;

    // Set profile image
    const img = document.getElementById('appProfileParams');
    if (app.profile_photo) {
        img.src = app.profile_photo;
    } else {
        // Fallback or placeholder
        img.src = "https://ui-avatars.com/api/?name=" + encodeURIComponent(app.full_name) + "&background=random";
    }

    new bootstrap.Modal(document.getElementById('approveAppModal')).show();
}

document.getElementById('approveAppForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const password = document.getElementById('appPassword').value;
    const confirm = document.getElementById('appConfirmPassword').value;

    if (password !== confirm) {
        alert('Passwords do not match');
        return;
    }

    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());

    try {
        const response = await fetch(window.BASE_URL + '/admin/access_applications/approve', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();

        if (result.success) {
            alert(result.message);
            location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error(error);
        alert('An error occurred');
    }
});

async function rejectApp(id) {
    if (!confirm('Are you sure you want to reject this application?')) return;

    try {
        const response = await fetch(`${window.BASE_URL}/admin/access_applications/reject?id=${id}`, { method: 'POST' });
        // Handle response...
        const result = await response.json();
        if (result.success) {
            alert(result.message);
            location.reload();
        } else {
            alert('Error: ' + result.message);
        }
    } catch (error) {
        console.error(error);
        alert('Error rejecting application');
    }
}


// Edit user
// Edit user
async function editUser(userId) {
    try {
        // Use 'show' to get JSON data for the modal, 'edit' returns a full HTML page
        const response = await fetch(`${window.BASE_URL}/admin/users/show?id=${userId}`);
        const result = await response.json();

        if (result.data) {
            const user = result.data;
            document.getElementById('editUserId').value = user.user_id;
            document.getElementById('editFirstName').value = user.first_name;
            document.getElementById('editLastName').value = user.last_name;
            document.getElementById('editEmail').value = user.email;
            document.getElementById('editRole').value = user.role_id;

            new bootstrap.Modal(document.getElementById('editUserModal')).show();
        }
    } catch (error) {
        console.error(error);
        alert('Failed to load user data');
    }
}

// Update user
document.getElementById('editUserForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    const userId = data.user_id;
    delete data.user_id;

    try {
        // Map 'update' to 'edit' with POST as per index.php routing
        const response = await fetch(`${window.BASE_URL}/admin/users/edit?id=${userId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();
        if (result.success) {
            alert('User updated successfully!');
            location.reload();
        } else {
            alert('Error: ' + (result.message || 'Failed to update user'));
        }
    } catch (error) {
        alert('An error occurred while updating the user');
        console.error(error);
    }
});

// Reset password
function resetPassword(userId, userName) {
    document.getElementById('resetUserId').value = userId;
    new bootstrap.Modal(document.getElementById('resetPasswordModal')).show();
}

document.getElementById('resetPasswordForm').addEventListener('submit', async function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());
    const userId = document.getElementById('resetUserId').value;

    try {
        const response = await fetch(`${window.BASE_URL}/admin/users/reset_password?id=${userId}`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(data)
        });

        const result = await response.json();
        if (result.success) {
            alert('Password reset successfully!');
            bootstrap.Modal.getInstance(document.getElementById('resetPasswordModal')).hide();
        } else {
            alert('Error: ' + (result.message || 'Failed to reset password'));
        }
    } catch (error) {
        alert('An error occurred while resetting the password');
        console.error(error);
    }
});

// Event Delegation for Dynamic Tables
// User Actions Scripts (Event Delegation for Dynamic Tables)
    document.addEventListener('click', function(e) {
        // Toggle Status
        const toggleBtn = e.target.closest('.btn-toggle-status');
        if (toggleBtn) {
            const userId = toggleBtn.dataset.userId;
            const currentStatus = toggleBtn.dataset.currentStatus;
            toggleStatus(userId, currentStatus);
        }

        // Delete User
        const deleteBtn = e.target.closest('.btn-delete-user');
        if (deleteBtn) {
            const userId = deleteBtn.dataset.userId;
            const userName = deleteBtn.dataset.userName;
            deleteUser(userId, userName);
        }
    });

    // Toggle user status
    async function toggleStatus(userId, currentStatus) {
        const newStatus = currentStatus === 'active' ? 'inactive' : 'active';

        if (!confirm(`Are you sure you want to change user status to ${newStatus}?`)) {
            return;
        }

        try {
            const response = await fetch(`${window.BASE_URL}/admin/users/toggle_status`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id=${userId}`
            });

            const result = await response.json();
            if (result.success) {
                alert(result.message);
                location.reload();
            } else {
                alert('Error: ' + result.message);
            }
        } catch (error) {
            alert('An error occurred while changing user status');
            console.error(error);
        }
    }

    // Delete user
    async function deleteUser(userId, userName) {
        if (!confirm(`Are you sure you want to delete ${userName}? This action cannot be undone.`)) {
            return;
        }

        try {
            const response = await fetch(`${window.BASE_URL}/admin/users/delete`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `id=${userId}`
            });

            const result = await response.json();
            if (result.success) {
                alert(result.message);
                location.reload();
            } else {
                alert('Error: ' + result.message);
            }
        } catch (error) {
            alert('An error occurred while deleting the user');
            console.error(error);
        }
    }

    // View user details
    async function viewUser(userId) {
        try {
            const response = await fetch(`${window.BASE_URL}/admin/users/show?id=${userId}`);
            const result = await response.json();

            if (result.data) {
                const user = result.data;
                document.getElementById('viewUserName').textContent = user.first_name + ' ' + user.last_name;
                document.getElementById('viewUserEmail').textContent = user.email;
                document.getElementById('viewUserRole').textContent = user.role_name;
                document.getElementById('viewUserStatus').textContent = user.status;
                document.getElementById('viewUserCreated').textContent = user.created_at;
                document.getElementById('viewUserLogin').textContent = user.last_login || 'Never';

                new bootstrap.Modal(document.getElementById('viewUserModal')).show();
            }
        } catch (error) {
            console.error(error);
            alert('Failed to load user data');
        }
    }
