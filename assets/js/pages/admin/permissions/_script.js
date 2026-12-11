// Script for app/Views/admin/permissions/_script.twig

(function () {
    const root = document.getElementById('pmRoot');
    const form = document.getElementById('pmForm');
    if (!root || !form) return;

    // Set by the including page:
    //   subjectId, subjectField  the user or role being edited
    //   name, role               display names used in messages
    //   hasBaseline              true when cells are compared with role defaults (user page)
    //   resetUrl                 endpoint for "Reset to role", or null
    //   switchUrl, switchSuffix  the switcher goes to switchUrl + chosen id + switchSuffix
    const CONFIG = window.permissionMatrixConfig;
    const COLS = ['view', 'create', 'edit', 'delete', 'approve'];
    const checks = Array.from(form.querySelectorAll('.pm-check'));
    const modules = Array.from(form.querySelectorAll('.pm-module'));
    const saveBtn = document.getElementById('pmSave');
    const discardBtn = document.getElementById('pmDiscard');
    const dirtyEl = document.getElementById('pmDirty');
    const savebar = document.getElementById('pmSavebar');
    let filter = 'all';
    let saving = false;

    checks.forEach(c => { c.dataset.orig = c.checked ? '1' : '0'; });

    const isOn = c => c.checked ? '1' : '0';
    const visibleRows = scope => Array.from(scope.querySelectorAll('.pm-row:not(.is-hidden)'));

    // Any action needs View; clearing View clears the rest of the row.
    function applyRowRule(row, changedCol, checked) {
        const view = row.querySelector('.pm-check[data-col="view"]');
        if (!view) return;
        if (changedCol !== 'view' && checked) view.checked = true;
        if (changedCol === 'view' && !checked) {
            row.querySelectorAll('.pm-check:not([data-col="view"])').forEach(c => { c.checked = false; });
        }
    }

    function refresh() {
        let dirty = 0, diff = 0, access = 0;
        checks.forEach(c => {
            // User page: compared with the role default. Role page: with the saved value.
            const isDiff = isOn(c) !== (CONFIG.hasBaseline ? c.dataset.role : c.dataset.orig);
            c.parentElement.classList.toggle('is-diff', isDiff);
            if (isDiff) diff++;
            if (isOn(c) !== c.dataset.orig) dirty++;
        });

        modules.forEach(mod => {
            const rows = Array.from(mod.querySelectorAll('.pm-row'));
            const granted = rows.filter(r => r.querySelector('.pm-check:checked')).length;
            access += granted;
            mod.querySelector('[data-module-count]').textContent = granted;
            const link = document.querySelector('.pm-index [data-count-for="' + mod.id + '"]');
            if (link) {
                link.textContent = granted + '/' + rows.length;
                link.parentElement.classList.toggle('is-empty', granted === 0);
            }
            COLS.forEach(col => {
                const all = mod.querySelector('.pm-colall[data-col="' + col + '"]');
                const cells = visibleRows(mod).map(r => r.querySelector('.pm-check[data-col="' + col + '"]')).filter(Boolean);
                const on = cells.filter(c => c.checked).length;
                all.disabled = cells.length === 0;
                all.checked = cells.length > 0 && on === cells.length;
                all.indeterminate = on > 0 && on < cells.length;
            });
        });

        document.getElementById('pmStatAccess').textContent = access;
        const diffEl = document.getElementById('pmStatDiff');
        if (diffEl) diffEl.textContent = diff;
        dirtyEl.textContent = dirty === 0 ? 'No unsaved changes' : (dirty === 1 ? '1 unsaved change' : dirty + ' unsaved changes');
        savebar.classList.toggle('is-dirty', dirty > 0);
        saveBtn.disabled = dirty === 0 || saving;
        discardBtn.disabled = dirty === 0 || saving;
        return dirty;
    }

    const isDirty = () => checks.some(c => isOn(c) !== c.dataset.orig);

    // ── Editing ──
    form.addEventListener('change', e => {
        const t = e.target;
        if (t.classList.contains('pm-check')) {
            applyRowRule(t.closest('tr'), t.dataset.col, t.checked);
        } else if (t.classList.contains('pm-colall')) {
            const mod = t.closest('.pm-module');
            visibleRows(mod).forEach(row => {
                const c = row.querySelector('.pm-check[data-col="' + t.dataset.col + '"]');
                if (!c) return;
                c.checked = t.checked;
                applyRowRule(row, t.dataset.col, t.checked);
            });
        }
        refresh();
    });

    function setRows(rows, mode) {
        rows.forEach(row => row.querySelectorAll('.pm-check').forEach(c => {
            c.checked = mode === 'grant' ? true : mode === 'revoke' ? false : c.dataset.role === '1';
        }));
        refresh();
    }

    form.querySelectorAll('[data-module-bulk]').forEach(btn => btn.addEventListener('click', () => {
        setRows(visibleRows(btn.closest('.pm-module')), btn.dataset.moduleBulk);
    }));
    document.querySelectorAll('[data-bulk]').forEach(btn => btn.addEventListener('click', () => {
        const rows = modules.filter(m => !m.classList.contains('is-hidden')).flatMap(visibleRows);
        setRows(rows, btn.dataset.bulk);
    }));

    discardBtn.addEventListener('click', () => {
        checks.forEach(c => { c.checked = c.dataset.orig === '1'; });
        refresh();
        applyFilters();
    });

    // ── Collapse ──
    function setOpen(mod, open) {
        mod.classList.toggle('is-open', open);
        mod.querySelector('.pm-collapse').setAttribute('aria-expanded', open ? 'true' : 'false');
    }
    form.querySelectorAll('.pm-collapse').forEach(btn => btn.addEventListener('click', () => {
        const mod = btn.closest('.pm-module');
        setOpen(mod, !mod.classList.contains('is-open'));
    }));
    const toggleAll = document.getElementById('pmToggleAll');
    toggleAll.addEventListener('click', () => {
        const open = toggleAll.dataset.state !== 'open';
        modules.forEach(m => setOpen(m, open));
        toggleAll.dataset.state = open ? 'open' : 'closed';
        toggleAll.querySelector('span').textContent = open ? 'Collapse all' : 'Expand all';
        toggleAll.querySelector('i').className = 'fas ' + (open ? 'fa-compress-alt' : 'fa-expand-alt');
    });
    document.querySelectorAll('.pm-index a').forEach(a => a.addEventListener('click', e => {
        e.preventDefault();
        const mod = document.getElementById(a.dataset.target);
        if (!mod) return;
        setOpen(mod, true);
        mod.scrollIntoView({ behavior: 'smooth', block: 'start' });
        mod.querySelector('.pm-collapse').focus({ preventScroll: true });
    }));

    // ── Search and filter ──
    const search = document.getElementById('pmSearch');
    function applyFilters() {
        const q = search.value.trim().toLowerCase();
        let shown = 0;
        modules.forEach(mod => {
            const moduleHit = q !== '' && mod.dataset.title.includes(q);
            let visible = 0;
            mod.querySelectorAll('.pm-row').forEach(row => {
                let ok = !q || moduleHit || row.dataset.search.includes(q);
                if (ok && filter === 'granted') ok = !!row.querySelector('.pm-check:checked');
                if (ok && filter === 'changed') ok = !!row.querySelector('.pm-cell.is-diff');
                row.classList.toggle('is-hidden', !ok);
                if (ok) visible++;
            });
            mod.classList.toggle('is-hidden', visible === 0);
            const link = document.querySelector('.pm-index a[data-target="' + mod.id + '"]');
            if (link) link.classList.toggle('is-hidden', visible === 0);
            if (visible && (q || filter !== 'all')) setOpen(mod, true);
            shown += visible;
        });
        document.getElementById('pmEmpty').classList.toggle('is-shown', shown === 0);
        refresh();
    }
    search.addEventListener('input', applyFilters);
    document.querySelectorAll('.pm-seg button').forEach(btn => btn.addEventListener('click', () => {
        filter = btn.dataset.filter;
        document.querySelectorAll('.pm-seg button').forEach(b => b.setAttribute('aria-pressed', b === btn ? 'true' : 'false'));
        applyFilters();
    }));

    // ── Save / reset ──
    function notify(icon, title, text) {
        if (window.Swal) {
            Swal.fire({ icon, title, text, timer: icon === 'success' ? 2200 : undefined, showConfirmButton: icon !== 'success' });
        } else {
            alert(title + (text ? '\n' + text : ''));
        }
    }

    async function post(url, body) {
        const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const res = await fetch(url, {
            method: 'POST', body,
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'X-CSRF-Token': token }
        });
        let data = null;
        try { data = await res.json(); } catch (_) { /* non-JSON error page */ }
        if (!res.ok || !data || !data.success) {
            throw new Error((data && (data.message || data.error)) || 'The server answered ' + res.status + '. Nothing was saved.');
        }
        return data;
    }

    form.addEventListener('submit', async e => {
        e.preventDefault();
        if (saving || !isDirty()) return;
        saving = true;
        const label = saveBtn.innerHTML;
        saveBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>Saving';
        refresh();
        try {
            const data = await post(form.action, new FormData(form));
            checks.forEach(c => { c.dataset.orig = isOn(c); });
            if (data.mode) root.dataset.mode = data.mode;
            notify('success', 'Permissions saved', data.message);
        } catch (err) {
            notify('error', 'Permissions not saved', err.message);
        } finally {
            saving = false;
            saveBtn.innerHTML = label;
            refresh();
        }
    });

    document.getElementById('pmReset')?.addEventListener('click', async () => {
        const text = 'Removes the custom permissions of ' + CONFIG.name + '. They will follow the ' + CONFIG.role + ' role again' +
            (isDirty() ? ', and your unsaved changes here are discarded.' : '.');
        const ok = window.Swal
            ? (await Swal.fire({ icon: 'warning', title: 'Reset to role defaults?', text, showCancelButton: true,
                  confirmButtonText: 'Reset permissions', cancelButtonText: 'Cancel', confirmButtonColor: '#d97706' })).isConfirmed
            : confirm(text);
        if (!ok) return;
        const body = new FormData();
        body.append(CONFIG.subjectField, CONFIG.subjectId);
        const csrfInput = form.querySelector('input[type="hidden"][name*="csrf"]');
        if (csrfInput) body.append(csrfInput.name, csrfInput.value);
        try {
            await post(CONFIG.resetUrl, body);
            checks.forEach(c => { c.dataset.orig = isOn(c); }); // allow the reload without a leave warning
            window.location.reload();
        } catch (err) {
            notify('error', 'Permissions not reset', err.message);
        }
    });

    // ── Leaving with unsaved changes ──
    document.getElementById('pmSwitch')?.addEventListener('change', function () {
        if (isDirty() && !confirm('You have unsaved permission changes. Leave without saving?')) {
            this.value = String(CONFIG.subjectId);
            return;
        }
        checks.forEach(c => { c.dataset.orig = isOn(c); });
        window.location.href = CONFIG.switchUrl + encodeURIComponent(this.value) + (CONFIG.switchSuffix || '');
    });
    window.addEventListener('beforeunload', e => {
        if (isDirty()) { e.preventDefault(); e.returnValue = ''; }
    });

    refresh();
})();
