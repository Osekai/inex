import { t } from "@lingui/core/macro";
import { D2, HasPermission, View } from "tirian";
import { getSections, OnSetting, removeSection, setSections, Timings, UTCify } from "tirian/utils";
import { MedalBeatmaps } from "../Medals/MedalBeatmaps.js";
import { MedalData } from "../Medals/MedalData.js";
import { MedalExtra } from "../Medals/MedalExtra.js";
import { MedalsSidebar } from "../Medals/MedalsSidebar.js";
import { MedalsSuggestions } from "../Medals/MedalsSuggestions.js";
import { CurrentUser } from "../Utils/User.js";
import "../Elements/CommentsSection.js";
import "../Elements/MedalIcon.js";
import "../Medals/SolutionElements.js";
import "../../Css/Views/Medals.css";

const URL_PATTERN = "/medals/{medal}";

export default class Medals extends View {
    page = document.getElementById("medal-page");
    main = document.getElementById("main-col");
    home = document.getElementById("medal-home");
    info = document.getElementById("medal-info");
    comments = document.getElementById("comments");

    async init() {
        const dataTiming = new Timings("MedalData");
        MedalData.Load();
        dataTiming.End();

        const open = (medal) => {
            this.Open(medal, { scroll: true });
        };

        this.sidebar = new MedalsSidebar((medal) => {
            this.Open(medal);
        });
        const sidebarTiming = new Timings("MedalsSidebar");
        const icons = this.sidebar.Load();
        sidebarTiming.End();
        const iconsTiming = new Timings("WaitingForMedalIcons");

        this.beatmaps = new MedalBeatmaps();
        this.extra = new MedalExtra();
        this.InitFilter();
        this.InitColours();
        new MedalsSuggestions(open).Load();

        for (const button of document.querySelectorAll("[medal-button]")) {
            button.addEventListener("click", () => {
                open(MedalData.FromID(Number(button.getAttribute("medal-button"))));
            });
        }
        document.getElementById("back").addEventListener("click", () => {
            this.OpenHome();
        });
        window.addEventListener("popstate", () => {
            this.OpenFromUrl();
        }, { signal: this.signal });

        // most people never need it, and the code editor is big
        if (HasPermission("medal.edit")) {
            import("../Medals/MedalEditor.js").then(({ MedalEditor }) => {
                new MedalEditor((medal) => {
                    if (MedalData.Current === medal) {
                        this.Show(medal);
                    }
                });
            });
        }

        this.OpenFromUrl();
        await icons;
        iconsTiming.End();
        document.body.classList.add("medals-loaded");
    }

    OpenFromUrl() {
        const name = getSections(URL_PATTERN)?.medal ?? "";
        let medal = null;
        if (name !== "") {
            medal = MedalData.FromUrl(decodeURIComponent(name));
        }
        if (medal === null) {
            this.OpenHome({ history: false });
            return;
        }
        this.Open(medal, { scroll: true, history: false });
        // ids turn into the name
        setSections(URL_PATTERN, { medal: medal.Name }, false);
    }

    OpenHome({ history = true } = {}) {
        MedalData.Current = null;
        this.sidebar.SetActive(null);
        this.page.classList.add("home");
        this.home.classList.remove("_hidden");
        this.info.classList.add("_hidden");
        if (history) {
            removeSection(URL_PATTERN, "medal");
        }
    }

    // scroll moves the sidebar to it, history adds it to the browser's back button
    Open(medal, { scroll = false, history = true } = {}) {
        if (history && MedalData.Current !== medal) {
            setSections(URL_PATTERN, { medal: medal.Name });
        }
        MedalData.Current = medal;
        this.sidebar.SetActive(medal);
        if (scroll) {
            this.sidebar.ScrollTo(medal);
        }

        this.page.classList.remove("home");
        this.home.classList.add("_hidden");
        this.info.classList.remove("_hidden");
        this.main.scrollTop = 0;

        const timing = new Timings("ShowMedal " + medal.Name);
        this.Show(medal);
        timing.End();
        this.extra.Load(medal);
        this.comments.LoadComments(medal.Medal_ID);
    }

    // what the editor can change
    Show(medal) {
        document.getElementById("medal_image").setAttribute("src", medal.Link);
        document.getElementById("medal_name").innerText = medal.Name;
        document.getElementById("medal_description").innerText = medal.Description;
        document.getElementById("medal_instructions").innerHTML = medal.InstructionsHtml();
        document.getElementById("medal_obtained").classList.toggle("hidden", !medal.Obtained);

        this.ShowSolution(medal);
        this.ShowDates(medal);
        this.ShowVideo(medal);
        this.ShowMods(medal);
        this.ShowSupport("stable", medal.Supports_Stable);
        this.ShowSupport("lazer", medal.Supports_Lazer);
        this.beatmaps.Load(medal);
    }

