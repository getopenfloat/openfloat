export function initializeLiveSearch() {
    const form = document.querySelector('[data-live-search]');
    const results = document.querySelector('[data-live-results]');
    if (!form || !results) return;

    const input = form.querySelector('input[type=search]');
    let timer;
    let activeRequest;

    // Autofocus can put the caret before the existing query.
    if (document.activeElement === input) {
        input.setSelectionRange(input.value.length, input.value.length);
    }

    async function load(url) {
        activeRequest?.abort();
        const request = new AbortController();
        activeRequest = request;
        try {
            const response = await fetch(url, { signal: request.signal });
            if (!response.ok) return;
            const page = new DOMParser().parseFromString(
                await response.text(),
                'text/html',
            );
            results.innerHTML = page.querySelector(
                '[data-live-results]',
            ).innerHTML;
            window.history.replaceState(window.history.state, '', url);
        } catch {}
    }

    function search() {
        const url = new URL(form.action);
        const query = input.value.trim();
        if (query) url.searchParams.set('query', query);
        load(url);
    }

    input.addEventListener('input', () => {
        clearTimeout(timer);
        timer = setTimeout(search, 300);
    });

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        clearTimeout(timer);
        search();
    });

    results.addEventListener('click', (event) => {
        const link = event.target.closest('nav a[href]');
        if (!link) return;
        event.preventDefault();
        load(link.href);
    });
}
