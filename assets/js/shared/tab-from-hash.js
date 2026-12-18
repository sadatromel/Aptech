// Opens the Bootstrap tab named by the URL hash (page#audit-pane shows the tab
// whose data-bs-target is #audit-pane), so a form can redirect back to the
// tab it was posted from. Clicking a tab updates the hash without scrolling.
(function () {
    function show(hash) {
        if (!hash || hash.length < 2 || typeof bootstrap === 'undefined') {
            return;
        }
        var trigger = document.querySelector('[data-bs-toggle="tab"][data-bs-target="' + CSS.escape(hash) + '"]');
        if (trigger) {
            bootstrap.Tab.getOrCreateInstance(trigger).show();
        }
    }
    document.addEventListener('DOMContentLoaded', function () {
        show(window.location.hash);
        document.querySelectorAll('[data-bs-toggle="tab"][data-bs-target^="#"]').forEach(function (el) {
            el.addEventListener('shown.bs.tab', function () {
                history.replaceState(null, '', el.getAttribute('data-bs-target'));
            });
        });
    });
})();
