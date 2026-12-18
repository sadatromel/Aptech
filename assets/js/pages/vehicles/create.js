// Script for app/Views/vehicles/create.twig

document.addEventListener('DOMContentLoaded', function() {
    const capacityInput = document.getElementById('capacity');
    const vehicleNumberInput = document.getElementById('vehicle_number');
    const licensePlateInput = document.getElementById('license_plate');

    // Sync Reg Number to License Plate (since UI hides it)
    vehicleNumberInput.addEventListener('input', function() {
        licensePlateInput.value = this.value; // Simple sync
    });

    // Seat Preview Logic
    function updateSeatLayout() {
        const seats = parseInt(capacityInput.value) || 0;
        const preview = document.getElementById('seatPreview');

        if (seats <= 0) {
            preview.innerHTML = '<span class="placeholder-text">Enter seats to view layout</span>';
            return;
        }

        preview.innerHTML = '';

        // Layout params
        let cols = 4; // Default sedan/van
        if (seats > 10) cols = 4; // Bus usually 2-2

        const grid = document.createElement('div');
        grid.className = 'seat-grid';
        grid.style.gridTemplateColumns = `repeat(${cols}, 1fr)`;

        // Driver Seat (Visual only)
        const driverSeat = document.createElement('div');
        driverSeat.className = 'seat-item driver';
        driverSeat.innerHTML = '<i class="fas fa-steering-wheel"></i>';
        driverSeat.title = "Driver";
        // Place driver separately or in grid? Let's place at top

        // For simple grid, let's just loop
        for (let i = 1; i <= seats; i++) {
            const seat = document.createElement('div');
            seat.className = 'seat-item';
            seat.textContent = i;
            grid.appendChild(seat);
        }

        preview.appendChild(grid);
    }

    capacityInput.addEventListener('input', updateSeatLayout);
    updateSeatLayout(); // Init
});

function submitForm() {
    const form = document.getElementById('vehicleForm');
    // Manual validation if needed
    if (form.checkValidity()) {
        // Ensure license plate is filled
        document.getElementById('license_plate').value = document.getElementById('vehicle_number').value;
        form.submit();
    } else {
        form.reportValidity();
    }
}
