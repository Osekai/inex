import { plural, t } from "@lingui/core/macro";
import { D2, DoRequest, View } from "tirian";
import { debounce, getParam, getSections, insertParam, removeParam, removeSection, setSections, UTCify } from "tirian/utils";
import { BadgesGrid, DISPLAY_TYPES } from "../Badges/BadgesGrid.js";
import "../../Css/Views/Badges.css";

const URL_PATTERN = "/badges/{badge}";

const SORT_TYPES = {
    date_achieved: {
        name: () => t`Date Achieved`,
        defaultDir: "desc",
        asc: { icon: "arrow-down-narrow-wide", label: () => t`Oldest first` },
        desc: { icon: "arrow-down-wide-narrow", label: () => t`Newest first` },
    },
    name: {
        name: () => t`Name`,
        defaultDir: "asc",
        asc: { icon: "arrow-down-a-z", label: () => t`A to Z` },
        desc: { icon: "arrow-down-z-a", label: () => t`Z to A` },
    },
    player_count: {
        name: () => t`Player Count`,
        defaultDir: "desc",
        asc: { icon: "arrow-down-0-1", label: () => t`Fewest players first` },
        desc: { icon: "arrow-down-1-0", label: () => t`Most players first` },
    },
};

export default class Badges extends View {
    sidebar = document.getElementById("badge-sidebar");
    ascendButton = document.getElementById("ascend-button");
    searchBar = document.getElementById("badge_search");
    current = null;

    async init() {
        this.grid = new BadgesGrid((badge) => {
            if (badge === this.current) {
                this.Show(null);
                return;
            }
            this.Show(badge);
        }, this.signal);

        this.InitSorting();
        this.InitDisplayTypes();
        const search = this.InitSearch();

        for (const id of ["close-sidebar", "close-sidebar-2"]) {
            document.getElementById(id).addEventListener("click", () => {
                this.Show(null);
            });
        }

        const resp = await DoRequest("POST", "/api/badges/get_all");
        this.grid.SetItems(resp.content);
        this.OpenFromUrl();
        window.addEventListener("popstate", () => {
            this.OpenFromUrl();
        }, { signal: this.signal });

        this.grid.grid.classList.add("loaded");
        document.getElementById("grid-loader").classList.add("loaded");

        // something can be typed already
        search();
    }

    OpenFromUrl() {
        const name = getSections(URL_PATTERN)?.badge ?? "";
        if (name === "") {
            this.Show(null, { history: false });
            return;
        }

        const badge = this.grid.items.find((item) => item.Name === decodeURIComponent(name));
        if (badge !== undefined) {
            this.Show(badge, { history: false });
        }
    }

    // null closes the sidebar, history adds it to the browser's back button
    Show(badge, { history = true } = {}) {
        this.current = badge;
        this.grid.SetActive(badge);

        if (badge === null) {
            this.sidebar.classList.remove("open");
            if (history) {
                removeSection(URL_PATTERN, "badge");
            }
            return;
        }
        if (history) {
            setSections(URL_PATTERN, { badge: badge.Name });
        }

        // the last badge's would stay until the new ones are loaded
        const image = document.getElementById("badge-img");
        image.src = "";
        image.src = badge.Image_URL.replace(".png", "@2x.png");
        document.getElementById("badge-img-1x").src = badge.Image_URL;

        document.getElementById("badge-description").innerText = badge.Description;
        document.getElementById("badge-name-real").innerText = badge.RealName;

        const userCount = badge.Users.length;
        D2.FillTagged(
            document.getElementById("badge-users-text"),
            plural(userCount, { one: "<0>#</0> user", other: "<0>#</0> users" }),
            [document.getElementById("badge-users")]
        );

        const firstAwarded = UTCify(badge.First_Date_Awarded);
        const achieved = document.getElementById("badge-achieved");
        achieved.innerText = D2.TimeRelative(firstAwarded);
        achieved.setAttribute("tooltip", D2.TimeFull(firstAwarded, { time: "seconds" }));

        document.getElementById("badge-users-list").replaceChildren(...badge.Users.map((user) => this.CreateUser(user)));
        this.sidebar.classList.add("open");
    }

    CreateUser(user) {
        return D2.DivLink("/profiles/" + user.User_ID, "badge__user", () => {
            D2.Image("", "https://a.ppy.sh/" + user.User_ID, null, "", true);
            D2.Text("h3", user.Username);

            const awarded = UTCify(user.Date_Awarded);
            D2.Text("p", D2.TimeFull(awarded), "awarded").setAttribute("tooltip", D2.TimeFull(awarded, { time: "seconds" }));
        });
    }

    InitSorting() {
        let sorting = getParam("sort", "date_achieved");
        if (!Object.hasOwn(SORT_TYPES, sorting)) {
            sorting = "date_achieved";
        }
        let dir = getParam("dir", SORT_TYPES[sorting].defaultDir);
        if (dir !== "asc" && dir !== "desc") {
            dir = SORT_TYPES[sorting].defaultDir;
        }

        const update = () => {
            const sortType = SORT_TYPES[sorting];
            if (dir === sortType.defaultDir) {
                removeParam("dir");
            } else {
                insertParam("dir", dir, false);
            }

            this.ascendButton.replaceChildren(D2.LucideIcon(sortType[dir].icon));
            this.ascendButton.setAttribute("tooltip", sortType[dir].label());
            this.grid.SetSorting(sorting, dir);
        };
        update();

        this.ascendButton.addEventListener("click", () => {
            if (dir === "asc") {
                dir = "desc";
            } else {
                dir = "asc";
            }
            update();
        });

        const sortItems = Object.keys(SORT_TYPES).map((key) => ({ Name: SORT_TYPES[key].name(), Key: key }));
        const dropdown = document.getElementById("sort-dropdown");
        dropdown.create(sortItems, "Name", sortItems.findIndex((item) => item.Key === sorting));
        // after create, that runs it for the default too and would reset the dir from the url
        dropdown.callback = (item) => {
            sorting = item.Key;
            dir = SORT_TYPES[sorting].defaultDir;
            if (sorting === "date_achieved") {
                removeParam("sort", false);
            } else {
                insertParam("sort", sorting, false);
            }
            update();
        };
    }

    InitDisplayTypes() {
        const area = document.getElementById("display_toggle");
        let current = getParam("display", "normal");
        if (!Object.hasOwn(DISPLAY_TYPES, current)) {
            current = "normal";
        }
        this.grid.SetDisplayType(current);

        const buttons = {};
        for (const type in DISPLAY_TYPES) {
            buttons[type] = D2.Custom("button", "display-toggle", D2.LucideIcon(DISPLAY_TYPES[type].icon));
            buttons[type].setAttribute("tooltip", DISPLAY_TYPES[type].name());
            buttons[type].classList.toggle("enabled", type === current);
            buttons[type].addEventListener("click", () => {
                for (const other in buttons) {
                    buttons[other].classList.toggle("enabled", other === type);
                }
                if (type !== "normal") {
                    insertParam("display", type);
                } else {
                    removeParam("display");
                }
                this.grid.SetDisplayType(type);
            });
            area.appendChild(buttons[type]);
        }
    }

    InitSearch() {
        const search = debounce(() => {
            this.grid.SetSearch(this.searchBar.value.toLowerCase());
            this.grid.grid.classList.remove("searchbegin");
        }, 100);

        // input, so pasting with the mouse searches too
        this.searchBar.addEventListener("input", () => {
            this.grid.grid.classList.add("searchbegin");
            search();
        });
        return search;
    }
}
