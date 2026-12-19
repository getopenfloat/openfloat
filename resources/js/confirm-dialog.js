document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-validate-field]');
    const field = trigger?.form?.elements?.namedItem(
        trigger.dataset.validateField,
    );
    if (field?.reportValidity && !field.reportValidity())
        event.preventDefault();
});

export async function confirmAction(message, confirmLabel = 'Confirm') {
    const dialog = document.getElementById('form-confirm');
    dialog.querySelector('#form-confirm-description').textContent = message;
    dialog.querySelector(
        'button[command="close"][value="accepted"]',
    ).textContent = confirmLabel;
    dialog.returnValue = '';
    dialog.showModal();
    await new Promise((resolve) =>
        dialog.addEventListener('close', resolve, { once: true }),
    );
    return dialog.returnValue === 'accepted';
}

// Pressing Enter in a field submits with the form's first submit button, which can be the confirm
// button inside a closed dialog. Block that, so the confirmation cannot be skipped.
document.addEventListener('submit', (event) => {
    const dialog = event.submitter?.closest('dialog');
    if (dialog && !dialog.open) event.preventDefault();
});
