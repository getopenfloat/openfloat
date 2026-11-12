// Adapted from https://www.w3schools.com/howto/howto_js_countdown.asp
// Display each auction as HH:MM:SS.
export function updateCountdowns() {
    document.querySelectorAll('[data-deadline]').forEach((countdown) => {
        const deadline = Date.parse(countdown.dataset.deadline);

        const remaining = Math.max(
            0,
            Math.ceil((deadline - Date.now()) / 1000),
        );
        const hours = Math.floor(remaining / (60 * 60));
        const minutes = Math.floor((remaining % (60 * 60)) / 60);
        const seconds = Math.floor(remaining % 60);

        countdown.textContent = [hours, minutes, seconds]
            .map((value) => String(value).padStart(2, '0'))
            .join(':');
    });
}

updateCountdowns();
setInterval(updateCountdowns, 1000);
document.addEventListener('visibilitychange', () => updateCountdowns());
