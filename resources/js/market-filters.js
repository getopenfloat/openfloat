import { bindWearFilter } from './wear-filter';

// Updates the results as filters change!
export function initializeMarketFilters() {
    const form = document.querySelector('[data-market-filters]');
    if (!form) return;
    const market = document.querySelector('[data-market-scroll]');

    // Sync the panel open to whether we have a sidebar
    const panel = form.querySelector('[data-filters-panel]');
    const sidebar = window.matchMedia('(min-width: 64rem)');
    const syncPanel = () => (panel.open = sidebar.matches);
    syncPanel();
    sidebar.addEventListener('change', syncPanel);

    let request;
    async function update() {
        const params = new URLSearchParams();
        for (const [name, value] of new FormData(form))
            if (value !== '') params.append(name, value);
        const url = `${form.action}${params.size > 0 ? `?${params}` : ''}`;
        history.replaceState(null, '', url);

        // Stop old request if one is ongoing
        request?.abort();
        request = new AbortController();
        try {
            const response = await fetch(url, { signal: request.signal });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const fetchedPage = new DOMParser().parseFromString(
                await response.text(),
                'text/html',
            );
            const liveItems = market.querySelector('[data-market-items]');
            const freshItems = fetchedPage.querySelector('[data-market-items]');
            liveItems.innerHTML = freshItems.innerHTML;
            // Update counts in place that the search box keeps focus.
            const counts = new Map(
                [...document.querySelectorAll('[data-facet-count]')].map(
                    (el) => [el.dataset.facetCount, el],
                ),
            );
            fetchedPage
                .querySelectorAll('[data-facet-count]')
                .forEach((fresh) => {
                    const current = counts.get(fresh.dataset.facetCount);
                    if (!current) return;
                    current.textContent = fresh.textContent;
                    if (fresh.tagName === 'OPTION')
                        current.disabled = fresh.disabled;
                    const freshBox = fresh.closest('label, a');
                    const currentBox = current.closest('label, a');
                    if (freshBox && currentBox)
                        currentBox.classList.toggle(
                            'opacity-50',
                            freshBox.classList.contains('opacity-50'),
                        );
                });
            market.querySelector(
                '[data-market-scroll-trigger]',
            ).dataset.nextUrl = fetchedPage.querySelector(
                '[data-market-scroll-trigger]',
            ).dataset.nextUrl;
            liveItems.dispatchEvent(
                new Event('market:loaded', { bubbles: true }),
            );
        } catch (error) {
            if (error.name !== 'AbortError')
                console.error('Could not update listings', error);
        }
    }

    let timer;
    // A small lil debounce function
    function updateSoon() {
        clearTimeout(timer);
        timer = setTimeout(update, 350);
    }

    // The slider, number inputs and presets stay in sync (wear-filter.js, shared with
    // the price alert form). Dragging waits a bit, a preset or reset searches at once.
    bindWearFilter(form.querySelector('[data-wear-section]'), (change) =>
        change === 'slide' ? updateSoon() : update(),
    );

    document.addEventListener('input', (event) => {
        if (event.target.form !== form) return;
        if (
            event.target.matches('input[type=search], input[type=number]') // Not great code, maybe do some other way later, be more specific?
        )
            updateSoon();
    });

    // Select, radio, checkboxes! Btw, the toolbar controls are tied to the form with form="market-filters", so event.target.form finds them. We couldn't really have everything inside the form
    document.addEventListener('change', (event) => {
        if (
            event.target.form === form &&
            event.target.matches('select, [type=radio], [type=checkbox]')
        )
            update();
    });

    // Category links only change the category in the current URL.
    // This way they only ADD/UPDATE the category!
    market.addEventListener('click', (event) => {
        const link = event.target.closest('[data-category-link]');
        if (!link) return;
        // We DID click a category!
        event.preventDefault();
        const url = new URL(window.location.href);
        const category = link.dataset.category;
        if (category) url.searchParams.set('category', category);
        else url.searchParams.delete('category');
        url.searchParams.delete('page');
        window.location.assign(url);
    });
}
