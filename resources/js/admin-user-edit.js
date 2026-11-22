function initializeEditForm(form) {
    const savedValues = JSON.parse(form.dataset.savedValues);
    const deleteButton = form.querySelector('[data-admin-delete-user]');
    const deleteDialog = form.querySelector('#delete-user-dialog');
    deleteButton.disabled = false;
    deleteButton.addEventListener('click', () => {
        if (form.elements.namedItem('reason').reportValidity()) {
            deleteDialog.showModal();
        }
    });
    deleteDialog
        .querySelector('[data-admin-cancel-delete]')
        .addEventListener('click', () => deleteDialog.close());

    form.addEventListener('submit', (event) => {
        if (deleteDialog.contains(event.submitter) && !deleteDialog.open) {
            event.preventDefault();
        }
    });

    form.addEventListener('formdata', ({ formData }) => {
        if (formData.get('_method') !== 'PATCH') return;

        // Avoid overwriting account fields that the administrator did not edit.
        for (const name of ['display_name', 'email']) {
            if (formData.get(name) === savedValues[name]) formData.delete(name);
        }
        if (!formData.has('display_name') && !formData.has('email')) {
            formData.set('display_name', savedValues.display_name);
        }
    });
}

export function initializeAdminUserEdit() {
    const panel = document.querySelector('[data-admin-user-edit-panel]');
    if (!panel) return;

    const form = panel.querySelector('[data-admin-user-edit-form]');
    if (form) initializeEditForm(form);

    const editLink = document.querySelector('[data-admin-user-edit-link]');
    editLink?.addEventListener('click', async (event) => {
        if (
            event.button !== 0 ||
            event.ctrlKey ||
            event.metaKey ||
            event.shiftKey ||
            event.altKey
        )
            return;

        event.preventDefault();
        if (panel.hasAttribute('aria-busy')) return;
        panel.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(editLink.href, {
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }
            if (!response.ok) throw new Error('Could not load the edit form');

            panel.innerHTML = await response.text();
            const form = panel.querySelector('[data-admin-user-edit-form]');
            initializeEditForm(form);
            editLink.hidden = true;
            form.elements.namedItem('display_name').focus();
        } catch {
            window.location.assign(editLink.href);
        } finally {
            panel.removeAttribute('aria-busy');
        }
    });
}
