function withInventoryPage(href) {
    const url = new URL(href);
    const page = new URLSearchParams(window.location.search).get(
        'inventory_page',
    );
    if (page) url.searchParams.set('inventory_page', page);
    else url.searchParams.delete('inventory_page');

    return url.href;
}

function initializeEditForm(form) {
    if (!form?.dataset.savedValues) return;

    const savedValues = JSON.parse(form.dataset.savedValues);
    form.addEventListener('submit', ({ submitter }) => {
        form.action = withInventoryPage(form.action);
        if (submitter?.hasAttribute('formaction')) {
            submitter.formAction = withInventoryPage(submitter.formAction);
        }
    });

    const cancelLink = form.querySelector('[data-admin-edit-cancel]');
    cancelLink?.addEventListener('click', () => {
        cancelLink.href = withInventoryPage(cancelLink.href);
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

export function initializeAdminEdit() {
    const panel = document.querySelector('[data-admin-edit-panel]');
    if (!panel) return;

    const form = panel.querySelector('[data-admin-edit-form]');
    initializeEditForm(form);

    const editLink = document.querySelector('[data-admin-edit-link]');

    editLink?.addEventListener('click', async (event) => {
        editLink.href = withInventoryPage(editLink.href);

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
            const form = panel.querySelector('[data-admin-edit-form]');
            if (!form) throw new Error('Missing edit form');
            initializeEditForm(form);
            editLink.hidden = true;
            form.querySelector('[data-edit-focus]')?.focus();
        } catch {
            window.location.assign(withInventoryPage(editLink.href));
        } finally {
            panel.removeAttribute('aria-busy');
        }
    });
}
