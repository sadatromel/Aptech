// Script for app/Views/inventory/transactions.twig

function setQc(val, btn) {
    document.getElementById('qcRequiredField').value = val;
    // Toggle active state classes
    $(btn).addClass('active').siblings().removeClass('active');
}
