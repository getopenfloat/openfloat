let activeDropdown = null;
let hoverTimer;

function setActiveDropdown(dropdown) {
    clearTimeout(hoverTimer);
    if (activeDropdown === dropdown) return;

    if (activeDropdown) {
        activeDropdown.querySelector('[data-dropdown-panel]').hidden = true;
        activeDropdown
            .querySelector('[data-dropdown-trigger]')
            .setAttribute('aria-expanded', 'false');
    }
    activeDropdown = dropdown;
    if (dropdown) {
        dropdown.querySelector('[data-dropdown-panel]').hidden = false;
        dropdown
            .querySelector('[data-dropdown-trigger]')
            .setAttribute('aria-expanded', 'true');
        dropdown.dispatchEvent(new Event('dropdown-open'));
    }
}

document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
    const trigger = dropdown.querySelector('[data-dropdown-trigger]');

    dropdown.addEventListener('pointerenter', (event) => {
        if (event.pointerType === 'mouse') {
            clearTimeout(hoverTimer);
            hoverTimer = setTimeout(() => setActiveDropdown(dropdown), 150);
        }
    });
    dropdown.addEventListener('pointerleave', () => {
        clearTimeout(hoverTimer);
        if (
            activeDropdown === dropdown &&
            !dropdown.contains(document.activeElement)
        )
            setActiveDropdown(null);
    });
    dropdown.addEventListener('focusin', () => setActiveDropdown(dropdown));
    dropdown.addEventListener('focusout', (event) => {
        if (
            activeDropdown === dropdown &&
            !dropdown.contains(event.relatedTarget)
        )
            setActiveDropdown(null);
    });
    trigger.addEventListener('click', () => setActiveDropdown(dropdown));
});

document.addEventListener('click', (event) => {
    clearTimeout(hoverTimer);
    if (activeDropdown && !activeDropdown.contains(event.target))
        setActiveDropdown(null);
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        clearTimeout(hoverTimer);
        if (activeDropdown) {
            activeDropdown.querySelector('[data-dropdown-trigger]').focus();
            setActiveDropdown(null);
        }
    }
});
