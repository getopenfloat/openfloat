import { confirmAction } from './confirm-dialog';

let confirmed = false;

export function initializeFormConfirm() {
    // The live feed replaces forms, so listen on the document instead of on each form.
    document.addEventListener('submit', async (event) => {
        if (confirmed) return;

        // A button can ask for its own confirmation, like Publish next to Save.
        const form = event.target;
        let message = event.submitter?.dataset.confirm ?? form.dataset.confirm;
        if (!message) return;
        // "{amount}" shows what was typed in the amount field, such as the bid, since the server can't know it.
        const amount = form.elements.namedItem('amount');
        if (amount?.value && Number.isFinite(Number(amount.value)))
            message = message.replaceAll(
                '{amount}',
                Number(amount.value).toFixed(2),
            );

        event.preventDefault();
        if (!(await confirmAction(message))) return;

        // The live feed may have swapped the form while the dialog was open, and a detached form can't submit.
        if (!form.isConnected) {
            form.hidden = true;
            document.body.append(form);
        }

        // requestSubmit fires submit right away, so this only lets our own resubmit through.
        confirmed = true;
        form.requestSubmit(event.submitter);
        confirmed = false;
    });
}
