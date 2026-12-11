// Script for app/Views/inventory/control.twig

function printItemBarcode() {
    const val = document.getElementById('barcodeItemSelect').value;
    if (!val) {
        alert("Please select an item first!");
        return;
    }

    const url = window.BASE_URL + "/inventory/control/barcode?item_id=" + val;
    const preview = document.getElementById('barcodePreviewArea');
    const frame = document.getElementById('barcodeFrame');

    $(preview).removeClass('d-none');
    frame.src = url;
}
