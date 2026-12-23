import { plural, t } from "@lingui/core/macro";
import { D2, DoRequest, HasPermission } from "tirian";
import { Dropdown, Overlay, PushToast } from "tirian/ui";
import { MinutesSeconds, UTCify } from "tirian/utils";
import { DeleteModal } from "../UI/DeleteModal.js";
import { ReportOverlay } from "../UI/ReportOverlay.js";
import { InitVoteButton } from "../UI/VoteButton.js";
import { CurrentUser } from "../Utils/User.js";
import { MedalData } from "./MedalData.js";

// the beatmaps panel of a medal: packs when it has those, or what people submitted
export class MedalBeatmaps {
    grid = document.getElementById("medal_beatmaps");
    panel = document.getElementById("medal_beatmaps_panel");
    addButton = document.getElementById("medal_beatmaps_add");

    constructor() {
        if (CurrentUser() === null) {
            this.addButton.classList.add("disabled");
            return;
        }
        this.addButton.addEventListener("click", () => {
            this.OpenAdd(MedalData.Current);
        });
    }

    async Load(medal) {
        const isPacks = medal.Packs !== null;
        this.addButton.classList.toggle("hidden", isPacks || medal.Is_Restricted == 1);
        this.panel.classList.remove("hidden");
        this.grid.classList.remove("large");
        this.grid.replaceChildren(D2.Loader(false));

        let type = "beatmaps";
        if (isPacks) {
            type = "packs";
        }
        const resp = await DoRequest("GET", `/api/medals/${medal.Medal_ID}/${type}`);
        // another one was opened in the meantime
        if (MedalData.Current !== medal) {
            return;
        }

        const items = resp.content;
        this.panel.classList.toggle("hidden", items.length === 0 && medal.Is_Restricted == 1);
        this.grid.classList.toggle("large", items.length < 3);
        this.grid.replaceChildren(...items.map((item) => {
            if (isPacks) {
                return this.CreatePack(item);
            }
            return this.CreateBeatmap(item, medal);
        }));
    }

    CreatePack(pack) {
        const mapsCount = pack.Maps_Count ?? 0;
        return D2.Div("pack col-reset gamemode-" + pack.Gamemode, () => {
            D2.BaseIcon("osekai-gamemode-" + pack.Gamemode);
            D2.Div("main", () => {
                D2.Div("left", () => {
                    D2.Text("h1", pack.Name);
                    D2.Div("", () => {
                        D2.Text("h3", plural(mapsCount, { one: "# map", other: "# maps" }));
                        D2.Text("p", MinutesSeconds(pack.Maps_Length ?? 0));
                    });
                });
                D2.Div("right", () => {
                    D2.DivLink(pack.Link, "", () => {
                        D2.LucideIcon("download");
                    });
                    D2.DivLink("https://osu.ppy.sh/beatmaps/packs/" + pack.Pack_ID, "", () => {
                        D2.LucideIcon("external-link");
                    }).target = "_blank";
                });
            });
        });
    }

    CreateBeatmap(beatmap, medal) {
        const submitted = UTCify(beatmap.Beatmap_Submitted_Date);
        let vote, extra;

        const outer = D2.Div("beatmap", () => {
            // restricted ones only work on specific beatmaps, no matter how old the submission is
            if (medal.Is_Restricted == 0 && this.IsOutdated(submitted)) {
                const submittedAgo = D2.TimeRelative(submitted);
                D2.Div("outdated", () => {
                    D2.LucideIcon("triangle-alert");
                    D2.Text("p", t`This beatmap was submitted ${submittedAgo}. It may not work anymore!`);
                });
            }

            D2.DivLink("https://osu.ppy.sh/b/" + beatmap.Beatmap_ID, "top", () => {
                const mapperName = beatmap.Mapper_Name;
                D2.Div("top-top", () => {
                    D2.Text("h3", beatmap.Song_Artist);
                    D2.Text("h1", beatmap.Difficulty_Name);
                });
                D2.Div("top-bottom", () => {
                    D2.Text("h1", beatmap.Song_Title);
                    D2.Text("h3", t`mapped by ${mapperName}`);
                });
            }).target = "_blank";

            D2.Div("bottom", () => {
                const note = D2.LinkedText("h4", beatmap.Note ?? "");
                note.addEventListener("click", (e) => {
                    if (e.target.closest("a") === null) {
                        note.classList.toggle("expanded");
                    }
                });

                vote = D2.Div("pill-button vote-button", String(beatmap.VoteCount));
                D2.DivLink("osu://b/" + beatmap.Beatmap_ID, "pill-button square dark", () => {
                    D2.LucideIcon("download");
                });
                extra = D2.Div("pill-button dark square", () => {
                    D2.LucideIcon("ellipsis");
                });
            });
        });
        outer.style.setProperty("--bg", `url("https://assets.ppy.sh/beatmaps/${beatmap.Beatmapset_ID}/covers/cover.jpg")`);

        if (CurrentUser() === null) {
            vote.classList.add("disabled");
        } else {
            InitVoteButton(vote, vote, "Medals_Beatmaps", beatmap);
        }

        const menu = this.CreateMenu(beatmap, submitted, outer);
        if (menu.childElementCount === 0) {
            extra.remove();
        } else {
            outer.appendChild(menu);
            new Dropdown(menu, extra);
        }
        return outer;
    }

