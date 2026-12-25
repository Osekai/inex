import { plural, t } from "@lingui/core/macro";
import { D2, DoRequest } from "tirian";
import { GetSetting, SetSetting, Timings, UTCify } from "tirian/utils";
import { Graph } from "../UI/Graph.js";
import { MedalData } from "./MedalData.js";

const COLLAPSED = "medals-extra-state";
// same as OWNERS_PER_PAGE in Site\DataControllers\Medals
const PAGE_SIZE = 100;

// adoption and owners, plus the panels around them
export class MedalExtra {
    loader = document.getElementById("extra-loader");
    graphContainer = document.getElementById("medal_adoption_graph");
    list = document.getElementById("medal_users_list");
    adoptionText = document.getElementById("medal_adoption_text");
    adoptionUsers = document.getElementById("medal_adoption_users");
    usersText = document.getElementById("medal_users_text");
    realTotal = document.getElementById("medal_users_real_total");
    osuTotal = document.getElementById("medal_users_osu_total");
    graph = null;

    constructor() {
        const state = GetSetting(COLLAPSED, {});
        for (const panel of document.querySelectorAll("[extra-info-panel]")) {
            const key = panel.getAttribute("extra-info-panel");
            if (state[key] !== undefined) {
                panel.classList.toggle("collapsed", state[key]);
            }
            panel.querySelector("[selector='collapse']").addEventListener("click", () => {
                panel.classList.toggle("collapsed");
                state[key] = panel.classList.contains("collapsed");
                SetSetting(COLLAPSED, state);
            });
        }
    }

    async Load(medal) {
        this.loader.classList.remove("hidden");
        const resp = await DoRequest("GET", `/api/medals/${medal.Medal_ID}/extra`);
        // another one was opened in the meantime
        if (MedalData.Current !== medal) {
            return;
        }

        const timing = new Timings("ShowMedalExtra");
        const adoption = resp.content.Graphs.Adoption;
        let tracked = 0;
        if (adoption.length > 0) {
            tracked = adoption[adoption.length - 1].Total;
        }
        this.ShowGraph(medal, adoption, tracked);
        this.ShowTotals(medal, tracked);
        this.ShowOwners(medal, resp.content.Owners);
        timing.End();
        this.loader.classList.add("hidden");
    }

    ShowGraph(medal, adoption, tracked) {
        if (this.graph !== null) {
            this.graph.remove();
            this.graph = null;
        }
        this.graphContainer.replaceChildren();

        if (adoption.length === 0) {
            this.graphContainer.appendChild(D2.Text("p", t`We don't know anyone who's achieved this medal yet, check back later!`, "extrainfo-empty"));
            return;
        }

        // only some people are tracked, so it's scaled up to everyone who has it
        const scale = medal.Count_Achieved_By / tracked;
        this.graph = new Graph(this.graphContainer);
        this.graph.H = 150;
        this.graph.renderTooltip = (day) => {
            const userCount = day.value;
            const earnedCount = day.earned;
            const tooltip = document.createDocumentFragment();
            tooltip.append(
                D2.Text("small", day.date),
                D2.Text("h1", plural(userCount, { one: `# user (+${earnedCount})`, other: `# users (+${earnedCount})` }))
            );
            return tooltip;
        };
        this.graph.load(adoption.map((day) => ({
            date: day.Date,
            value: Math.round(day.Total * scale),
            earned: Math.round(day.Users_Earned * scale),
        })));
    }

    ShowTotals(medal, tracked) {
        const userCount = Number(medal.Count_Achieved_By);
        const maxAdoption = tracked;
        D2.FillTagged(this.adoptionText, plural(userCount, { one: "<0>#</0> user", other: "<0>#</0> users" }), [this.adoptionUsers]);
        D2.FillTagged(this.usersText, plural(userCount, {
            one: `This list contains <0>${maxAdoption}</0> out of <1>#</1> user who has this medal.`,
            other: `This list contains <0>${maxAdoption}</0> out of <1>#</1> users who have this medal.`,
        }), [this.realTotal, this.osuTotal]);
    }

    ShowOwners(medal, owners) {
        this.list.replaceChildren();
        if (owners.length === 0) {
            this.list.appendChild(D2.Text("p", t`Nobody on Osekai has this medal yet, check back later!`, "extrainfo-empty"));
            return;
        }

        let page = 1;
        const more = D2.Button(t`Load More`, "cta");
        const add = (items) => {
            more.remove();
            this.list.append(...items.map((owner) => this.CreateOwner(owner)));
            // a full page means there can be another one
            if (items.length === PAGE_SIZE) {
                this.list.appendChild(more);
            }
        };
        more.addEventListener("click", async () => {
            more.classList.add("loading");
            try {
                const resp = await DoRequest("POST", `/api/medals/${medal.Medal_ID}/extra/owners`, { page });
                if (MedalData.Current === medal) {
                    page++;
                    add(resp.content);
                }
            } finally {
                more.classList.remove("loading");
            }
        });
        add(owners);
    }

    CreateOwner(owner) {
        const achieved = UTCify(owner.Achieved_At);
        return D2.DivLink("/profiles/" + owner.User_ID, "medal-owner", () => {
            D2.Image("", "https://a.ppy.sh/" + owner.User_ID, null, "", true);
            D2.Div("info", () => {
                D2.Text("h3", owner.Name);
                if (achieved !== null) {
                    const achievedAt = D2.TimeFull(achieved, { time: "seconds" });
                    D2.Text("p", D2.TimeFull(achieved)).setAttribute("tooltip", t`Achieved at ${achievedAt}`);
                }
            });
        });
    }
}
