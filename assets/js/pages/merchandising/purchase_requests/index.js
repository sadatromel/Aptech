// Script for app/Views/merchandising/purchase_requests/index.twig

// Calculate item total
function calculateItemTotal(input) {
    const row = input.closest('.item-row');
    const quantity = parseFloat(row.querySelector('input[name="quantity"]').value) || 0;
    const price = parseFloat(row.querySelector('input[name="unit_price"]').value) || 0;
    const total = quantity * price;
    row.querySelector('input[name="total_price"]').value = total.toFixed(2);
}

// View PR function
function viewPR(prId) {
    fetch(`${window.BASE_URL}/merchandising/purchase-requests/${prId}`, {
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.error) {
            alert(data.error);
            return;
        }
        // Show PR details in a modal (simplified for now)
        alert(`Purchase Request Details:\n\nPR Number: ${data.data.pr_number}\nItem: ${data.data.item_name}\nQuantity: ${data.data.quantity}\nStatus: ${data.data.status}`);
    })
    .catch(error => console.error('Error:', error));
}

// Approve PR function
function approvePR(prId) {
    const newStatus = prompt(`Update Purchase Request ID: ${prId}\n\nEnter new status (submitted, approved, rejected, po_created or cancelled):`);
    if (newStatus) {
        fetch(`${window.BASE_URL}/merchandising/purchase-requests/${prId}/status`, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ status: newStatus })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert(data.message);
            }
        })
        .catch(error => console.error('Error:', error));
    }
}

// Delete PR function
function deletePR(prId) {
    if (confirm('Are you sure you want to delete this purchase request?')) {
        fetch(`${window.BASE_URL}/merchandising/purchase-requests/${prId}`, {
            method: 'DELETE',
            headers: {
                'X-Requested-With': 'XMLHttpRequest'
            }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                alert(data.message);
                location.reload();
            } else {
                alert(data.message);
            }
        })
        .catch(error => console.error('Error:', error));
    }
}

// Handle form submission
document.getElementById('addPRForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());

    fetch(window.BASE_URL + '/merchandising/purchase-requests', {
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
            alert(data.message);
            location.reload();
        } else if (data.errors) {
            alert('Validation errors: ' + JSON.stringify(data.errors));
        } else {
            alert(data.message);
        }
    })
    .catch(error => console.error('Error:', error));
});

// Set minimum date for required date
document.addEventListener('DOMContentLoaded', function() {
    const requiredDateInput = document.querySelector('input[name="required_date"]');
    if (requiredDateInput) {
        const today = new Date().toISOString().split('T')[0];
        requiredDateInput.min = today;
    }
});
