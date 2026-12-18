// Script for app/Views/inventory/store_requisitions/index.twig

document.addEventListener('DOMContentLoaded', () => {
    if (typeof jQuery !== 'undefined' && $.fn.DataTable) {
        $('#requisitionsTable').DataTable({
            order: [[1, 'desc']],
            pageLength: 25,
            language: {
                search: "",
                searchPlaceholder: "Search requisitions..."
            }
        });
    }
});
