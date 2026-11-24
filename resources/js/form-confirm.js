export function initializeFormConfirm() {
    // The live feed replaces forms, so listen on the document instead of on each form.
    document.addEventListener('submit', (event) => {
        const message = event.target.dataset.confirm;
        if (message && !window.confirm(message)) event.preventDefault();
    });
}
