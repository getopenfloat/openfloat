// We should just use HTMX for this...

// Adapted from https://developer.mozilla.org/en-US/docs/Web/API/Popover_API/Using
import { updateLocalTimes } from './local-time';

const initialized = new WeakSet();

export function initializeRemotePopovers() {
    document.querySelectorAll('[data-remote-popover]').forEach((element) => {
        if (initialized.has(element)) return;
        initialized.add(element);
        const trigger = element.querySelector('[data-popover-trigger]');
        const panel = element.querySelector('[data-popover-panel]');
        const content = element.querySelector('[data-popover-content]');
        let loaded = false;

        // Adapted from https://javascript.info/coordinates#using-for-fixed-positioning
        // Keep the panel inside the viewport as well.
        function position() {
            const coords = trigger.getBoundingClientRect();
            let left = coords.left;
            if (left + panel.offsetWidth > window.innerWidth - 16) {
                left = window.innerWidth - panel.offsetWidth - 16;
            }
            if (left < 16) left = 16;

            let top = coords.top - panel.offsetHeight;
            if (top < 16) top = coords.bottom;

            panel.style.left = left + 'px';
            panel.style.top = top + 'px';
        }

        async function load(url = element.dataset.popoverUrl) {
            if (loaded) return;
            loaded = true;
            content.textContent = 'Loading...';

            try {
                const response = await fetch(url);
                if (!response.ok) throw new Error();
                content.innerHTML = await response.text();
                updateLocalTimes();
            } catch {
                loaded = false;
                content.textContent =
                    'Could not load details. Open again to retry.';
            }
            position();
        }

        content.addEventListener('click', (event) => {
            const link = event.target.closest('[data-popover-pagination] a');
            if (
                !link ||
                event.ctrlKey ||
                event.metaKey ||
                event.shiftKey ||
                event.altKey
            )
                return;
            event.preventDefault();
            loaded = false;
            load(link.href);
        });

        panel.addEventListener('toggle', (event) => {
            // Here to handle keyboard etc. (but yeah mainly opened via the pointerenter)
            if (event.newState === 'open') {
                position();
                load();
            }
        });
        element.addEventListener('pointerenter', (event) => {
            if (event.pointerType === 'mouse') panel.showPopover();
        });
        element.addEventListener('pointerleave', () => {
            if (!element.contains(document.activeElement)) panel.hidePopover();
        });
    });
}
