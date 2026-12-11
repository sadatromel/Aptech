// Script for app/Views/hr/employees/create.twig

// Basic form submission handler with native validation check
document.getElementById('createEmployeeForm').addEventListener('submit', function(e) {
    if (!this.checkValidity()) {
        e.preventDefault();
        e.stopPropagation();
    }
    this.classList.add('was-validated');
});
