import "tirian/icons/lucide.css";
import "./Css/Site.css";
import { D2, Tirian } from "tirian";
import { InitAlerts } from "./JS/UI/Alerts.js";
import { InitProfileLinks } from "./JS/UI/ProfileLinks.js";
import { RoleBadge } from "./JS/UI/RoleBadge.js";
import { InitSettings } from "./JS/UI/Settings.js";
import { InitNotifications } from "./JS/UI/Notifications.js";
import { InitBugReporter } from "./JS/UI/BugReporter.js";
import { InitProcess } from "./JS/UI/Process.js";
import { CurrentUser } from "./JS/Utils/User.js";

// the site's own spinner instead of tirian's, it's in the Base layout
D2.Loader = (small = true) => {
    return D2.Div("loader-centered", (loader) => {
        const spinner = document.getElementById("spinner").content.querySelector("svg").cloneNode(true);
        if (small === true) {
            spinner.classList.add("spinner-small");
        }
        loader.appendChild(spinner);
    });
};

const tirian = new Tirian();
tirian.dragScroll = true;
tirian.Start();

InitSettings();
InitAlerts();
InitProfileLinks();
InitNotifications();
InitBugReporter();
InitProcess();

const user = CurrentUser();
if (user !== null) {
    for (const role of user.roles) {
        document.getElementById("roles").appendChild(RoleBadge(role));
    }
}
