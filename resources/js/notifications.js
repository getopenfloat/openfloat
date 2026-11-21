// Marks the notifications as read the first time the panel opens.
const dropdown = document.querySelector('[data-notifications]');

dropdown?.addEventListener(
    'dropdown-open',
    () => {
        if (!dropdown.hasAttribute('data-has-unread')) return;
        fetch(dropdown.dataset.readUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': dropdown.dataset.csrf },
        }).then((response) => {
            if (!response.ok) return;
            dropdown.querySelector('[data-unread-dot]')?.remove();
            dropdown
                .querySelector('[data-dropdown-trigger]')
                .setAttribute('aria-label', 'Notifications');
        });
    },
    { once: true },
);
