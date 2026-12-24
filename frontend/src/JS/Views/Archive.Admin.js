import "../../Css/Views/ArchiveAdmin.css";

import {D2, DoRequest, DoRequestWithLoader, View} from "tirian";
import {UTCify} from "tirian/utils";
import {PushToast} from "tirian/ui";
import {InputTextarea} from "../Utils/InputTextarea.js";

const STATUS_NAMES = ["Pending", "Accepted", "Denied"];

function EditorUrl(id) {
    return "/archive/" + id + "?versiontab=edit";
}

async function LoadCreate() {
    let outer = document.getElementById("create");
    if (outer == null) return;

    let groups = (await DoRequest("GET", "/api/archive/groups"))['content'];

    let version, releaseDate, group;
    D2._appendChildren(outer, () => {
        // same slide fields as the editor
        D2.Div("form", () => {
            D2.Div("input-with-text slide", () => {
                D2.Text("p", "Version");
                version = D2.Input("", "text");
            });
            D2.Div("input-with-text slide", () => {
                D2.Text("p", "Release Date");
                releaseDate = D2.Input("", "date");
            });
            D2.Div("input-with-text slide", () => {
                D2.Text("p", "Group");
                let options = groups.map(g => ({"name": g.Group_Name, "value": g.ID}));
                group = D2.Dropdown(options, options[0]?.value);
            });
        });
        let create = D2.Text("button", "Create", "lumen-button");
        create.addEventListener("click", async () => {
            let resp = await DoRequestWithLoader("POST", "/api/archive/create", {
                "Version": version.value,
                "Release_Date": releaseDate.value,
                "Group_ID": group.value
            }, "Creating");
            if (!resp.success) {
                PushToast({theme: "error", content: resp.message});
                return;
            }
            window.location.href = EditorUrl(resp.content.ID);
        });
    });
}

function RenderSubmissions(outer, submissions) {
    outer.innerHTML = "";
    if (submissions.length == 0) {
        outer.appendChild(D2.Text("p", "No submissions yet.", "archive-admin-info"));
        return;
    }

    for (let submission of submissions) {
        outer.appendChild(D2.Div("archive-admin-row", () => {
            D2.Div("info", () => {
                D2.Text("h1", submission.Title);
                let by = submission.Username ?? ("#" + submission.User_ID);
                D2.Text("p", "by " + by + " · " + D2.TimeFull(UTCify(submission.Date), {style: "short"}) + " · " + STATUS_NAMES[submission.Status]);
                if (submission.Description != null) D2.Text("p", submission.Description, "description");
                let link = D2.Link(submission.Link, "", submission.Link);
                link.target = "_blank";
            });

            let setStatus = async (status) => {
                let resp = await DoRequest("POST", "/api/archive/admin/submissions/" + submission.ID + "/status", {"status": status});
                if (!resp.success) {
                    PushToast({theme: "error", content: resp.message});
                    return;
                }
                RenderSubmissions(outer, resp.content);
            };

            if (submission.Status != 1) {
                let accept = D2.Text("button", "Accept", "lumen-button");
                accept.addEventListener("click", () => setStatus(1));
            }
            if (submission.Status != 2) {
                let deny = D2.Text("button", "Deny", "lumen-button border");
                deny.addEventListener("click", () => setStatus(2));
            }
        }));
    }
}

async function LoadSubmissions() {
    let outer = document.getElementById("submissions");
    if (outer == null) return;
    outer.appendChild(D2.Loader(false));

    let resp = await DoRequest("GET", "/api/archive/admin/submissions");
    if (!resp.success) {
        outer.innerHTML = "";
        outer.appendChild(D2.Text("p", resp.message, "archive-admin-info"));
        return;
    }
    RenderSubmissions(outer, resp.content);
}

function RenderFeatured(outer, features) {
    outer.innerHTML = "";
    if (features.length == 0) {
        outer.appendChild(D2.Text("p", "Nothing's been featured yet.", "archive-admin-info"));
        return;
    }

    for (let feature of features) {
        outer.appendChild(D2.Div("archive-admin-row", () => {
            D2.Div("info", () => {
                D2.Text("h1", (feature.Meta_Name ?? "") + " " + (feature.Version ?? "(deleted version)"));
                let status = "ended";
                if (feature.Active == 1) status = "active";
                D2.Text("p", status + " · until " + D2.TimeFull(UTCify(feature.End_Date), {style: "short"}) + " · by " + (feature.Created_By_Name ?? ("#" + feature.Created_By)));
                D2.Text("p", feature.Description, "description");
            });
            if (feature.Active == 1) {
                D2.Text("span", "live", "archive-admin-pill live");
            }
            let del = D2.Text("button", "Delete", "lumen-button border");
            del.addEventListener("click", async () => {
                let resp = await DoRequest("POST", "/api/archive/admin/featured/" + feature.ID + "/delete");
                if (!resp.success) {
                    PushToast({theme: "error", content: resp.message});
                    return;
                }
                RenderFeatured(outer, resp.content);
            });
        }));
    }
}

async function LoadFeatured() {
    let create = document.getElementById("featured_create");
    let list = document.getElementById("featured_list");
    if (create == null) return;

    let all = (await DoRequest("GET", "/api/archive/all"))['content'];
    // only published ones can show up on the homepage anyway
    let options = [];
    for (let version of all) {
        if (version.Published != 1) continue;
        let name = version.Version;
        if (version.Meta_Name != null) {
            name += " (" + version.Meta_Name + ")";
        }
        options.push({"name": name, "value": version.ID});
    }

    let version, endDate, description;
    D2._appendChildren(create, () => {
        D2.Div("form", () => {
            D2.Div("input-with-text slide", () => {
                D2.Text("p", "Version");
                version = D2.Dropdown([{"name": "Pick a version", "value": ""}, ...options], "", true);
            });
            D2.Div("input-with-text slide", () => {
                D2.Text("p", "Feature until");
                endDate = D2.Input("", "date");
            });
            // same code field as the version description, so <solution-note> etc work
            description = InputTextarea("Why is this version cool?", "code", "");
            D2._currentParent.appendChild(description.element);
        });
        let button = D2.Text("button", "Create a Feature", "lumen-button");
        button.addEventListener("click", async () => {
            let resp = await DoRequestWithLoader("POST", "/api/archive/admin/featured/create", {
                "version": version.value,
                "end_date": endDate.value,
                "description": description.value(),
            }, "Featuring");
            if (!resp.success) {
                PushToast({theme: "error", content: resp.message});
                return;
            }
            PushToast({theme: "success", content: "Featured!"});
            RenderFeatured(list, resp.content);
        });
    });

    let resp = await DoRequest("GET", "/api/archive/admin/featured");
    if (!resp.success) {
        list.appendChild(D2.Text("p", resp.message, "archive-admin-info"));
        return;
    }
    RenderFeatured(list, resp.content);
}

export default class ArchiveAdmin extends View {
    init() {
        LoadCreate();
        LoadFeatured();
        LoadSubmissions();
    }
}
