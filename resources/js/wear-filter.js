// The float slider of the price alert form, like the market's but without searching.
// The number inputs are what gets submitted; the slider and exterior buttons follow them.
function initializeWearFilter(box) {
    const slider = box.querySelector('[data-wear-slider]');
    const [minRange, maxRange] = box.querySelectorAll('[data-wear-range]');
    const minFloat = box.querySelector('[data-wear-input="min"]');
    const maxFloat = box.querySelector('[data-wear-input="max"]');

    function showWear() {
        const min = minFloat.value === '' ? 0 : Number(minFloat.value);
        const max = maxFloat.value === '' ? 1 : Number(maxFloat.value);
        minRange.value = min;
        maxRange.value = max;
        slider.style.setProperty('--min', min);
        slider.style.setProperty('--max', max);
        box.querySelectorAll('[data-wear-preset]').forEach((preset) =>
            preset.setAttribute(
                'aria-pressed',
                String(
                    Number(preset.dataset.min) === min &&
                        Number(preset.dataset.max) === max,
                ),
            ),
        );
    }

    function setWear(min, max) {
        minFloat.value = min;
        maxFloat.value = max;
        showWear();
    }

    box.addEventListener('input', (event) => {
        if (event.target.dataset.wearRange) {
            const min = Math.min(minRange.value, maxRange.value);
            const max = Math.max(minRange.value, maxRange.value);
            setWear(min > 0 ? min : '', max < 1 ? max : '');
        } else if (event.target.dataset.wearInput) {
            showWear();
        }
    });

    box.addEventListener('click', (event) => {
        const preset = event.target.closest('[data-wear-preset]');
        if (preset) {
            const on = preset.getAttribute('aria-pressed') === 'true';
            setWear(on ? '' : preset.dataset.min, on ? '' : preset.dataset.max);
        } else if (event.target.closest('[data-wear-reset]')) {
            setWear('', '');
        }
    });

    showWear();
}

export function initializeWearFilters() {
    document
        .querySelectorAll('[data-wear-filter]')
        .forEach(initializeWearFilter);
}
