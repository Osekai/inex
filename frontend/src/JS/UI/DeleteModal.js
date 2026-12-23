import { t } from "@lingui/core/macro";
import { DoRequestWithLoader } from "tirian";
import { Modal, ModalButton, ModalIcon } from "tirian/ui";

// asks first, onDeleted runs once it's gone
export function DeleteModal(url, onDeleted) {
    const modal = new Modal(t`Are you sure you want to delete this post?`, t`This cannot be undone!`, [
        new ModalButton(t`Delete`, async () => {
            modal.close();
            const resp = await DoRequestWithLoader("POST", url, null, t`Deleting`);
            if (resp.success) {
                onDeleted();
            }
        }),
        new ModalButton(t`Cancel`, () => {
            modal.close();
        }),
    ], new ModalIcon("triangle-alert", "#ff623e"));
}
