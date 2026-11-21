const draftForm = document.querySelector('[data-listing-draft]');

if (draftForm) {
    const kind = draftForm.querySelector('[name="kind"]');
    const priceLabel = draftForm.querySelector('label[for="price"]');
    const deadline = draftForm.querySelector('[data-auction-deadline]');
    const deadlineInput = deadline.querySelector('input');

    const updateFields = () => {
        const isAuction = kind.value === 'auction';
        priceLabel.textContent = isAuction
            ? 'Starting bid (credits)'
            : 'Selling price (credits)';
        deadline.hidden = !isAuction;
        deadlineInput.disabled = !isAuction;
        deadlineInput.required = isAuction;
    };

    kind.addEventListener('change', updateFields);

    draftForm.addEventListener('submit', (event) => {
        if (
            event.submitter?.value === 'publish' &&
            !window.confirm(
                'Publish this listing? It will be visible on the market.',
            )
        ) {
            event.preventDefault();
        }
    });

    const deleteForm = document.querySelector('[data-delete-draft]');
    deleteForm?.addEventListener('submit', (event) => {
        if (!window.confirm('Delete this draft? This cannot be undone.')) {
            event.preventDefault();
        }
    });
}
