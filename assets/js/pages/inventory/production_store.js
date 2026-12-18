// Script for app/Views/inventory/production_store.twig: points the "Sell
// leftover" dialog at the leftover whose Sold button opened it.
document.getElementById('leftoverSaleModal').addEventListener('show.bs.modal', function (e) {
    if (e.relatedTarget && e.relatedTarget.dataset.action) {
        document.getElementById('leftoverSaleForm').action = e.relatedTarget.dataset.action;
    }
});
