// Keeps the bell and its dropdown in sync with the signed-in user's notifications.
const trigger = document.querySelector('[data-notifications]');
const dropdown = trigger?.closest('[data-dropdown]');

if (dropdown) {
    let source;
    let version = 0;

    function stop() {
        source?.close();
    }

    function start() {
        stop();
        if (document.hidden || !window.EventSource) return;

        source = new EventSource(trigger.dataset.eventsUrl);
        source.onmessage = ({ data }) => {
            version++;
            const template = document.createElement('template');
            template.innerHTML = JSON.parse(data);
            const fresh = template.content.querySelector(
                '[data-notifications]',
            );
            trigger.setAttribute(
                'aria-label',
                fresh.getAttribute('aria-label'),
            );
            trigger.toggleAttribute(
                'data-has-unread',
                fresh.hasAttribute('data-has-unread'),
            );

            for (const selector of [
                '[data-notifications]',
                '[data-notification-list]',
                '[data-notification-settings]',
            ]) {
                const current = dropdown.querySelector(selector);
                const updated = template.content.querySelector(selector);
                if (current.innerHTML !== updated.innerHTML)
                    current.innerHTML = updated.innerHTML;
            }
        };
    }

    async function markRead() {
        if (!trigger.hasAttribute('data-has-unread')) return;
        const openedVersion = version;
        const response = await fetch(trigger.dataset.readUrl, {
            method: 'POST',
            headers: { 'X-CSRF-TOKEN': trigger.dataset.csrf },
            keepalive: true,
        });
        if (!response.ok || openedVersion !== version) return;

        trigger.removeAttribute('data-has-unread');
        const dot = trigger.querySelector('[data-unread-dot]');
        if (dot) {
            dot.remove();
            trigger.setAttribute('aria-label', 'Notifications');
        }
    }

    dropdown.addEventListener('dropdown-open', markRead);
    window.addEventListener('pageshow', start);
    window.addEventListener('pagehide', stop);
    document.addEventListener('visibilitychange', start);
}
