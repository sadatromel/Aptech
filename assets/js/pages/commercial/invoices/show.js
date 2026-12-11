// Script for app/Views/commercial/invoices/show.twig

document.querySelector('#paymentForm').addEventListener('submit', async (e) => {
    e.preventDefault();

    const formData = new FormData(e.target);
    const data = Object.fromEntries(formData.entries());

    try {
        const response = await fetch(window.BASE_URL + '/commercial/invoices/receive-payment/' + pageData.invoiceId, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(data)
        });

        const result = await response.json();
        if (result.success) {
            window.location.reload();
        } else {
            alert(result.message || 'Failed to apply payment');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An unexpected error occurred');
    }
});
