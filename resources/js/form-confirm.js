import { confirmAction } from './confirm-dialog';

let confirmed = false;

export function initializeFormConfirm() {
    // The live feed replaces forms, so listen on the document instead of on each form.
    document.addEventListener('submit', async (event) => {
        if (confirmed) return;

        // A button can ask for its own confirmation, like Publish next to Save.
        const form = event.target;
        const message =
            event.submitter?.dataset.confirm ?? form.dataset.confirm;
        if (!message) return;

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
