// Script for app/Views/admin/roles/index.twig

(function () {
    const BASE = window.BASE_URL;

    function notify(icon, title, text) {
        if (window.Swal) return Swal.fire({ icon, title, text });
        alert(title + (text ? '\n' + text : ''));
        return Promise.resolve();
    }

    // Sends a request and returns the JSON answer, or throws with the server's message.
    async function send(url, method, body) {
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: body ? JSON.stringify(body) : undefined
        });
        let data = null;
        try { data = await res.json(); } catch (_) { /* non-JSON error page */ }
        if (!res.ok || !data || !data.success) {
            throw new Error((data && data.message) || 'The server answered ' + res.status + '. Nothing was changed.');
        }
        return data;
    }

    // Search
    document.getElementById('roleSearch').addEventListener('input', function () {
        const term = this.value.toLowerCase();
        document.querySelectorAll('#rolesTable tbody tr').forEach(row => {
            const hit = (row.dataset.roleName || '').includes(term) || (row.dataset.description || '').includes(term);
            row.style.display = hit ? '' : 'none';
        });
    });

    // Create
    const createForm = document.getElementById('createRoleForm');
    createForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        const btn = this.querySelector('[type="submit"]');
        btn.disabled = true;
        try {
            const data = await send(BASE + '/admin/roles', 'POST', Object.fromEntries(new FormData(this)));
            window.location.href = data.redirect || (BASE + '/admin/roles');
        } catch (err) {
            notify('error', 'Role not created', err.message);
            btn.disabled = false;
        }
    });

    // Delete
    document.querySelectorAll('.delete-role').forEach(button => {
        button.addEventListener('click', async function () {
            const name = this.dataset.name;
            const text = 'This removes the role and its permissions. It cannot be undone.';
            const ok = window.Swal
                ? (await Swal.fire({ icon: 'warning', title: 'Delete ' + name + '?', text, showCancelButton: true,
                      confirmButtonText: 'Delete role', cancelButtonText: 'Cancel', confirmButtonColor: '#dc3545' })).isConfirmed
                : confirm('Delete ' + name + '? ' + text);
            if (!ok) return;
            try {
                const data = await send(BASE + '/admin/roles/' + encodeURIComponent(this.dataset.id), 'DELETE');
                await notify('success', 'Role deleted', data.message);
                location.reload();
            } catch (err) {
                notify('error', 'Role not deleted', err.message);
            }
        });
    });
})();
