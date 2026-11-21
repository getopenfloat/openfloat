import { updateCountdowns } from './auction-countdown';
import { initializeRemotePopovers } from './remote-popover';

export function initializeMarketScroll() {
    if (!window.IntersectionObserver) return;
    const market = document.querySelector('[data-market-scroll]');
    if (!market) return;
    const items = market.querySelector('[data-market-items]');
    const scrollTrigger = market.querySelector('[data-market-scroll-trigger]');
    if (!scrollTrigger) return;

    let loading = false;
    // Adapted from https://developer.mozilla.org/en-US/docs/Web/API/Intersection_Observer_API#intersection_change_callbacks
    const observer = new IntersectionObserver(
        ([entry]) => {
            if (entry.isIntersecting) load();
        },
        { rootMargin: '300px' },
    );

    async function load() {
        if (loading || !scrollTrigger.dataset.nextUrl) return;
        loading = true;
        try {
            const response = await fetch(scrollTrigger.dataset.nextUrl, {
                headers: { Accept: 'application/json' },
            });
            if (!response.ok) throw new Error('Could not load listings');
            const { html, next_page_url: nextUrl } = await response.json();
            items.insertAdjacentHTML('beforeend', html);
            items.dispatchEvent(new Event('market:loaded', { bubbles: true }));
            scrollTrigger.dataset.nextUrl = nextUrl || '';
            initializeRemotePopovers();
            updateCountdowns();
            if (nextUrl) {
                observer.unobserve(scrollTrigger);
                observer.observe(scrollTrigger);
            } else {
                observer.disconnect();
                scrollTrigger.remove();
            }
        } catch (error) {
            console.error('Could not load more listings', error);
        } finally {
            loading = false;
        }
    }

    observer.observe(scrollTrigger);
}
