let activeDropdown = null;

function setActiveDropdown(dropdown) {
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

    // Hover only for real mice, a touch tap also fires pointerenter and would fight the click
    dropdown.addEventListener('pointerenter', (event) => {
        if (event.pointerType === 'mouse') setActiveDropdown(dropdown);
    });
    dropdown.addEventListener('pointerleave', () => {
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
    if (activeDropdown && !activeDropdown.contains(event.target))
        setActiveDropdown(null);
});

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') {
        if (activeDropdown) {
            activeDropdown.querySelector('[data-dropdown-trigger]').focus();
            setActiveDropdown(null);
        }
    }
});
