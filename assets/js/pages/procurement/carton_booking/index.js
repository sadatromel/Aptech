// Script for app/Views/procurement/carton_booking/index.twig

function updateCbmPreview() {
    const lengthInput = document.getElementById('length_input');
    const widthInput = document.getElementById('width_input');
    const heightInput = document.getElementById('height_input');
    const unitInput = document.getElementById('unit_input');
    const qtyInput = document.getElementById('qty_input');
    const cbmPreview = document.getElementById('cbm_preview');

    if (!lengthInput || !widthInput || !heightInput || !unitInput || !qtyInput || !cbmPreview) return;

    const l = parseFloat(lengthInput.value) || 0;
    const w = parseFloat(widthInput.value) || 0;
    const h = parseFloat(heightInput.value) || 0;
    const u = unitInput.value;
    const q = parseInt(qtyInput.value) || 1;

    let cbm = 0;
    if (u === 'cm') {
        cbm = (l * w * h) / 1000000.0;
    } else if (u === 'in') {
        cbm = (l * w * h) / 61023.7;
    } else if (u === 'mm') {
        cbm = (l * w * h) / 1000000000.0;
    }

    const totalCbm = cbm * q;
    cbmPreview.innerHTML = `Single CBM: <strong>${cbm.toFixed(4)}</strong> | Total Booking Volume: <strong class="text-primary">${totalCbm.toFixed(4)} CBM</strong>`;
}

async function deleteBooking(id) {
    if (!confirm('Are you sure you want to delete this booking?')) return;

    try {
        const response = await fetch(`${window.BASE_URL}/procurement/carton-booking/${id}`, {
            method: 'DELETE',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
            }
        });

        const result = await response.json();

        if (result.success) {
            window.location.reload();
        } else {
            alert(result.message || 'Failed to delete booking');
        }
    } catch (error) {
        console.error('Error:', error);
        alert('An error occurred');
    }
}