    ShowSolution(medal) {
        const solution = document.getElementById("medal_solution");
        // empty ones stay empty, packs don't need one
        if (medal.Solution === null) {
            solution.innerText = t`Unknown`;
            return;
        }
        solution.innerHTML = medal.SolutionHtml();
        for (const comments of solution.querySelectorAll("comments-section")) {
            comments.LoadComments(comments.getAttribute("ref"));
        }
    }

    ShowDates(medal) {
        const released = document.getElementById("medal_release_date");
        const releasedAgo = document.getElementById("medal_release_date_ago");
        released.innerText = t`Unknown`;
        releasedAgo.innerText = "";
        if (medal.Date_Released !== null) {
            // local on purpose, utc would show the day before for anyone west of the uk
            const date = new Date(medal.Date_Released.replace(" ", "T"));
            released.innerText = D2.TimeFull(date);
            releasedAgo.innerText = D2.TimeRelative(date);
        }

        const achieved = UTCify(medal.First_Achieved_Date);
        const achievedDate = document.getElementById("medal_first_achieved_date");
        achievedDate.innerText = "";
        if (achieved !== null) {
            achievedDate.innerText = D2.TimeFull(achieved, { time: "seconds" });
        }

        const userId = medal.First_Achieved_User_ID;
        document.querySelector("[extra-info-panel='first']").classList.toggle("full-hidden", userId === null);
        if (userId !== null) {
            document.getElementById("medal_first_achieved_by").innerText = medal.First_Achieved_Username ?? "";
            document.getElementById("medal_first_achieved_by_pfp").src = "https://a.ppy.sh/" + userId;
            document.getElementById("medal_first_achieved_by_link").href = "/profiles/" + userId;
        }
    }

    ShowVideo(medal) {
        const isVideo = /^[\w-]{11}$/.test(medal.Video_URL ?? "");
        document.getElementById("medal_video_panel").classList.toggle("hidden", !isVideo);

        const video = document.getElementById("medal_video");
        video.replaceChildren();
        if (isVideo) {
            const medalName = medal.Name;
            video.appendChild(D2.CustomPlus("iframe", "", {
                src: "https://www.youtube-nocookie.com/embed/" + medal.Video_URL,
                title: t`${medalName} video`,
                loading: "lazy",
                allowfullscreen: "",
            }));
        }
    }

    ShowMods(medal) {
        const mods = document.getElementById("mods");
        mods.classList.toggle("hidden", medal.Mods === null);
        mods.replaceChildren();
        if (medal.Mods === null) {
            return;
        }
        for (const id of medal.Mods.split(",")) {
            const mod = MedalData.GetMod(id);
            const pill = D2.Div("mod-pill", D2.Text("p", id));
            if (mod !== null) {
                pill.classList.add(mod.Type);
                pill.setAttribute("tooltip", mod.Name);
            }
            mods.appendChild(pill);
        }
    }

    ShowSupport(type, supported) {
        const element = document.getElementById("support-" + type);
        element.classList.toggle("unsupported", supported != 1);
        let icon = "x";
        if (supported == 1) {
            icon = "check";
        }
        element.querySelector("[icon]").replaceChildren(D2.LucideIcon(icon));
    }

    // the whole page takes the medal's colour
    InitColours() {
        const image = document.getElementById("medal_image");
        image.addEventListener("load", () => {
            // there's a placeholder in it until a medal is opened, home stays pink
            const colour = image.GetColour();
            if (MedalData.Current !== null && colour !== null) {
                this.main.style.setProperty("--hue", colour[0] * 360);
                this.main.style.setProperty("--sat", colour[1]);
            }
        });
    }

    InitFilter() {
        if (CurrentUser() === null) {
            return;
        }
        const toolbar = document.querySelector(".sidebar-md-toolbar");
        const button = document.getElementById("filter-button");
        const filters = {
            all: { icon: "eye", title: t`Show All` },
            mark: { icon: "filter", title: t`Mark Achieved` },
            hide: { icon: "filter-x", title: t`Hide Achieved` },
        };

        const options = {};
        button.after(D2.Div("medals__filter-options", () => {
            for (const filter in filters) {
                options[filter] = D2.Custom("button", "button", () => {
                    D2.LucideIcon(filters[filter].icon);
                    D2.Text("span", filters[filter].title);
                });
                options[filter].addEventListener("click", () => {
                    MedalData.SetObtainedFilter(filter);
                    toolbar.classList.remove("filter-open");
                });
            }
        }));
        button.addEventListener("click", () => {
            toolbar.classList.toggle("filter-open");
        });

        const show = () => {
            const current = MedalData.GetObtainedFilter();
            for (const filter in options) {
                options[filter].classList.toggle("active", filter === current);
            }
            let icon = "filter";
            if (current === "hide") {
                icon = "filter-x";
            }
            button.replaceChildren(D2.LucideIcon(icon));
            button.classList.toggle("active", current !== "all");
            this.page.classList.toggle("filter-obtained", current !== "all");
        };
        show();
        OnSetting("medals.obtainedFilter", show);
    }
}
