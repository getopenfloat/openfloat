import { confirmAction } from './confirm-dialog';

let confirmed = false;

export function initializeFormConfirm() {
    // The live feed replaces forms, so listen on the document instead of on each form.
    document.addEventListener('submit', async (event) => {
        if (confirmed) {
            confirmed = false;
            return;
        }

        // A button can ask for its own confirmation, like Publish next to Save.
        const form = event.target;
        const message =
            event.submitter?.dataset.confirm ?? form.dataset.confirm;
        if (!message) return;

        event.preventDefault();
        if (!(await confirmAction(message))) return;

        confirmed = true;
        form.requestSubmit(event.submitter);
    });
}
