// The float slider used by the market filters and the price alert form.
// The number inputs ([data-wear-input]) are what gets submitted: the slider and the
// exterior buttons just follow them. onChange('slide') runs while a thumb is dragged,
// onChange('pick') when an exterior button or the reset button is clicked.
export function bindWearFilter(box, onChange = () => {}) {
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
            onChange('slide');
        } else if (event.target.dataset.wearInput) {
            showWear();
        }
    });

    box.addEventListener('click', (event) => {
        const preset = event.target.closest('[data-wear-preset]');
        if (preset) {
            const on = preset.getAttribute('aria-pressed') === 'true';
            setWear(on ? '' : preset.dataset.min, on ? '' : preset.dataset.max);
            onChange('pick');
        } else if (event.target.closest('[data-wear-reset]')) {
            setWear('', '');
            onChange('pick');
        }
    });

    showWear();
}

// The price alert forms: nothing to do on change, the form is submitted by hand.
export function initializeWearFilters() {
    document
        .querySelectorAll('[data-wear-filter]')
        .forEach((box) => bindWearFilter(box));
}
