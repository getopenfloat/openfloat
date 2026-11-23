function isPlainClick(event) {
    return (
        event.button === 0 &&
        !event.ctrlKey &&
        !event.metaKey &&
        !event.shiftKey &&
        !event.altKey
    );
}

export function initializeAdminTables() {
    const form = document.querySelector(
        '[data-users-filters], [data-listings-filters]',
    );
    const results = document.querySelector(
        '[data-users-results], [data-listings-results]',
    );
    if (!form || !results) return;

    const messages = form.querySelector('[data-filter-messages]');
    const search = form.elements.namedItem('query');
    let appliedQuery =
        new URLSearchParams(window.location.search).get(search.name) ?? '';
    let activeRequest;

    function showMessages(errors) {
        const items = errors.map((message) => {
            const item = document.createElement('li');
            item.textContent = message;
            return item;
        });
        messages.replaceChildren(...items);
    }

    async function loadResults(url) {
        activeRequest?.abort();
        const request = new AbortController();
        activeRequest = request;
        messages.replaceChildren();
        results.setAttribute('aria-busy', 'true');

        try {
            const response = await fetch(url, {
                headers: {
                    Accept: 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                signal: request.signal,
            });
            if (request.signal.aborted) return;

            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }

            if (!response.ok && response.status !== 422) {
                throw new Error('Could not load results');
            }

            const content = await response.text();
            if (request.signal.aborted) return;

            if (response.status === 422) {
                showMessages(content.split('\n'));
                return;
            }

            results.innerHTML = content;
            window.history.replaceState(window.history.state, '', url);
        } catch {
            if (!request.signal.aborted) {
                showMessages(['Could not load results. Try again.']);
            }
        } finally {
            if (activeRequest === request) {
                activeRequest = undefined;
                results.removeAttribute('aria-busy');
            }
        }
    }

    function applyFilters() {
        const filters = new URLSearchParams(new FormData(form));
        filters.set(search.name, appliedQuery);
        const url = new URL(form.action);
        url.search = filters.toString();
        loadResults(url);
    }

    form.addEventListener('change', (event) => {
        if (event.target !== search) applyFilters();
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        appliedQuery = search.value;
        applyFilters();
    });

    form.querySelector('[data-clear-filters]').addEventListener(
        'click',
        (event) => {
            if (!isPlainClick(event)) return;

            event.preventDefault();
            for (const filter of form.querySelectorAll(
                'input[type="search"], input[type="date"], select',
            )) {
                filter.value = '';
            }
            appliedQuery = '';
            loadResults(event.currentTarget.href);
        },
    );

    results.addEventListener('click', (event) => {
        const link = event.target.closest('[data-table-pagination] a');
        if (!link || !isPlainClick(event)) return;

        event.preventDefault();
        loadResults(link.href);
    });
}
