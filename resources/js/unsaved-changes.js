import { confirmAction } from './confirm-dialog';

document.querySelectorAll('[data-unsaved-form]').forEach((form) => {
    // Textareas submit \r\n line endings, so compare with \n only
    const normalize = (value) => String(value ?? '').replace(/\r\n/g, '\n');

    form.querySelectorAll('[data-confirm-discard]').forEach((link) => {
        link.addEventListener('click', async (event) => {
            const savedValues = JSON.parse(form.dataset.savedValues);
            const values = new FormData(form);
            const hasChanges =
                Object.entries(savedValues).some(
                    ([name, savedValue]) =>
                        normalize(values.get(name)) !== normalize(savedValue),
                ) ||
                Array.from(form.querySelectorAll('input[type="file"]')).some(
                    (input) => input.files.length > 0,
                );

            if (!hasChanges) return;
            event.preventDefault();
            const message =
                'You have unsaved changes. Discard them and leave this page?';
            if (await confirmAction(message, 'Discard')) {
                window.location.href = link.href;
            }
        });
    });
});
