import {DoRequest} from "../utils/requests.js";
import {Div, LucideIcon, Text, Image} from "../utils/dom.js";


import '../../css/ui/notifications.css'
import {D2} from "../utils/d2";
import {msg, t} from "@lingui/core/macro";
import {nameEnding, translateWithValues} from "../utils/i18n";

var offset = 0;
var isMore = true;
var list = document.getElementById("notifications");

class Type {
    strings;
    icon;
    accent;
    type;

    constructor(type, strings, icon, accent) {
        this.type = type;
        this.strings = strings;
        this.icon = icon;
        this.accent = accent;
    }

    // sender name is always an element, never part of the translated message
    FillTitle(el, user, reftype, n) {
        let userLink = D2.CustomPlus("a", "", {"href": user.link}, user.name);
        D2.FillTagged(el, this.strings[reftype].title(n), [userLink]);
    }

    GetDescription(title, reftype, n) {
        let description = this.strings[reftype].description;
        if (typeof(description) == "undefined" || description == null) return null;

        return description(title, n);
    }
}

function String(title, description = null) {
    return {title, description};
}

// functions because t has to run after the catalog loads
function GetTypes() {
    return {
        "comment": new Type("comment", {
            "medals": String(() => t`<0/> commented on a medal`, (title) => title),
            "users": String(() => t`<0/> commented on your profile`),
            "snapshots": String(() => t`<0/> commented on a version on Archive`, (title) => title),
        }, "message-square", 278),
        "reply": new Type("reply", {
            "medals": String(() => t`<0/> replied to your comment`, (title) => t`on ${title}`),
            "users": String((n) => {
                if (n.Ref_Comments_Reply_Data?.User_ID === userData.id) {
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
                return translateWithValues(message, {title, titlePossessive, titleEnding: nameEnding(title)});
            }),
            "snapshots": String(() => t`<0/> replied to your comment`, (title) => t`on ${title} on Archive`),
        }, "messages-square", 331),
    };
}

function ParseNotification(n) {
    if (typeof n.SenderData === "string") n.SenderData = JSON.parse(n.SenderData);
    if (typeof n.Ref_Medals_Data === "string") n.Ref_Medals_Data = JSON.parse(n.Ref_Medals_Data);
    if (typeof n.Ref_Snapshots_Data === "string") n.Ref_Snapshots_Data = JSON.parse(n.Ref_Snapshots_Data);
    if (typeof n.Ref_Users_Data === "string") n.Ref_Users_Data = JSON.parse(n.Ref_Users_Data);
    if (typeof n.Ref_Comments_Data === "string") n.Ref_Comments_Data = JSON.parse(n.Ref_Comments_Data);
    if (typeof n.Ref_Comments_Reply_Data === "string") n.Ref_Comments_Reply_Data = JSON.parse(n.Ref_Comments_Reply_Data);
    return n;
}

function GenerateNotification(raw) {
    var n = ParseNotification(raw);

    var reftype = "";
    if (n.Ref_Medals != null) reftype = "medals";
    else if (n.Ref_Snapshots != null) reftype = "snapshots";
    else if (n.Ref_Users != null) reftype = "users";

    var types = GetTypes();

    if (typeof (types[n.Type]) == "undefined") {
        return Text("p", "ERROR: Type " + n.Type + " is not defined!");
    }

    var type = types[n.Type];

    function GetUser() {
        return {
            "name": n.SenderData.Name.toString(),
            "link": "/user/" + n.SenderData.User_ID
        };
    }

    var title = "";
    var link = "";

    switch (reftype) {
        case "medals":
            title = n.Ref_Medals_Data.Name;
            link = `/medals/${n.Ref_Medals}`;
            break;
        case "snapshots":
            title = n.Ref_Snapshots_Data.Version;
            link = `/archive/${n.Ref_Snapshots}`;
            break;
        case "users":
            title = n.Ref_Users_Data.Name;
            link = `/user/${n.Ref_Users}`;
            break;
    }

    var div = Div("a", "notification");
    div.href = link;
    div.style.setProperty("--ahue", type.accent);

    if (n.Read === 0) div.classList.add("unread");

    var notif_right = Div("div", "notification-right");
    var notif_upper = Div("div", "notification-upper");
    var notif_extra = Div("div", "notification-extra");

    var imagei = Image("https://a.ppy.sh/" + n.SenderID, "backdrop", true);
    notif_upper.appendChild(imagei);

    var useExtra = false;

    var icon = LucideIcon(type.icon);
    var texts = Div("div");

    var titletxt = Text("object", "");
    type.FillTitle(titletxt, GetUser(), reftype, n);
    var lower = Text("small", type.GetDescription(title, reftype, n));
    texts.appendChild(titletxt);
    texts.appendChild(lower);
    const notifDate = new Date(n.Date + " UTC");
    const notifDateText = Text("h6", D2.TimeRelative(notifDate));
    notifDateText.setAttribute("tooltip", D2.TimeFull(notifDate, {time: "minutes"}));
    texts.appendChild(notifDateText);
    notif_upper.appendChild(icon);
    notif_upper.appendChild(texts);

    function ReplyThingy(user_id, content) {
        var div = Div("div", "notification-extra-comment");
        div.appendChild(Image("https://a.ppy.sh/" + user_id, "pfp", true));
        div.appendChild(Text("p", content));
        return div;
    }

    if (n.Ref_Comments_Reply_Data !== null) {
        useExtra = true;
        var x = ReplyThingy(n.Ref_Comments_Reply_Data.User_ID, n.Ref_Comments_Reply_Data.Text);
        x.classList.add("faded");
        notif_extra.appendChild(x);
    }
    if (n.Ref_Comments_Data !== null) {
        useExtra = true;
        notif_extra.appendChild(ReplyThingy(n.Ref_Comments_Data.User_ID, n.Ref_Comments_Data.Text));
    }

    notif_right.appendChild(notif_upper);
    if (useExtra) notif_right.appendChild(notif_extra);
    div.appendChild(notif_right);

    return div;
}

var loaded = false;
export default async function LoadMore(auto = true) {
    if (loaded === true && auto === false) {
        loaded = false;
        offset = 0;
        isMore = true;
    }
    loaded = true;
    var more = await DoRequest("POST", "/api/notifications", {offset});
    console.log(more);
    more = more.content;
    isMore = more.length >= 50;
    if (auto === false) {
        list.innerHTML = "";
        list.innerHTML = loader;
    }
    if(more.length == 0) {
        list.innerHTML = "";
        list.appendChild(D2.Div("no-notifs", () => {
            D2.Icon("smile");
            D2.Text("p", t`You have no notifications!`);
        }))
        return;
    }
    for (let notification of more) {
        list.appendChild(GenerateNotification(notification));
    }

    if (isMore) {
        var loadMore = Text("button", t`load more?`, "button big");
        list.appendChild(loadMore);
        loadMore.addEventListener("click", async () => {
            loadMore.remove();
            var loaderContainer = Div("div", "loader-container");
            loaderContainer.innerHTML = loader;
            list.appendChild(loaderContainer);
            await LoadMore();
            loaderContainer.remove();
        });
    }

    DoRequest("POST", "/api/notifications/readall", {"items": JSON.stringify(more)});
    offset += 50;

    if(document.getElementById("notif-pill")) document.getElementById("notif-pill").classList.add("hidden");
}