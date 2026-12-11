// Script for app/Views/transport/routes/index.twig

document.addEventListener('DOMContentLoaded', function() {
    const editBtns = document.querySelectorAll('.edit-route-btn');
    const editForm = document.getElementById('editRouteForm');

    editBtns.forEach(btn => {
        btn.addEventListener('click', function() {
            const id = this.getAttribute('data-id');
            const name = this.getAttribute('data-name');
            const vehicle = this.getAttribute('data-vehicle');
            const start = this.getAttribute('data-start');
            const end = this.getAttribute('data-end');
            const distance = this.getAttribute('data-distance');
            const duration = this.getAttribute('data-duration');
            const status = this.getAttribute('data-status');

            editForm.action = '?page=vehicle_routes&action=edit&id=' + id;
            document.getElementById('edit_route_name').value = name;
            document.getElementById('edit_vehicle_id').value = vehicle;
            document.getElementById('edit_start_location').value = start;
            document.getElementById('edit_end_location').value = end;
            document.getElementById('edit_distance').value = distance;
            document.getElementById('edit_duration').value = duration;
            document.getElementById('edit_status').value = status;
        });
    });
});
