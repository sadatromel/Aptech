// Script for app/Views/production/planning/create.twig

document.getElementById('createPlanForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    const data = Object.fromEntries(formData.entries());

    try {
        const response = await fetch(window.BASE_URL + '/production/planning/store', {
            method: 'POST',
            headers: {'Content-Type': 'application/json'},
            body: JSON.stringify(data)
        });
        const result = await response.json();

        if (result.success) {
            window.location.href = window.BASE_URL + '/production/planning';
        } else {
            const fieldErrors = result.errors ? Object.values(result.errors).flat().join('\n') : '';
            alert('Error: ' + (result.message || fieldErrors || 'Unknown error'));
        }
    } catch(err) {
        console.error(err);
        alert('System error occurred');
    }
});
