// Script for app/Views/admin/setup/wizard.twig

let currentStep = pageData.step;

function goToStep(step) {
    document.querySelectorAll('.wizard-step').forEach(el => el.classList.remove('active'));
    document.querySelectorAll('.step').forEach((el, index) => {
        el.classList.remove('active');
        if (index < step - 1) {
            el.classList.add('completed');
        }
    });
    document.getElementById('step' + step).classList.add('active');
    document.querySelector('.step[data-step="' + step + '"]').classList.add('active');
    currentStep = step;
}

// Step 1: Proceed to Step 2
document.getElementById('proceedToStep2').addEventListener('click', function() {
    // Check if all requirements pass
    const hasFailures = pageData.hasFailures;

    if (hasFailures) {
        alert('Please fix all failed requirements before proceeding.');
        return;
    }

    goToStep(2);
});

// Step 2: Database Configuration
document.getElementById('dbConfigForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    formData.append('step', 2);

    fetch(window.BASE_URL + '/admin/setup/install', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            goToStep(3);
        } else {
            alert(data.message || 'Database connection failed');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error testing database connection');
    });
});

// Step 3: Admin Account
document.getElementById('adminForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const password = document.getElementById('admin_password').value;
    const confirmPassword = document.getElementById('admin_confirm_password').value;

    if (password !== confirmPassword) {
        alert('Passwords do not match');
        return;
    }

    if (password.length < 8) {
        alert('Password must be at least 8 characters long');
        return;
    }

    const formData = new FormData(this);
    formData.append('step', 3);

    fetch(window.BASE_URL + '/admin/setup/install', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            goToStep(4);
        } else {
            alert(data.message || 'Error creating admin account');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Error creating admin account');
    });
});
