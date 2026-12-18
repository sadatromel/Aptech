// For a <form data-confirm="Question?">, or a submit button with
// data-confirm: asks before submitting, and stops the submit if the answer
// is no. The button's question wins over the form's.
document.addEventListener('submit', function (e) {
    const button = e.submitter && e.submitter.dataset.confirm ? e.submitter : null;
    const form = e.target.closest('form[data-confirm]');
    const question = button ? button.dataset.confirm : (form ? form.dataset.confirm : null);
    if (question && !window.confirm(question)) {
        e.preventDefault();
    }
});
