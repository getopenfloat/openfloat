import { updateCountdowns } from './auction-countdown';
import { initializePriceCharts } from './price-chart';
import { updateLocalTimes } from './local-time';
import { initializeRemotePopovers } from './remote-popover';

// Keeps the listing cards on the page up to date through the server-sent listing feed.
export function initializeLiveListings() {
    // Should only exist one data-live-listings but for resilience
    document.querySelectorAll('[data-live-listings]').forEach((container) => {
        let source;
        const empty = container.querySelector('[data-live-empty]');

        function stop() {
            source?.close();
        }

        function start() {
            stop();
            // The feed takes 200 ids max, so follow the newest cards.
            const cards = [
                ...container.querySelectorAll('[data-live-card]'),
            ].slice(-200);
            if (document.hidden || cards.length === 0) return;

            const url = new URL(container.dataset.eventsUrl);
            url.searchParams.set('context', container.dataset.context);
            cards.forEach((card) =>
                url.searchParams.append('ids[]', card.dataset.listingId),
            );

            // Event source reconnects on its own btw
            source = new EventSource(url);
            source.onmessage = ({ data }) => {
                for (const [id, html] of Object.entries(JSON.parse(data))) {
                    const card = container.querySelector(
                        `[data-live-card][data-listing-id="${id}"]`,
                    );
                    if (!card) continue;
                    // Was the listing removed?
                    if (html === null) card.remove();
                    else {
                        // Keep whatever is being typed, field errors, and the focus, when the card is replaced!
                        const errors = new Map();
                        card.querySelectorAll('[id$="-error"]').forEach((el) =>
                            errors.set(el.id, el),
                        );
                        const typed = new Map();
                        card.querySelectorAll('input, textarea').forEach(
                            (input) => {
                                if (
                                    input.id &&
                                    (input.value !== input.defaultValue ||
                                        errors.has(`${input.id}-error`))
                                )
                                    typed.set(input.id, input.value);
                            },
                        );
                        const focusedId = card.contains(document.activeElement)
                            ? document.activeElement.id
                            : null;
                        card.outerHTML = html;
                        const fresh = container.querySelector(
                            `[data-live-card][data-listing-id="${id}"]`,
                        );
                        typed.forEach((value, inputId) => {
                            const replacement = fresh?.querySelector(
                                `#${inputId}`,
                            );
                            if (replacement) replacement.value = value;
                        });
                        errors.forEach((error, errorId) => {
                            const replacement = fresh?.querySelector(
                                `#${errorId.slice(0, -'-error'.length)}`,
                            );
                            if (!replacement) return;
                            replacement.classList.add('border-destructive');
                            replacement.parentElement?.after(
                                error.cloneNode(true),
                            );
                        });
                        if (focusedId)
                            fresh
                                ?.querySelector(`#${focusedId}`)
                                ?.focus({ preventScroll: true });
                    }
                }
                initializeRemotePopovers();
                initializePriceCharts();
                updateCountdowns();
                updateLocalTimes();
                const remaining =
                    container.querySelectorAll('[data-live-card]').length;
                if (empty) empty.hidden = remaining > 0;
                if (remaining === 0) stop();
            };
        }

        window.addEventListener('pageshow', start);
        container.addEventListener('market:loaded', start);
        document.addEventListener('visibilitychange', start);
        window.addEventListener('pagehide', stop);
    });
}
