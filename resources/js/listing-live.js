import { updateCountdowns } from './auction-countdown';
import { initializePriceCharts } from './price-chart';
import { updateLocalTimes } from './local-time';
import { initializeRemotePopovers } from './remote-popover';

// Keeps the listing cards on the page up to date through the server-sent listing feed.
export function initializeLiveListings() {
    // Should only exist one data-live-listings but for resilience
    document.querySelectorAll('[data-live-listings]').forEach((container) => {
        let source;
        const received = new Map();
        const focusable = 'a[href], button, input, select, textarea';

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
                let changed = false;
                for (const [id, html] of Object.entries(JSON.parse(data))) {
                    if (received.get(id) === html) continue;
                    received.set(id, html);
                    changed = true;
                    const cardSelector = `[data-live-card][data-listing-id="${id}"]`;
                    const card = container.querySelector(cardSelector);
                    if (!card) continue;
                    // Was the listing removed?
                    if (html === null) {
                        card.remove();
                        if (container.dataset.context === 'details') {
                            const priceCopy = document.querySelector(
                                '#price-alert [data-live-price-copy]',
                            );
                            if (priceCopy) priceCopy.hidden = true;
                        }
                    } else {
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
                        const focused = card.contains(document.activeElement)
                            ? document.activeElement
                            : null;
                        const focusedIndex = [
                            ...card.querySelectorAll(focusable),
                        ].indexOf(focused);
                        card.outerHTML = html;
                        const fresh = container.querySelector(cardSelector);
                        if (container.dataset.context === 'details') {
                            const livePrice = fresh?.dataset.livePrice ?? '';
                            const priceCopy = document.querySelector(
                                '#price-alert [data-live-price-copy]',
                            );
                            if (priceCopy) {
                                priceCopy.hidden = livePrice === '';
                                const amountEl = priceCopy.querySelector(
                                    '[data-credit-amount]',
                                );
                                if (amountEl && livePrice !== '') {
                                    amountEl.textContent = livePrice;
                                }
                            }
                        }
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
                            replacement.setAttribute('aria-invalid', 'true');
                            replacement.setAttribute(
                                'aria-describedby',
                                errorId,
                            );
                            replacement.parentElement?.after(
                                error.cloneNode(true),
                            );
                        });
                        if (focused) {
                            const target =
                                (focused.id &&
                                    fresh?.querySelector(`#${focused.id}`)) ||
                                fresh?.querySelectorAll(focusable)[
                                    focusedIndex
                                ];
                            target?.focus({ preventScroll: true });
                        }
                    }
                }
                if (!changed) return;
                initializeRemotePopovers();
                initializePriceCharts();
                updateCountdowns();
                updateLocalTimes();
                const remaining =
                    container.querySelectorAll('[data-live-card]').length;
                // Looked up each time, the market filters replace the empty message along with the cards
                const empty = container.querySelector('[data-live-empty]');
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
