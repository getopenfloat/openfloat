const draftForm = document.querySelector('[data-listing-draft]');

if (draftForm) {
    const kind = draftForm.querySelector('[name="kind"]');
    const priceLabel = draftForm.querySelector('label[for="price"]');
    const deadline = draftForm.querySelector('[data-auction-deadline]');
    const deadlineInput = deadline.querySelector('#deadline');
    const deadlineSummary = deadline.querySelector('#deadline-summary');
    const deadlineDisplay = deadline.querySelector('#deadline-display');
    const durationButtons = deadline.querySelectorAll('[data-auction-hours]');
    const minute = 60_000;
    const minutesPerHour = 60;
    const endTime = new Intl.DateTimeFormat('en-US', {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
    });
    const pad = (number) => String(number).padStart(2, '0');
    const localInputValue = (date) =>
        `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}T${pad(date.getHours())}:${pad(date.getMinutes())}`;

    // the deadline input is local time, tell the server which timezone that is
    const timezoneInput = draftForm.querySelector('[data-deadline-timezone]');
    if (timezoneInput)
        timezoneInput.value = Intl.DateTimeFormat().resolvedOptions().timeZone;

    // the server rendered in UTC, show it in local time
    const savedInstant = Date.parse(deadline.dataset.deadlineIso ?? '');
    if (Number.isFinite(savedInstant)) {
        const savedLocal = localInputValue(new Date(savedInstant));
        const savedValues = JSON.parse(draftForm.dataset.savedValues ?? '{}');
        if ('deadline' in savedValues) {
            savedValues.deadline = savedLocal;
            draftForm.dataset.savedValues = JSON.stringify(savedValues);
        }
        if (
            deadlineInput.value ===
            new Date(savedInstant).toISOString().slice(0, 16)
        )
            deadlineInput.value = savedLocal;
    }

    function deadlineMessage(minutes) {
        if (!Number.isFinite(minutes)) return 'Auction duration';
        if (minutes <= 0) return 'Choose a future end time.';

        const hours = Math.round(minutes / minutesPerHour);
        let amount = minutes;
        let unit = 'minute';
        if (hours >= 24) {
            amount = Math.round(minutes / (24 * minutesPerHour));
            unit = 'day';
        } else if (minutes >= minutesPerHour) {
            amount = hours;
            unit = 'hour';
        }

        return `Ends in about ${amount} ${unit}${amount === 1 ? '' : 's'}`;
    }

    function updateDeadline() {
        if (deadlineInput.disabled) return;

        const timestamp = Date.parse(deadlineInput.value);
        const formatted = Number.isFinite(timestamp)
            ? endTime.format(timestamp)
            : '';
        deadlineDisplay.toggleAttribute('hidden', !formatted);
        if (deadlineDisplay.textContent !== formatted) {
            deadlineDisplay.textContent = formatted;
        }

        const minutes = Math.ceil((timestamp - Date.now()) / minute);
        const message = deadlineMessage(minutes);
        if (deadlineSummary.textContent !== message) {
            deadlineSummary.textContent = message;
        }
    }

    durationButtons.forEach((button) => {
        button.addEventListener('click', () => {
            const endMinute =
                Math.ceil(Date.now() / minute) +
                Number(button.dataset.auctionHours) * minutesPerHour;
            deadlineInput.value = localInputValue(new Date(endMinute * minute));
            updateDeadline();
        });
    });

    deadlineInput.addEventListener('input', updateDeadline);

    const updateFields = () => {
        const isAuction = kind.value === 'auction';
        priceLabel.textContent = isAuction
            ? 'Starting bid (credits)'
            : 'Selling price (credits)';
        deadline.hidden = !isAuction;
        deadlineInput.disabled = !isAuction;
        deadlineInput.required = isAuction;
        updateDeadline();
    };

    kind.addEventListener('change', updateFields);
    window.addEventListener('pageshow', updateFields);

    updateFields();
    setInterval(updateDeadline, 30_000);
}
