// Script for app/Views/admin/users/create.twig

// Password Toggle Functionality
function togglePassword(inputId) {
    const input = document.getElementById(inputId);
    const icon = event.currentTarget.querySelector('i');

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

document.getElementById('registerUserForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const form = this;
    const btn = document.getElementById('submitBtn');
    const normalState = btn.querySelector('.normal-state');
    const loadingState = btn.querySelector('.loading-state');

    // Basic Client-side Validation
    if (!form.checkValidity()) {
        e.stopPropagation();
        form.classList.add('was-validated');

        // Find first invalid field
        const firstInvalid = form.querySelector(':invalid');
        if (firstInvalid) {
            const fieldName = firstInvalid.getAttribute('placeholder') || firstInvalid.name;
            Toast.fire({
                icon: 'warning',
                title: 'Please check your input',
                text: `The ${fieldName} field is invalid or missing.`
            });
            firstInvalid.focus();
        }
        return;
    }

    // Set Loading State
    btn.disabled = true;
    normalState.classList.add('d-none');
    loadingState.classList.remove('d-none');

    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());

    fetch(window.BASE_URL + '/admin/users/store', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify(data)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            Swal.fire({
                title: 'Success!',
                text: 'User account created successfully.',
                icon: 'success',
                confirmButtonColor: '#4e54c8',
                confirmButtonText: 'Great!'
            }).then((result) => {
                if (result.isConfirmed) {
                    window.location.href = window.BASE_URL + '/admin/users';
                }
            });
            form.reset();
        } else {
            // Show Error
            Swal.fire({
                title: 'Error!',
                text: data.message || 'Something went wrong.',
                icon: 'error',
                confirmButtonColor: '#d33'
            });
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            title: 'System Error',
            text: 'A network error occurred. Please try again.',
            icon: 'error',
            confirmButtonColor: '#d33'
        });
    })
    .finally(() => {
        // Reset Button State
        btn.disabled = false;
        normalState.classList.remove('d-none');
        loadingState.classList.add('d-none');
    });
});

// Toast Configuration
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 3000,
    timerProgressBar: true,
    didOpen: (toast) => {
        toast.addEventListener('mouseenter', Swal.stopTimer)
        toast.addEventListener('mouseleave', Swal.resumeTimer)
    }
});
