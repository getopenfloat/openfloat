import { initializeRemotePopovers } from './remote-popover';

export function initializeMarketScroll() {
    const market = document.querySelector('[data-market-scroll]');
    if (!market) return;
    const items = market.querySelector('[data-market-items]');
    const more = market.querySelector('[data-market-more]');
    const status = market.querySelector('[data-market-status]');

    let loading = false;

    async function load() {
        const link = more.querySelector('[data-market-more-link]');
        if (loading || !link) return;
        const errorMessage = more.querySelector('[data-market-more-error]');
        loading = true;
        link.setAttribute('aria-disabled', 'true');
        try {
            const response = await fetch(link.href, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const { html, next_page_url: nextUrl } = await response.json();
            if (!more.contains(link)) return;

            const countBefore =
                items.querySelectorAll('[data-live-card]').length;
            items.insertAdjacentHTML('beforeend', html);
            const countAfter =
                items.querySelectorAll('[data-live-card]').length;
            if (nextUrl) {
                link.href = nextUrl;
                errorMessage.hidden = true;
            } else more.replaceChildren();
            status.textContent = `Loaded ${countAfter - countBefore} more listings. Showing ${countAfter} of ${status.dataset.total}.`;
            items.dispatchEvent(new Event('market:loaded', { bubbles: true }));
        } catch (error) {
            console.error('Could not load more listings', error);
            if (more.contains(link)) {
                errorMessage.hidden = false;
                status.textContent = 'Could not load more listings.';
            }
        } finally {
            link.removeAttribute('aria-disabled');
            loading = false;
        }
    }

    more.addEventListener('click', (event) => {
        if (!event.target.closest('[data-market-more-link]')) return;
        event.preventDefault();
        load();
    });

    let observer;
    market.addEventListener('market:loaded', () => {
        initializeRemotePopovers();
        // Re-observe to force a fresh intersection check after the content swap.
        observer?.unobserve(more);
        observer?.observe(more);
    });

    if (!window.IntersectionObserver) return;
    // Adapted from https://developer.mozilla.org/en-US/docs/Web/API/Intersection_Observer_API#intersection_change_callbacks
    // After a failure it only retries once the link leaves and re-enters the margin, never in a loop.
    observer = new IntersectionObserver(
        ([entry]) => {
            if (entry.isIntersecting) load();
        },
        { rootMargin: '300px' },
    );

    observer.observe(more);
}
