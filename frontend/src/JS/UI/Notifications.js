import { msg, t } from "@lingui/core/macro";
import { D2, DoRequest } from "tirian";
import { nameEnding, translateWithValues } from "tirian/translations";
import { CurrentUser } from "../Utils/User.js";

const PER_PAGE = 50;

let offset = 0;
let list = null;

class Type {
    constructor(type, strings, icon, accent) {
        this.type = type;
        this.strings = strings;
        this.icon = icon;
        this.accent = accent;
    }

    // sender name is always an element, never part of the translated message
    FillTitle(el, user, reftype, n) {
        const userLink = D2.CustomPlus("a", "", { href: user.link }, user.name);
        D2.FillTagged(el, this.strings[reftype].title(n), [userLink]);
    }

    GetDescription(title, reftype, n) {
        const description = this.strings[reftype].description;
        if (description === null) {
            return "";
        }
        return description(title, n);
    }
}

function Strings(title, description = null) {
    return { title, description };
}

// functions because t has to run after the catalog loads
function GetTypes() {
    return {
        "comment": new Type("comment", {
            "medals": Strings(() => t`<0/> commented on a medal`, (title) => title),
            "users": Strings(() => t`<0/> commented on your profile`),
            "archive": Strings(() => t`<0/> commented on a version on Archive`, (title) => title),
        }, "message-square", 278),
        "reply": new Type("reply", {
            "medals": Strings(() => t`<0/> replied to your comment`, (title) => t`on ${title}`),
            "users": Strings((n) => {
                if (n.Ref_Comments_Reply_Data?.User_ID === CurrentUser().id) {
                    return t`<0/> replied to your comment`;
                }
                return t`<0/> replied to a comment`;
            }, (title) => {
                let titlePossessive = title + "'s";
                if (title.endsWith("s")) {
                    titlePossessive = title + "'";
                }
                const message = msg({
                    message: "on {titlePossessive} profile",
                    comment: "{titlePossessive} is the english possessive (\"peppy's\"), use {title} instead. {titleEnding} is vowel, consonant or other (numbers, symbols), for a select if the ending changes.",
                });
                return translateWithValues(message, { title, titlePossessive, titleEnding: nameEnding(title) });
            }),
            "archive": Strings(() => t`<0/> replied to your comment`, (title) => t`on ${title} on Archive`),
        }, "messages-square", 331),
    };
}

function ReplyThingy(userId, content) {
    return D2.Div("notification-extra-comment", () => {
        D2.Image("pfp", "https://a.ppy.sh/" + userId, null, "", true);
        D2.Text("p", content);
    });
}

function GenerateNotification(n) {
    let reftype = "";
    let title = "";
    let link = "";
    if (n.Ref_Medals !== null) {
        reftype = "medals";
        title = n.Ref_Medals_Data?.Name ?? "";
        link = `/medals/${n.Ref_Medals}`;
    } else if (n.Ref_Archive !== null) {
        reftype = "archive";
        title = n.Ref_Archive_Data?.Version ?? "";
        link = `/archive/${n.Ref_Archive}`;
    } else if (n.Ref_Users !== null) {
        reftype = "users";
        title = n.Ref_Users_Data?.Name ?? "";
        link = `/profiles/${n.Ref_Users}`;
    }

    const type = GetTypes()[n.Type];
    if (type === undefined) {
        return D2.Text("p", "ERROR: Type " + n.Type + " is not defined!");
    }
    const user = {
        name: n.SenderData.Name.toString(),
        link: "/profiles/" + n.SenderData.User_ID,
    };

    const div = D2.DivLink(link, "notification");
    // these stay in this tab, without the hover popup
    div.setAttribute("no-url-replace", "");
    div.style.setProperty("--ahue", type.accent);
    if (n.Read === 0) {
        div.classList.add("unread");
    }

    const right = D2.Div("notification-right", () => {
        D2.Div("notification-upper", () => {
            D2.Image("backdrop", "https://a.ppy.sh/" + n.SenderID, null, "", true);
            D2.LucideIcon(type.icon);
            D2.Div("", () => {
                const titleText = D2.Text("object", "");
                type.FillTitle(titleText, user, reftype, n);
                D2.Text("small", type.GetDescription(title, reftype, n));
                const date = new Date(n.Date + " UTC");
                const dateText = D2.Text("h6", D2.TimeRelative(date));
                dateText.setAttribute("tooltip", D2.TimeFull(date, { time: "minutes" }));
            });
        });

        if (n.Ref_Comments_Data === null && n.Ref_Comments_Reply_Data === null) {
            return;
        }
        D2.Div("notification-extra", (extra) => {
            if (n.Ref_Comments_Reply_Data !== null) {
                const reply = ReplyThingy(n.Ref_Comments_Reply_Data.User_ID, n.Ref_Comments_Reply_Data.Text);
                reply.classList.add("faded");
                extra.appendChild(reply);
            }
            if (n.Ref_Comments_Data !== null) {
                extra.appendChild(ReplyThingy(n.Ref_Comments_Data.User_ID, n.Ref_Comments_Data.Text));
            }
        });
    });
    div.appendChild(right);

    return div;
}

// fromStart for opening the panel, without it the next page is added
async function LoadMore(fromStart = false) {
    if (fromStart) {
        offset = 0;
    }
    const response = await DoRequest("POST", "/api/notifications", { offset });
    const more = response.content;

    if (fromStart) {
        list.replaceChildren();
    }
    if (offset === 0 && more.length === 0) {
        list.appendChild(D2.Div("no-notifs", () => {
            D2.LucideIcon("smile");
            D2.Text("p", t`You have no notifications!`);
        }));
        return;
    }
    for (const notification of more) {
        list.appendChild(GenerateNotification(notification));
    }

    if (more.length >= PER_PAGE) {
        const loadMore = D2.Text("button", t`load more?`, "button big");
        list.appendChild(loadMore);
        loadMore.addEventListener("click", async (event) => {
            // the dropdown would take a removed button for a click outside of it
            event.stopPropagation();
            loadMore.remove();
            const loader = D2.Div("loader-container", [D2.Loader(false)]);
            list.appendChild(loader);
            await LoadMore();
            loader.remove();
        });
    }

    DoRequest("POST", "/api/notifications/readall", { items: JSON.stringify(more.map((item) => ({ ID: item.ID }))) }, { toast: false });
    offset += PER_PAGE;

    document.getElementById("notif-pill")?.classList.add("hidden");
}

export function InitNotifications() {
    const overlay = document.getElementById("notifications-overlay");
    // not there when logged out
    if (overlay === null) {
        return;
    }
    list = document.getElementById("notifications");
    overlay.addEventListener("open", () => {
        LoadMore(true);
    });
}
