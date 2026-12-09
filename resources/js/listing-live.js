import { updateCountdowns } from './auction-countdown';
import { initializePriceCharts } from './price-chart';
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
                        // Keep a bid that is being typed!
                        const bid = card.querySelector('[data-bid-input]');
                        const typed =
                            bid && bid.value !== bid.defaultValue
                                ? bid.value
                                : null;
                        card.outerHTML = html;
                        const fresh = container.querySelector(
                            `[data-live-card][data-listing-id="${id}"] [data-bid-input]`,
                        );
                        if (typed !== null && fresh) fresh.value = typed;
                    }
                }
                initializeRemotePopovers();
                initializePriceCharts();
                updateCountdowns();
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
