// Opens and closes the navbar links on small screens. The animation itself is CSS (.navbar-menu in app.css).
const toggle = document.querySelector('[data-navbar-toggle]');
const menu = document.querySelector('[data-navbar-menu]');

function setOpen(open) {
    toggle.setAttribute('aria-expanded', open);
    toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    menu.toggleAttribute('data-open', open);
}

if (toggle && menu) {
    toggle.addEventListener('click', () => {
        setOpen(toggle.getAttribute('aria-expanded') !== 'true');
    });

    // Escape closes the menu and puts focus back on the toggle.
    document.addEventListener('keydown', (event) => {
        if (
            event.key === 'Escape' &&
            toggle.getAttribute('aria-expanded') === 'true'
        ) {
            setOpen(false);
            toggle.focus();
        }
    });
}