    // over 3 years
    IsOutdated(submitted) {
        if (submitted === null) {
            return false;
        }
        const today = new Date();
        const months = (today.getFullYear() - submitted.getFullYear()) * 12 + today.getMonth() - submitted.getMonth();
        return months > 36;
    }

    CreateMenu(beatmap, submitted, outer) {
        const user = CurrentUser();
        const url = "/api/medals/beatmaps/" + beatmap.ID;
        const remove = () => {
            outer.remove();
        };

        const menu = D2.Div("dropdown-content beatmap-dropdown", () => {
            if (beatmap.User !== null && beatmap.User.Username) {
                D2.DivLink("/profiles/" + beatmap.User.User_ID, "uploader", () => {
                    D2.Image("", "https://a.ppy.sh/" + beatmap.User.User_ID, null, "", true);
                    D2.Div("", () => {
                        const username = D2.Text("strong", beatmap.User.Username);
                        D2.TaggedText("h3", t`Submitted by <0/>`, [username]);
                        D2.TimeText("p", submitted);
                    });
                });
            }
            if (user !== null) {
                const songTitle = beatmap.Song_Title;
                D2.IconButton("triangle-alert", t`Report`).addEventListener("click", () => {
                    ReportOverlay(t`Report ${songTitle}`, (reason) => DoRequest("POST", url + "/report", { reason }));
                });
            }
            if (user !== null && beatmap.Beatmap_Submitted_User_ID === user.id) {
                D2.IconButton("trash", t`Delete`).addEventListener("click", () => {
                    DeleteModal(url + "/delete", remove);
                });
            }
            if (HasPermission("medals.beatmaps.delete.any")) {
                D2.IconButton("zap", "AdminDelete").addEventListener("click", () => {
                    DeleteModal(url + "/admindelete", remove);
                });
            }
        });
        menu.setAttribute("dropdown-pos", "bottom-end");
        for (const button of menu.querySelectorAll("button")) {
            button.setAttribute("dropdown-close", "");
        }
        return menu;
    }

    OpenAdd(medal) {
        let url, note, add, cancel;
        const panel = D2.Div("basic-modal basic-modal-input", () => {
            D2.LucideIcon("package-plus");
            D2.Text("h1", t`Add beatmap`);
            url = D2.Input(t`Beatmap URL`);
            note = D2.Input(t`Note (optional)`);
            D2.Div("button-row", () => {
                add = D2.Button(t`Add`, "cta");
                cancel = D2.Button(t`Nevermind`);
            });
        });
        const overlay = new Overlay(panel);
        overlay.allowclickoff = false;

        cancel.addEventListener("click", () => {
            overlay.remove();
        });
        add.addEventListener("click", async () => {
            panel.classList.add("loading");
            try {
                const resp = await DoRequest("POST", `/api/medals/${medal.Medal_ID}/beatmap/add`, { url: url.value, note: note.value });
                if (!resp.success) {
                    return;
                }
                overlay.remove();
                PushToast({ theme: "success", content: t`Added beatmap!` });
                if (MedalData.Current === medal) {
                    this.grid.prepend(this.CreateBeatmap(resp.content, medal));
                    this.grid.classList.toggle("large", this.grid.childElementCount < 3);
                }
            } finally {
                panel.classList.remove("loading");
            }
        });
    }
}
