// Keeps the bell and its dropdown in sync with the signed-in user's notifications.
import { updateLocalTimes } from './local-time';
const trigger = document.querySelector('[data-notifications]');
const dropdown = trigger?.closest('[data-dropdown]');

if (dropdown) {
    let source;
    let version = 0;
    const notice = document.querySelector('[data-notification-status]');
    let latest = Number(
        dropdown.querySelector('[data-event-id]')?.dataset.eventId ?? 0,
    );
    let hideNotice;

    function stop() {
        source?.close();
    }

    function start() {
        stop();
        if (document.hidden || !window.EventSource) return;

        source = new EventSource(trigger.dataset.eventsUrl);
        source.onmessage = ({ data }) => {
            let html;
            try {
                html = JSON.parse(data);
            } catch {
                return;
            }

            version++;
            const template = document.createElement('template');
            template.innerHTML = html;
            const fresh = template.content.querySelector(
                '[data-notifications]',
            );
            if (!fresh) return;

            const event = template.content.querySelector('[data-event-id]');
            const id = Number(event?.dataset.eventId);
            if (id > latest) {
                latest = id;
                if (
                    notice &&
                    fresh.querySelector('[data-unread-dot]') &&
                    trigger.getAttribute('aria-expanded') !== 'true'
                ) {
                    notice.textContent = event
                        .querySelector('p')
                        .textContent.trim();
                    notice.hidden = false;
                    clearTimeout(hideNotice);
                    hideNotice = setTimeout(() => {
                        notice.hidden = true;
                    }, 5000);
                }
            }

            trigger.setAttribute(
                'aria-label',
                fresh.getAttribute('aria-label') ?? 'Notifications',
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
                if (
                    current &&
                    updated &&
                    current.innerHTML !== updated.innerHTML
                )
                    current.innerHTML = updated.innerHTML;
            }
            updateLocalTimes();
        };
    }

    // Opening the dropdown marks everything as read. keepalive lets the request finish if the user navigates away.
    async function markRead() {
        if (!trigger.hasAttribute('data-has-unread')) return;
        const openedVersion = version;
        let response;
        try {
            response = await fetch(trigger.dataset.readUrl, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': trigger.dataset.csrf },
                keepalive: true,
            });
        } catch {
            return;
        }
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
