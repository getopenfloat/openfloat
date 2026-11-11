const page = document.documentElement;
const themeToggle = document.querySelector('[data-theme-toggle]');
const systemTheme = window.matchMedia('(prefers-color-scheme: dark)');

let followSystemTheme = true;

try {
    const savedTheme = localStorage.getItem('openfloat-theme');
    followSystemTheme = savedTheme !== 'light' && savedTheme !== 'dark';
} catch {
    // Idk man just use the system preference
}

function updateThemeToggle() {
    const darkMode = page.dataset.theme === 'dark';
    themeToggle.checked = darkMode;
    themeToggle.title = darkMode
        ? 'Switch to light theme'
        : 'Switch to dark theme';
}

themeToggle.addEventListener('change', () => {
    followSystemTheme = false;

    page.dataset.theme = themeToggle.checked ? 'dark' : 'light';

    try {
        localStorage.setItem('openfloat-theme', page.dataset.theme);
    } catch {}

    updateThemeToggle();
});

systemTheme.addEventListener('change', () => {
    if (followSystemTheme) {
        page.dataset.theme = systemTheme.matches ? 'dark' : 'light';
        updateThemeToggle();
    }
});
updateThemeToggle();

// Update every weapon countdown once per second (see https://daisyui.com/components/countdown).
// TODO: Maybe change this so that in the future it's server-side? Or save the initial date so that when the user temporarily leaves the app this doesn't break
setInterval(() => {
    document.querySelectorAll('.weapon-countdown').forEach((countdown) => {
        const parts = countdown.querySelectorAll('span');
        const hours = Number(parts[0].textContent);
        const minutes = Number(parts[1].textContent);
        const seconds = Number(parts[2].textContent);
        let remaining = hours * 3600 + minutes * 60 + seconds;

        if (remaining === 0) return;
        remaining -= 1;

        const values = [
            Math.floor(remaining / 3600),
            Math.floor((remaining % 3600) / 60),
            remaining % 60,
        ];

        parts.forEach((part, index) => {
            part.style.setProperty('--value', values[index]);
            part.textContent = values[index];
            part.setAttribute('aria-label', values[index]);
        });
    });
}, 1000);
