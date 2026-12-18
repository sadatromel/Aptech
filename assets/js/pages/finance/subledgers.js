// Script for app/Views/finance/subledgers.twig: fills the Receive / Pay dialog
// from the button that opened it (its form action, title and outstanding amount).
document.getElementById('settleModal').addEventListener('show.bs.modal', function (e) {
    var b = e.relatedTarget;
    if (!b) {
        return;
    }
    var outstanding = parseFloat(b.dataset.outstanding || '0');
    document.getElementById('settleForm').action = b.dataset.action;
    document.getElementById('settleTitle').textContent = b.dataset.title;
    document.getElementById('settleAccountLabel').textContent = b.dataset.label;
    document.getElementById('settleOutstanding').textContent = outstanding.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    var amount = document.getElementById('settleAmount');
    amount.max = outstanding.toFixed(2);
    amount.value = outstanding.toFixed(2);
});
