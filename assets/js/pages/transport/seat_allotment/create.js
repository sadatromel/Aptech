// Script for app/Views/transport/seat_allotment/create.twig

document.addEventListener('DOMContentLoaded', function() {
    // Employee Search Logic
    const employeeSearch = document.getElementById('employeeSearch');
    const employeeResults = document.getElementById('employeeResults');
    const employeeId = document.getElementById('employeeId');

    employeeSearch.addEventListener('input', function() {
        const query = this.value;
        if (query.length < 2) {
            employeeResults.style.display = 'none';
            return;
        }

        fetch(`?page=employee_seat_allotment&action=search_employees&q=${encodeURIComponent(query)}`)
            .then(response => response.json())
            .then(data => {
                employeeResults.innerHTML = '';
                if (data.length > 0) {
                    data.forEach(emp => {
                        const item = document.createElement('a');
                        item.href = '#';
                        item.className = 'list-group-item list-group-item-action bg-dark text-white border-secondary';
                        item.innerHTML = `<strong>${emp.first_name} ${emp.last_name}</strong> <small class="text-muted">(${emp.employee_code})</small>`;
                        item.onclick = function(e) {
                            e.preventDefault();
                            employeeSearch.value = `${emp.first_name} ${emp.last_name}`;
                            employeeId.value = emp.employee_id;
                            employeeResults.style.display = 'none';
                        };
                        employeeResults.appendChild(item);
                    });
                    employeeResults.style.display = 'block';
                } else {
                    employeeResults.style.display = 'none';
                }
            });
    });

    document.addEventListener('click', function(e) {
        if (!employeeSearch.contains(e.target) && !employeeResults.contains(e.target)) {
            employeeResults.style.display = 'none';
        }
    });

    // Seat Map Generation Logic
    const vehicleSelect = document.getElementById('vehicleSelect');
    const visualizationPlaceholder = document.getElementById('vehicleVisualizationPlaceholder');
    const seatMap = document.getElementById('seatMap');
    const seatGrid = document.querySelector('.seat-grid');
    const selectedSeatText = document.getElementById('selectedSeatText');
    const seatNumberInput = document.getElementById('seatNumber');

    vehicleSelect.addEventListener('change', function() {
        if (this.value) {
            visualizationPlaceholder.style.display = 'none';
            seatMap.style.display = 'block';
            generateSeats(40); // Mocking 40 seats for now
        } else {
            visualizationPlaceholder.style.display = 'block';
            seatMap.style.display = 'none';
        }
    });

    function generateSeats(totalSeats) {
        seatGrid.innerHTML = '';
        // Add Driver Seat
        const driverRow = document.createElement('div');
        driverRow.className = 'w-100 d-flex justify-content-end mb-4';
        driverRow.innerHTML = '<div class="seat-item bg-secondary text-white border-0" style="cursor: default;">D</div>';
        seatGrid.appendChild(driverRow);

        for (let i = 1; i <= totalSeats; i++) {
            const seat = document.createElement('div');
            seat.className = 'seat-item seat-available';
            seat.textContent = i;
            seat.onclick = function() {
                selectSeat(this, i);
            };
            seatGrid.appendChild(seat);
        }
    }

    function selectSeat(element, number) {
        // Deselect previous
        const previous = document.querySelector('.seat-selected');
        if (previous) {
            previous.classList.remove('seat-selected');
            previous.classList.add('seat-available');
        }

        // Select new
        element.classList.remove('seat-available');
        element.classList.add('seat-selected');

        // Update Text
        selectedSeatText.textContent = 'Seat ' + number + ' selected';
        seatNumberInput.value = number;
    }
});
