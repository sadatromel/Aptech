// Script for app/Views/master_library/store_location/index.twig

document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('keyup', function () {
            const query = this.value.toLowerCase().trim();
            const rows  = document.querySelectorAll('#tableBody tr');
            rows.forEach(row => {
                if (row.cells.length === 1 && row.cells[0].colSpan === 8) return;
                const code = row.cells[0].textContent.toLowerCase();
                const name = row.cells[1].textContent.toLowerCase();
                const factory = row.cells[2].textContent.toLowerCase();
                const store = row.cells[3].textContent.toLowerCase();
                if (code.includes(query) || name.includes(query) || factory.includes(query) || store.includes(query)) {
                    row.style.setProperty('display', '', 'important');
                } else {
                    row.style.setProperty('display', 'none', 'important');
                }
            });
        });
    }
});
