const page = document.documentElement;
const themeToggle = document.querySelector('[data-theme-toggle]');

themeToggle.addEventListener('click', () => {
    page.dataset.theme = page.dataset.theme === 'dark' ? 'light' : 'dark';
    try {
        localStorage.setItem('openfloat-theme', page.dataset.theme);
    } catch {}
});
