// Server-rendered times are in UTC; rewrite the user-facing ones in local time.
const dateTime = new Intl.DateTimeFormat(undefined, {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});
const dateOnly = new Intl.DateTimeFormat(undefined, {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});
const timeOnly = new Intl.DateTimeFormat(undefined, {
    hour: '2-digit',
    minute: '2-digit',
    hourCycle: 'h23',
});

function update(element) {
    const instant = Date.parse(element.getAttribute('datetime') ?? '');
    if (Number.isFinite(instant)) {
        const date = new Date(instant);
        const text =
            element.dataset.localTime === 'date'
                ? dateOnly.format(date)
                : element.dataset.localTime === 'smart' &&
                    date.toDateString() === new Date().toDateString()
                  ? timeOnly.format(date)
                  : dateTime.format(date);
        element.textContent = text;
    }
    if (element.dataset.localTitle) {
        const instant = Date.parse(element.dataset.localTitle);
        if (Number.isFinite(instant)) {
            element.title = dateTime.format(new Date(instant));
        }
    }
}

export function updateLocalTimes() {
    document
        .querySelectorAll('[data-local-time], [data-local-title]')
        .forEach(update);
}

// Fill hidden timezone inputs with the browser zone and show it in their labels. Call once on load.
export function initializeTimezoneInputs() {
    const timezone = Intl.DateTimeFormat().resolvedOptions().timeZone;
    document.querySelectorAll('[data-timezone-input]').forEach((input) => {
        input.value = timezone;
        input.dataset.timezoneLabels?.split(',').forEach((id) => {
            const label = document.querySelector(`label[for="${id}"]`);
            if (label) label.textContent = `${label.textContent} (${timezone})`;
        });
    });
}
