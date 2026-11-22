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
    }
}

document.querySelectorAll('[data-dropdown]').forEach((dropdown) => {
    const trigger = dropdown.querySelector('[data-dropdown-trigger]');
    const selection = trigger.querySelector('[data-dropdown-selection]');

    if (selection) {
        dropdown.addEventListener('click', (event) => {
            const option = event.target;
            if (
                activeDropdown === dropdown &&
                option.type === 'radio' &&
                option.labels?.length
            ) {
                selection.textContent = option.labels[0].textContent.trim();
                trigger.focus();
                setActiveDropdown(null);
            }
        });
    }

    dropdown.addEventListener('focusout', (event) => {
        if (
            activeDropdown === dropdown &&
            !dropdown.contains(event.relatedTarget)
        )
            setActiveDropdown(null);
    });
    trigger.addEventListener('click', () => {
        setActiveDropdown(activeDropdown === dropdown ? null : dropdown);
    });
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
