// Follows or unfollows an auction without reloading the page.
// Listens on the document so cards added by the market's infinite scroll work too.
const pending = new Set();

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-follow-form]');
    if (!form) return;
    event.preventDefault();
    if (pending.has(form.action)) return;

    const button = form.querySelector('button');
    pending.add(form.action);
    button.disabled = true;

    try {
        const response = await fetch(form.action, {
            method: 'POST',
            headers: {
                Accept: 'application/json',
                'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
            },
        });
        if (response.status === 401) {
            window.location.href = '/login';
            return;
        }
        if (!response.ok) return;

        const { following, followers } = await response.json();
        button.setAttribute('aria-pressed', following);
        form.querySelector('svg').setAttribute(
            'fill',
            following ? 'currentColor' : 'none',
        );
        form.querySelector('[data-follow-count]').textContent = followers || '';
    } finally {
        pending.delete(form.action);
        button.disabled = false;
    }
});
