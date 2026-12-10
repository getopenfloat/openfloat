// Adapted from https://www.w3schools.com/howto/howto_js_countdown.asp
// Display each auction as "17d 20h" or HH:MM:SS and hide its actions once the deadline passes.
export function updateCountdowns() {
    document.querySelectorAll('[data-deadline]').forEach((countdown) => {
        const deadline = Date.parse(countdown.dataset.deadline);
        const remaining = Math.max(
            0,
            Math.ceil((deadline - Date.now()) / 1000),
        );
        const days = Math.floor(remaining / 86400);
        const hours = Math.floor((remaining % 86400) / 3600);
        const minutes = Math.floor((remaining % 3600) / 60);
        const seconds = remaining % 60;

        const clock = [hours, minutes, seconds]
            .map((value) => String(value).padStart(2, '0'))
            .join(':');
        countdown.textContent = days > 0 ? `${days}d ${hours}h` : clock;

        // So that similar-listing cards dont disable the main listing's controls, they're passive!
        const card = countdown.closest('[data-live-card]');
        if (!card || remaining > 0 || 'passive' in countdown.dataset) return;
        // It HAS finished, now:
        card.querySelectorAll('[data-listing-action]').forEach((action) => {
            action.hidden = true;
        });
        const status = card.querySelector('[data-listing-status]');
        if (status) status.hidden = false;
    });
}

updateCountdowns();
setInterval(updateCountdowns, 1000);
document.addEventListener('visibilitychange', () => updateCountdowns());
