import { D2, PageData } from "tirian";
import { GetSetting, SanitizeHTML, SetSetting } from "tirian/utils";

function Dismiss(id) {
    const dismissed = GetSetting("dismissedAlerts", {});
    dismissed[id] = true;
    SetSetting("dismissedAlerts", dismissed);
}

function CreateAlert(alert) {
    const element = D2.Div("alert-item", () => {
        const content = D2.StyledText("a", SanitizeHTML(alert.Content), "alert-content");
        if (alert.Link) {
            content.href = alert.Link;
            content.addEventListener("click", () => {
                Dismiss(alert.ID);
            });
        }

        if (alert.Dismissable == 1) {
            D2.Div("dismiss", () => {
                D2.IconOnlyButton("x").addEventListener("click", () => {
                    Dismiss(alert.ID);
                    element.remove();
                });
            });
        }
    });
    return element;
}

export function InitAlerts() {
    const dismissed = GetSetting("dismissedAlerts", {});
    for (const alert of PageData("alerts", [])) {
        if (alert.ID in dismissed) {
            continue;
        }
        document.getElementById("alerts").appendChild(CreateAlert(alert));
    }
}
