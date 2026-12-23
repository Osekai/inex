import { D2, DoRequest } from "tirian";
import { OnPageChange } from "tirian/ui";
import { GetSetting, OnSetting } from "tirian/utils";
import tippy from "tippy.js";
import "tippy.js/dist/tippy.css";
import { GetClub } from "../Utils/Clubs.js";
import "../../Css/UI/ProfilePopup.css";

// links to /profiles/{id} go to osu! instead when that's what they picked, and show who it is on hover.
// no-url-replace on it or anything around it opts out
const links = new Map();

function UpdateHref(link, userId) {
    if (GetSetting("global.profileLinks", "osekai") === "osu") {
        link.href = "https://osu.ppy.sh/users/" + userId;
    } else {
        link.href = "/profiles/" + userId;
    }
}

function CreatePopup(profile) {
    const popup = D2.DivLink("/profiles/" + profile.User_ID, "profile-popup loaded", () => {
        D2.Div("profile-header", () => {
            D2.Image("pfp", "https://a.ppy.sh/" + profile.User_ID);
            D2.Text("h2", profile.Name);
            if (profile.Country_Code !== null) {
                D2.Image("flag", "/assets/flags/4x3/" + profile.Country_Code.toLowerCase() + ".svg");
            }
        });

        const medals = profile.Count_Medals ?? 0;
        const percentage = (medals / profile.Medals_Total * 100).toFixed(2);
        const club = GetClub(percentage);
        D2.Div("profile-medals " + club.className, () => {
            D2.Div("", () => {
                D2.Text("p", `${percentage}% medals (${medals}/${profile.Medals_Total})`);
                D2.Text("h3", club.name);
            });
            D2.Image("", club.icon);
        });
    });
    popup.setAttribute("no-url-replace", "");
    return popup;
}

function AddPopup(link, userId) {
    let loaded = false;
    tippy(link, {
        content: D2.Div("profile-popup", () => {
            D2.Loader(true);
        }),
        interactive: true,
        interactiveBorder: 10,
        appendTo: () => document.body,
        placement: "top",
        delay: [100, 0],
        onShow: async (instance) => {
            if (loaded) {
                return;
            }
            loaded = true;
            const resp = await DoRequest("POST", "/api/profiles/quick/" + userId);
            if (resp.success) {
                instance.setContent(CreatePopup(resp.content));
            } else {
                instance.hide();
            }
        },
    });
}

function Apply() {
    for (const link of document.querySelectorAll('a[href^="/profiles/"]')) {
        if (links.has(link) || link.closest("[no-url-replace]") !== null) {
            continue;
        }
        const userId = link.getAttribute("href").split("/")[2];
        links.set(link, userId);
        link.target = "_blank";
        UpdateHref(link, userId);
        AddPopup(link, userId);
    }

    // comments and owners get replaced a lot
    for (const link of links.keys()) {
        if (!link.isConnected) {
            link._tippy?.destroy();
            links.delete(link);
        }
    }
}

export function InitProfileLinks() {
    OnPageChange(Apply);
    OnSetting("global.profileLinks", () => {
        for (const [link, userId] of links) {
            UpdateHref(link, userId);
        }
    });
}
