document.querySelectorAll('form[data-send-link]').forEach((form) => {
    const button = form.querySelector('button[type="submit"]');
    const label = button.textContent;
    const availableAt =
        Date.now() + Number(form.dataset.resendAfter ?? 0) * 1000;
    let timer;

    function updateButton() {
        clearTimeout(timer);
        const seconds = Math.ceil((availableAt - Date.now()) / 1000);
        button.disabled = seconds > 0;
        button.textContent = seconds > 0 ? `${label} (${seconds}s)` : label;
        if (seconds > 0) timer = setTimeout(updateButton, 1000);
    }

    form.addEventListener('submit', (event) => {
        if (button.disabled) {
            event.preventDefault();
            return;
        }
        button.disabled = true;
        button.textContent = 'Sending…';
    });

    // Restore the button when navigating back from the verification page.
    window.addEventListener('pageshow', updateButton);
    updateButton();
});
