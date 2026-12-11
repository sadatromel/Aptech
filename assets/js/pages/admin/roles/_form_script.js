// Script for app/Views/admin/roles/_form_script.twig

(function () {
    const form = document.getElementById(window.roleForm.formId);
    if (!form) return;
    form.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = form.querySelector('[type="submit"]');
        btn.disabled = true;
        try {
            const res = await fetch(form.action, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify(Object.fromEntries(new FormData(form)))
            });
            let data = null;
            try { data = await res.json(); } catch (_) { /* non-JSON error page */ }
            if (!res.ok || !data || !data.success) {
                throw new Error((data && data.message) || 'The server answered ' + res.status + '. Nothing was changed.');
            }
            window.location.href = data.redirect || window.BASE_URL + '/admin/roles';
        } catch (err) {
            if (window.Swal) Swal.fire({ icon: 'error', title: window.roleForm.failTitle, text: err.message });
            else alert(err.message);
            btn.disabled = false;
        }
    });
})();
