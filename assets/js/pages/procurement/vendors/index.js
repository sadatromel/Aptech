// Script for app/Views/procurement/vendors/index.twig

document.addEventListener('DOMContentLoaded', function () {
    // Import Excel modal trigger
    const btnImport = document.getElementById('btnImportExcel');
    if (btnImport) {
        btnImport.addEventListener('click', function () {
            const modal = new bootstrap.Modal(document.getElementById('importExcelModal'));
            modal.show();
        });
    }
});
