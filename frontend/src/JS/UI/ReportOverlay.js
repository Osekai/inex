import { t } from "@lingui/core/macro";
import { D2 } from "tirian";
import { Overlay, PushToast } from "tirian/ui";

// send gets what they typed
export function ReportOverlay(title, send) {
    let text, submit, cancel;
    const panel = D2.Div("basic-modal basic-modal-input", () => {
        D2.LucideIcon("triangle-alert");
        D2.Text("h1", title);
        text = D2.TextArea("");
        D2.Div("button-row", () => {
            cancel = D2.Button(t`Cancel`);
            submit = D2.Button(t`Send`, "cta disabled");
        });
    });

    const overlay = new Overlay(panel);
    overlay.allowclickoff = false;

    text.addEventListener("input", () => {
        submit.classList.toggle("disabled", text.value.trim() === "");
    });
    cancel.addEventListener("click", () => {
        overlay.remove();
    });
    submit.addEventListener("click", async () => {
        panel.classList.add("loading");
        try {
            const resp = await send(text.value);
            if (resp.success) {
                overlay.remove();
                PushToast({ theme: "success", content: t`Thanks for the report! We'll look into it soon!` });
            }
        } finally {
            panel.classList.remove("loading");
        }
    });
}
