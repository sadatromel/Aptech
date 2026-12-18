// For a <form data-json-form> whose action answers in JSON (the store()
// methods that return {success, message, <id>} or {errors}): submits it with
// fetch instead of leaving the page on the raw JSON reply.
//   data-redirect="/path/{id}"  where to go on success; {id} is replaced by
//                               the reply's value named in data-id-key
//   data-id-key="quotation_id"  defaults to "id"
// The CSRF header is added by the fetch() patch in layouts/app.twig.
document.addEventListener('submit', async function (e) {
    const form = e.target.closest('form[data-json-form]');
    // A page's own handler may have stopped the submit (failed validation)
    if (!form || e.defaultPrevented) return;
    e.preventDefault();

    const button = form.querySelector('[type="submit"]');
    if (button) button.disabled = true;
    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: { 'Accept': 'application/json' },
            body: new FormData(form)
        });
        let reply = null;
        try { reply = await response.json(); } catch (_) { /* not JSON */ }

        if (response.ok && reply && reply.success) {
            const id = reply[form.dataset.idKey || 'id'];
            window.location.href = (form.dataset.redirect || window.location.href).replace('{id}', id ?? '');
            return;
        }

        let message = (reply && reply.message) || 'Could not save (HTTP ' + response.status + ').';
        if (reply && reply.errors) {
            message = 'Please check these fields:\n' + Object.values(reply.errors).flat().join('\n');
        }
        alert(message);
    } catch (err) {
        alert('Could not save: ' + err.message);
    } finally {
        if (button) button.disabled = false;
    }
});
