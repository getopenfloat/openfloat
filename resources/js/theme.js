const page = document.documentElement;
const themeToggle = document.querySelectorAll('[data-theme-toggle]');

themeToggle.forEach((button) =>
    button.addEventListener('click', () => {
        page.dataset.theme = page.dataset.theme === 'dark' ? 'light' : 'dark';
        try {
            localStorage.setItem('openfloat-theme', page.dataset.theme);
        } catch {}
    }),
);
