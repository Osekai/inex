import { D2 } from "tirian";
import { GetSetting, OnSetting, SetSetting } from "tirian/utils";
import { GamemodeName } from "../Utils/Gamemode.js";
import { MedalData } from "./MedalData.js";
import { MatchesSearch, ParseSearch } from "./MedalsSearch.js";

// groups that aren't in here go to the end
const GROUPS = [
    "Hush-Hush",
    "Hush-Hush (Expert)",
    "Beatmap Packs",
    "Mod Introduction",
    "Beatmap Spotlights",
    "Beatmap Challenge Packs",
    "Skill & Dedication",
];
const GAMEMODES = ["all", "osu", "taiko", "catch", "mania"];
const COLLAPSED = "medal.medalGroups.collapsedState";

export class MedalsSidebar {
    element = document.getElementById("sidebar");
    input = document.getElementById("medal_search");
    clear = document.getElementById("medal_search_clear");
    noResults = document.getElementById("no-results");
    onSelect = null;
    // each section comes in a bit later than the one before
    delay = 0;

    constructor(onSelect) {
        this.onSelect = onSelect;
    }

    // resolves once every icon is there
    Load() {
        const icons = [];
        const groups = Map.groupBy(MedalData.Medals, (medal) => medal.Grouping);
        const names = [...groups.keys()].sort((a, b) => this.GroupOrder(a) - this.GroupOrder(b));
        this.element.replaceChildren(...names.map((name) => this.CreateGroup(name, groups.get(name), icons)));

        this.input.addEventListener("input", () => {
            this.Search();
        });
        this.clear.addEventListener("click", () => {
            this.input.value = "";
            this.Search();
        });
        OnSetting("medals.obtainedFilter", () => {
            this.Search();
        });
        this.Search();
        return Promise.all(icons);
    }

    GroupOrder(name) {
        const index = GROUPS.indexOf(name);
        if (index === -1) {
            return GROUPS.length;
        }
        return index;
    }

    CreateGroup(name, medals, icons) {
        const gamemodes = Map.groupBy(medals, (medal) => medal.GamemodeKey());
        const header = D2.Text("h1", name);
        const group = D2.Div("medals__medal-section", header);

        this.MakeCollapsible(group, header, name, () => {
            for (const gamemode of GAMEMODES) {
                if (gamemodes.has(gamemode)) {
                    this.CreateGamemode(gamemode, gamemodes.get(gamemode), name, icons);
                }
            }
        });
        return group;
    }

    CreateGamemode(gamemode, medals, group, icons) {
        let header;
        const section = D2.Div("medals__medal-gamemodesection col-reset gamemode-" + gamemode, () => {
            header = D2.Custom("h2", "", () => {
                D2.BaseIcon("osekai-gamemode-" + gamemode);
                D2.Text("span", GamemodeName(gamemode));
            });
        });
        section.style.animationDelay = this.delay + "s";
        this.delay += 0.01;

        // one grid for each Ordering, like on osu!
        const grids = Map.groupBy(medals, (medal) => medal.Ordering);
        const order = [...grids.keys()].sort((a, b) => a - b);
        this.MakeCollapsible(section, header, group + "/" + GamemodeName(gamemode), () => {
            for (const ordering of order) {
                D2.Div("medals__medal-grid", () => {
                    for (const medal of grids.get(ordering)) {
                        this.CreateMedal(medal, icons);
                    }
                });
            }
        });
        return section;
    }

    CreateMedal(medal, icons) {
        medal.Button = D2.Custom("button", "medals__medal-button", () => {
            const icon = D2.CustomPlus("medal-icon", "", { src: medal.Link });
            icons.push(new Promise((resolve) => {
                icon.addEventListener("load", resolve, { once: true });
            }));

            if (medal.Obtained) {
                D2.Div("obtained-badge", () => {
                    D2.LucideIcon("check");
                });
            }
        });
        medal.Button.setAttribute("tooltip", medal.Name);
        medal.Button.setAttribute("test", "medal-" + medal.Medal_ID);
        medal.Button.classList.toggle("obtained", medal.Obtained);
        medal.Button.addEventListener("click", () => {
            this.onSelect(medal);
        });
    }

    MakeCollapsible(parent, header, key, children) {
        const collapsible = D2.Div("medals__collapsible", () => {
            D2.Div("medals__collapsible-inner", children);
        });
        parent.appendChild(collapsible);
        header.appendChild(D2.Custom("button", "medals__collapse-button", D2.LucideIcon("chevron-down")));

        if (GetSetting(COLLAPSED, {})[key] === true) {
            parent.classList.add("collapsed");
        }

        header.addEventListener("click", () => {
            if (this.element.classList.contains("searching")) {
                return;
            }
            parent.classList.add("animating");

            // only open because of a link, so don't touch the setting
            if (parent.classList.contains("temp-expanded")) {
                parent.classList.remove("temp-expanded");
                return;
            }

            parent.classList.toggle("collapsed");
            const state = GetSetting(COLLAPSED, {});
            state[key] = parent.classList.contains("collapsed");
            SetSetting(COLLAPSED, state);
        });
        collapsible.addEventListener("transitionend", (e) => {
            if (e.target === collapsible) {
                parent.classList.remove("animating");
            }
        });
    }

    // null when no medal is open
    SetActive(medal) {
        for (const item of MedalData.Medals) {
            item.Button.classList.toggle("active", item === medal);
        }
        for (const expanded of this.element.querySelectorAll(".temp-expanded")) {
            expanded.classList.remove("temp-expanded");
            expanded.classList.add("animating");
        }
        if (medal === null) {
            return;
        }

        // it can be in a collapsed group
        let collapsed = medal.Button.closest(".collapsed");
        while (collapsed !== null) {
            collapsed.classList.remove("animating");
            collapsed.classList.add("temp-expanded");
            collapsed = collapsed.parentElement.closest(".collapsed");
        }
    }

    ScrollTo(medal) {
        setTimeout(() => {
            if (!medal.Button.classList.contains("hidden")) {
                medal.Button.scrollIntoView({ behavior: "smooth", block: "center" });
            }
        }, 100);
    }

    Search() {
        const text = this.input.value;
        this.clear.classList.toggle("hidden", text === "");
        this.element.classList.toggle("searching", text !== "");

        const search = ParseSearch(text);
        const hideObtained = MedalData.GetObtainedFilter() === "hide";
        let found = 0;
        for (const medal of MedalData.Medals) {
            const show = MatchesSearch(medal, search) && !(medal.Obtained && hideObtained);
            medal.Button.classList.toggle("hidden", !show);
            medal.Button.classList.toggle("visible", show);
            if (show) {
                found++;
            }
        }
        this.noResults.classList.toggle("hidden", found > 0);

        for (const section of this.element.querySelectorAll(".medals__medal-grid, .medals__medal-gamemodesection, .medals__medal-section")) {
            section.classList.toggle("full-hidden", section.querySelector(".visible") === null);
        }
    }
}
