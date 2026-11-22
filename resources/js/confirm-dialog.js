document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-open-dialog]');
    if (trigger) {
        const field = trigger.dataset.validateField;
        if (!field || trigger.form.elements.namedItem(field).reportValidity()) {
            document.getElementById(trigger.dataset.openDialog).showModal();
        }
    }
    event.target.closest('[data-close-dialog]')?.closest('dialog').close();
});

document.addEventListener('submit', (event) => {
    const dialog = event.submitter?.closest('dialog');
    if (dialog && !dialog.open) event.preventDefault();
});
