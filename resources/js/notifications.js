// Marks the notifications as read the first time the panel opens.
const trigger = document.querySelector('[data-notifications]');
const dropdown = trigger?.closest('[data-dropdown]');

dropdown?.addEventListener(
    'dropdown-open',
    () => {
        if (!trigger.hasAttribute('data-has-unread')) return;
        fetch(trigger.dataset.readUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': trigger.dataset.csrf },
        }).then((response) => {
            if (!response.ok) return;
            dropdown.querySelector('[data-unread-dot]')?.remove();
            trigger.setAttribute('aria-label', 'Notifications');
        });
    },
    { once: true },
);
