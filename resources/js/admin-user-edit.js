export function initializeAdminUserEdit() {
    const form = document.querySelector('[data-admin-user-edit-form]');
    if (!form) return;

    const submit = form.querySelector('button[type="submit"]');
    const formError = form.querySelector('[data-admin-user-edit-error]');
    const savedValues = JSON.parse(form.dataset.savedValues);
    const deleteButton = form.querySelector('[data-admin-delete-user]');
    const deleteDialog = form.querySelector('#delete-user-dialog');
    deleteButton.disabled = false;
    deleteButton.addEventListener('click', () => {
        if (
            !submit.disabled &&
            form.elements.namedItem('reason').reportValidity()
        ) {
            deleteDialog.showModal();
        }
    });
    deleteDialog
        .querySelector('[data-admin-cancel-delete]')
        .addEventListener('click', () => deleteDialog.close());

    function showErrors(errors) {
        for (const name of ['display_name', 'email', 'reason']) {
            const field = form.elements.namedItem(name);
            const errorId = `${name}-error`;
            document.getElementById(errorId)?.remove();
            field.removeAttribute('aria-invalid');
            field.removeAttribute('aria-describedby');
            field.classList.remove('border-destructive');

            const message = errors[name]?.[0];
            if (!message) continue;

            const error = document.createElement('p');
            error.id = errorId;
            error.className = 'text-destructive text-sm';
            error.textContent = message;
            field.after(error);
            field.setAttribute('aria-invalid', 'true');
            field.setAttribute('aria-describedby', errorId);
            field.classList.add('border-destructive');
        }
        formError.textContent = errors.account?.[0] ?? '';
        form.querySelector('[aria-invalid="true"]')?.focus();
    }

    form.addEventListener('submit', async (event) => {
        if (
            submit.disabled ||
            (deleteDialog.contains(event.submitter) && !deleteDialog.open)
        ) {
            event.preventDefault();
            return;
        }

        // Moderation buttons submit directly to their own form actions.
        if (event.submitter && event.submitter !== submit) return;

        event.preventDefault();
        showErrors({});
        const body = new URLSearchParams(new FormData(form));
        for (const name of ['display_name', 'email']) {
            if (body.get(name) === savedValues[name]) body.delete(name);
        }
        if (!body.has('display_name') && !body.has('email')) {
            body.set('display_name', savedValues.display_name);
        }
        submit.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'PATCH',
                headers: { Accept: 'application/json' },
                body,
            });

            if (response.status === 422) {
                const { errors } = await response.json();
                showErrors(errors);
                return;
            }

            if (response.status === 401 || response.status === 419) {
                formError.textContent =
                    'Your session expired. Reload the page before trying again.';
                return;
            }

            if (!response.ok) throw new Error('Could not update account');

            const result = await response.json();
            document.querySelector('[data-admin-user-header]').outerHTML =
                result.header;
            document.title = result.title;
            window.history.replaceState(window.history.state, '', result.url);
            form.remove();

            const editLink = document.querySelector(
                '[data-admin-user-edit-link]',
            );
            editLink.hidden = false;
            editLink.querySelector('a').focus();
            const status = document.querySelector(
                '[data-admin-user-save-status]',
            );
            status.classList.add('alert', 'alert-success', 'mb-6');
            status.textContent = result.message;
        } catch {
            formError.textContent = 'Could not save the account. Try again.';
        } finally {
            submit.disabled = false;
        }
    });
}
