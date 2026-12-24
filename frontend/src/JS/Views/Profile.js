import "../../Css/Views/Profile.css";
import "../../Css/Views/Profile/Goals.css";
import "../../Css/Views/Profile/Timeline.css";
import "../../Css/Views/Profile/Medals.css";
import "../../Css/Views/Profile/History.css";
import "../../Css/Views/Profile/Unachieved.css";
import "../../Css/Views/Profile/Info.css";
import "../../Css/Views/Profile/Banners.css";
import {Graph} from "../UI/Graph.js";
import {GetClub} from "../Utils/Clubs.js";
import MedalBatchData from "../Data/MedalBatchData.js";
import {D2, DoRequest, PageData, View} from "tirian";
import {Overlay, PushToast} from "tirian/ui";
import EmblaCarousel from "embla-carousel";
import {setSections, UTCify} from "tirian/utils";
import Banners from "../Profiles/Banners.js";
import Goals from "../Profiles/Goals.js";
import Timeline from "../Profiles/Timeline.js";
import MedalHistory from "../Profiles/MedalHistory.js";
import MedalsUnachieved from "../Profiles/MedalsUnachieved.js";
import {OpenFavouriteMedalPicker} from "../Profiles/FavouriteMedalPicker.js";
import Bio from "../Profiles/Bio.js";
import "../../Css/Views/Profile/Bio.css";
import {formatNumber} from "../Utils/Numbers.js";
import {Misc} from "../Utils/Misc.js";
import {RoleBadge} from "../UI/RoleBadge.js";
import {CurrentUser} from "../Utils/User.js";
import "../Elements/CommentsSection.js";
import "../Elements/MedalIcon.js";
import "../Elements/GamemodeSelector.js";
import {plural, t} from "@lingui/core/macro";


export default class Profiles extends View {

    // we only track ~80k users, so ranks past this get inaccurate
    static RANK_CUTOFF = 10000;

    profile = null;
    gamemode = null;
    constructor() {
        super();
        // holds the parsed api response once Load() succeeds
        this.profile = null;
    }

    init() {
        return this.Load();
    }

    Am_User() {
        if (CurrentUser() === null) return false;
        return CurrentUser().id == this.profile.User.id;
    }

    static RankIsAccurate(rank) {
        if (rank == null) return false;
        return rank <= Profiles.RANK_CUTOFF;
    }

    // shows the rank, or a dash if the global rank isn't trustworthy
    static BlankRank(globalRank, rank) {
        if (!Profiles.RankIsAccurate(globalRank) || rank == null) return "–";
        return formatNumber(rank);
    }

    // why a rank isn't shown, or null if it's fine
    static RankUnconfirmedReason(profile, globalRank) {
        if (!profile.InRankingState) return t`We're still grabbing this player's data from osu!, check back in a few minutes`;
        if (globalRank == null) return t`This player isn't ranked here`;
        if (!Profiles.RankIsAccurate(globalRank)) {
            let rankCutoff = formatNumber(Profiles.RANK_CUTOFF);
            return t`We only track around 80k players, so ranks past #${rankCutoff} aren't accurate`;
        }
        return null;
    }

    // grays out and explains a rank we can't stand behind
    static MarkRank(el, profile, globalRank) {
        let reason = Profiles.RankUnconfirmedReason(profile, globalRank);
        if (reason == null) return;
        el.classList.add("rank-unconfirmed");
        el.setAttribute("tooltip", reason);
    }

    static BlankValue(value, decimals = 0) {
        if (value == null) return "–";
        return formatNumber(value, decimals);
    }

    static El(sel, cb) {
        for (let el of document.querySelectorAll(sel)) {
            cb(el);
        }
    }

    async Load() {
        let gamemode = PageData("gamemode");
        let currentGamemode = gamemode;
        let response = PageData("profileResponse");
        if (response == null || response.success == false || typeof (response.content) == "undefined") {
            // php already answers with the 404 page for these
            console.error(response.message);
            return;
        }
        if(currentGamemode == "") {
            currentGamemode = response.content.User.playmode;
        }
        //renderDebugTimings(response.timings);
        this.profile = response.content;
        document.getElementById("json-test").innerHTML = JSON.stringify(this.profile.Statistics, null, 2);

        // update url to match gamemode
        if(gamemode == "")
        setSections("/profiles/{profile}/{gamemode}", {
            "profile": PageData("profileID"),
            "gamemode": currentGamemode
        }, false)

        this.gamemode = currentGamemode;

        this.Render_RankingWarning();
        this.Render_Header();
        this.Render_PanelAllMode();
        this.Render_PanelMedals();
        this.Tab_Medals();
        this.Render_MedalGraph();

        document.getElementById("comments").LoadComments(this.profile.User.id);

        this.banners = new Banners(this);
        this.bio = new Bio(this);
        this.goals = new Goals(this);
        this.timeline = new Timeline(this);
        this.medalHistory = new MedalHistory(this);
        this.medalsUnachieved = new MedalsUnachieved(this);

        // counts towards most viewed, the backend skips your own profile and quick refreshes
        if (CurrentUser() !== null && !this.Am_User()) {
            DoRequest("POST", "/api/profiles/visits/" + this.profile.User.id + "/record", null, { toast: false });
        }

        document.getElementById("profiles-loader").classList.add("hidden");
        document.getElementById("profile-outer").classList.remove("hidden");
    }

    // not in Rankings_Users yet, only worth telling the person it belongs to
    Render_RankingWarning() {
        Profiles.El("[pr-el=ranking-warning]", (el) => {
            if (!this.profile.InRankingState && this.Am_User()) {
                el.classList.remove("hidden");
            } else {
                el.classList.add("hidden");
            }
        });
    }

    Render_Header() {
        let profile = this.profile;

        document.getElementById("profiles-header-img").appendChild(D2.Image("", profile.User.cover_url))
        document.getElementById("profiles-header-img").appendChild(D2.Image("blurred", profile.User.cover_url))
        
        Profiles.El("[pr-el=pfp]", (el) => {
            el.src = profile.User.avatar_url;
        })
        // the profile is fetched per mode, so switching just opens the other url
        Profiles.El("[pr-el=gamemode-selector]", (el) => {
            el.value = this.gamemode;
            el.addEventListener("change", (e) => {
                let current = this.gamemode;
                if (current == "fruits") current = "catch";
                if (e.detail == current) return;

                window.location.href = "/profiles/" + PageData("profileID") + "/" + e.detail + window.location.search + window.location.hash;
            });
        });
        Profiles.El("[pr-el=link-osu]", (el) => {
            // osu web calls catch fruits
            let osuMode = this.gamemode;
            if (osuMode == "catch") osuMode = "fruits";
            el.href = "https://osu.ppy.sh/users/" + profile.User.id + "/" + osuMode;
        });
        Profiles.El("[pr-el=username]", (el) => {
            el.innerText = profile.User.username;
        });
        Profiles.El("[pr-el=roles]", (el) => {
            if (!profile.Osekai || profile.Osekai.Roles == null) {
                el.classList.add("hidden");
                return;
            }
            var groups = PageData("profileRoles");
            for (var group of groups) {
                el.append(RoleBadge(group));
            }
        });
        Profiles.El("[pr-el=flag]", (el) => {
            if (!profile.User.country) {
                el.classList.add("hidden");
                return;
            }
            el.src = "/assets/flags/4x3/" + profile.User.country.code.toLowerCase() + ".svg";
        });
        Profiles.El("[pr-el=country]", (el) => {
            if (!profile.User.country) {
                el.innerText = t`Unknown country`;
                return;
            }
            el.innerText = profile.User.country.name;
        });
        Profiles.El("[pr-el=gamemode-icon]", (el) => {
            // the icon font calls fruits catch
            let iconMode = this.gamemode;
            if (iconMode == "fruits") iconMode = "catch";
            el.className = "osekai-gamemode-" + iconMode;
        });
        Profiles.El("[pr-el=gamemode-rank]", (el) => {
            if (!profile.User.statistics || !profile.User.statistics.global_rank) {
                el.innerText = t`Unranked`;
                return;
            }
            el.innerText = formatNumber(profile.User.statistics.global_rank);
        });

        Profiles.El("[pr-el=osekai-statistics-global-comments]", (el) => {
            el.innerText = formatNumber(profile.Osekai?.Statistics?.Global?.Comments ?? 0);
        })
        Profiles.El("[pr-el=osekai-statistics-medals-beatmaps]", (el) => {
            el.innerText = formatNumber(profile.Osekai?.Statistics?.Medals?.Beatmaps ?? 0);
        })
        Profiles.El("[pr-el=osekai-statistics-medals-votes]", (el) => {
            el.innerText = formatNumber(profile.Osekai?.Statistics?.Medals?.Votes ?? 0);
        })
        Profiles.El("[pr-el=osekai-statistics-joined-osu]", (el) => {
            if (!profile.User.join_date) {
                el.innerText = t`Unknown`;
                return;
            }
            el.innerText = D2.TimeRelative(UTCify(profile.User.join_date));
        })
        Profiles.El("[pr-el=osekai-statistics-joined-osekai]", (el) => {
            if (!profile.Osekai || !profile.Osekai.Joined) {
                el.innerText = t`Not an Osekai member`;
                return;
            }
            el.innerText = D2.TimeRelative(UTCify(profile.Osekai.Joined));
        })
    }

    Render_PanelAllMode() {
        let profile = this.profile;

        Profiles.El("[pr-el=panel-allmode]", (el) => {
            let outer = D2.Div("panel-stats panel-allmode-outer", () => {
                D2.Div("toolbar-area", () => {
                    D2.Text("p", "All-Mode");
                    D2.Div("", () => {
                        D2.CustomPlus("button", "", {"otab-button": "stdev"}, "Stdev")
                        D2.CustomPlus("button", "", {"otab-button": "total"}, t`Total`)
                    })
                })
                let stats = profile.Statistics.AllMode;
                D2.Div("cunt", () => {
                    D2.CustomPlus("div", "mainarea", {"otab-name": "stdev"}, () => {
                        let stdevGlobal = Profiles.BlankRank(stats.Stdev.Global, stats.Stdev.Global);
                        let stdevCountry = Profiles.BlankRank(stats.Stdev.Global, stats.Stdev.Country);
                        let global = D2.TaggedText("h1", t`<0>#${stdevGlobal}</0> Global`, ["strong"]);
                        let country = D2.TaggedText("h3", t`<0>#${stdevCountry}</0> Country`, ["strong"]);
                        Profiles.MarkRank(global, profile, stats.Stdev.Global);
                        Profiles.MarkRank(country, profile, stats.Stdev.Global);
                        country.prepend(D2.Image("flag", "/assets/flags/4x3/" + profile.User.country.code.toLowerCase() + ".svg"))
                        D2.Div("footerarea", () => {
                            D2.StyledText("p", `<strong>${Profiles.BlankValue(stats.Stdev.PP)}</strong>spp`);
                            let accuracy = Profiles.BlankValue(stats.Stdev.Accuracy);
                            D2.TaggedText("p", `<0>${accuracy}%</0> acc`, ["strong"]);
                        })
                    })
                    D2.CustomPlus("div", "mainarea", {"otab-name": "total"}, () => {
                        let totalGlobal = Profiles.BlankRank(stats.Total.Global, stats.Total.Global);
                        let totalCountry = Profiles.BlankRank(stats.Total.Global, stats.Total.Country);
                        let global = D2.TaggedText("h1", t`<0>#${totalGlobal}</0> Global`, ["strong"]);
                        let country = D2.TaggedText("h3", t`<0>#${totalCountry}</0> Country`, ["strong"]);
                        Profiles.MarkRank(global, profile, stats.Total.Global);
                        Profiles.MarkRank(country, profile, stats.Total.Global);
                        country.prepend(D2.Image("flag", "/assets/flags/4x3/" + profile.User.country.code.toLowerCase() + ".svg"))
                        D2.Div("footerarea", () => {
                            D2.StyledText("p", `<strong>${Profiles.BlankValue(stats.Total.PP, 2)}</strong>pp`);
                            let accuracy = Profiles.BlankValue(stats.Total.Accuracy, 2);
                            D2.TaggedText("p", `<0>${accuracy}%</0> acc`, ["strong"]);
                        })
                    })
                })
            });
            el.innerHTML = "";
            el.appendChild(outer);

            outer.setAttribute("otab-container", "allmode-switcher")
            outer.setAttribute("otab-default", "stdev")
            outer.setAttribute("otab-no-history", "lol")
        });
    }

    // shared between Render_PanelMedals and Tab_Medals, so it lives on the class
    MedalProgressBar() {
        let profile = this.profile;
        let el = D2.Div("club-progress-bar", () => {
            let progress = profile.Statistics.Medals.TotalAchieved / profile.Statistics.Medals.TotalReleased;
            D2.CustomPlus("div", "progress-bar-inner", {"style": `width: ${progress * 100}%`}, () => {
            })
        })
        el.classList.add(profile.Statistics.Medals.Quick["Club"].className);
        return el;
    }

    Render_PanelMedals() {
        let profile = this.profile;

        /// === medals ===
        profile.Statistics.Medals.Quick = {
            "Percentage": Math.round(profile.User.user_achievements.length / profile.Medals.length * 10000) / 100,
        }
        profile.Statistics.Medals.Quick["Club"] = GetClub(profile.Statistics.Medals.Quick["Percentage"]); // done out of scope so we can reference the percentage

        Profiles.El("[pr-el=panel-medals]", (el) => {
            let stats = profile.Statistics.Medals;
            let outer = D2.Div("panel-stats panel-medals-outer " + stats.Quick.Club.className, () => {
                D2.Image("rank-image", "/img/clubs/" + stats.Quick.Club.rank + ".png", "medal")
                D2.Text("p", t`Medals`);
                D2.StyledText("h1", `<strong>${stats.Quick.Club.name}</strong>`);
                if (profile.InRankingState && Profiles.RankIsAccurate(stats.Ranks.Global)) {
                    let globalRank = formatNumber(stats.Ranks.Global);
                    let countryRank = formatNumber(stats.Ranks.Country);
                    D2.TaggedText("h2", t`<0>#${globalRank}</0> Global`, ["strong"]);
                    D2.TaggedText("h3", t`<0>#${countryRank}</0> Country`, ["strong"]);
                }
                D2.Div("footerarea", () => {
                    let percentage = stats.Quick.Percentage;
                    let medalCount = stats.TotalAchieved;
                    D2.TaggedText("p", plural(medalCount, {one: `<0># medal</0> (${percentage}%)`, other: `<0># medals</0> (${percentage}%)`}), ["strong"]);
                    // TODO: progress bar
                    let currentMedals = profile.User.user_achievements.length;
                    let nextClub = stats.Quick.Club.Next();
                    if (nextClub !== null) {
                        let medalsToGo = nextClub.GetCount(stats.TotalReleased) - stats.TotalAchieved;
                        let clubRank = nextClub.rank;
                        let badge = D2.Image("rank-image-small", `/img/clubs/${nextClub.rank}.png`);
                        let medalsToGoText = formatNumber(medalsToGo);
                        let vx = D2.TaggedText("p", t`${medalsToGoText} until <0/>`, [badge], "next-medals");
                        vx.setAttribute("tooltip", plural(medalsToGo, {one: `# medal to go until you get to ${clubRank}% club!`, other: `# medals to go until you get to ${clubRank}% club!`}));
                    } else {
                        let vx = D2.Text("p", t`At the top.`);
                    }
                })

                this.MedalProgressBar()
            });
            el.innerHTML = "";
            el.appendChild(outer);
        });
    }

    Tab_Medals() {
        let profile = this.profile;
        let stats = profile.Statistics.Medals;

   
        Profiles.El("[pr-el=medals-club-badge]", (el) => {
            el.src = `/img/clubs/${stats.Quick.Club.rank}.png`;
        })

        Profiles.El("[pr-el=medals-club-class]", (el) => {
            el.classList.add(stats.Quick.Club.className);
        })
 
        Profiles.El("[pr-el=medals-club-name]", (el) => {
            el.innerText = stats.Quick.Club.name;
        })

        Profiles.El("[pr-el=medals-club-next-badge]", (el) => {
            let nextClub = stats.Quick.Club.Next();
            if (nextClub !== null) {
                el.src = `/img/clubs/${nextClub.rank}.png`;
            } else {
                el.src = "/img/clubs/0.png";
            }
        })

        Profiles.El("[pr-el=medals-club-next-class]", (el) => {
            let nextClub = stats.Quick.Club.Next();
            if (nextClub !== null) {
                el.classList.add(nextClub.className);
            }
        });
        Profiles.El("[pr-el=medals-club-next-name]", (el) => {
            let nextClub = stats.Quick.Club.Next();
            if (nextClub !== null) {
                el.innerText = nextClub.name;
            }
        });
        // nothing left to reach at 100%, so the whole "medals until" bit goes
        Profiles.El("[pr-el=medals-club-next]", (el) => {
            let nextClub = stats.Quick.Club.Next();
            if (nextClub === null) {
                el.style.display = "none";
            } else {
                el.style.display = "";
            }
        });
        Profiles.El("[pr-el=medals-club-next-togo]", (el) => {
            let nextClub = stats.Quick.Club.Next();
            if (nextClub !== null) {
                let currentMedals = profile.User.user_achievements.length;
                let nextMedals = nextClub.GetCount(stats.TotalReleased);
                let right = el.parentElement;
                let badge = right.querySelector("[pr-el=medals-club-next-badge]");
                let name = right.querySelector("[pr-el=medals-club-next-name]");
                let medalsToGo = nextMedals - currentMedals;
                D2.FillTagged(right, plural(medalsToGo, {one: "<0>#</0> medal until <1/> <2/>", other: "<0>#</0> medals until <1/> <2/>"}), [el, badge, name]);
            } else {
                el.innerText = "";
            }
        });

        Profiles.El("[pr-el=medals-percentage]", (el) => {
            el.innerText = stats.Quick.Percentage + "%";
        });
        Profiles.El("[pr-el=medals-total]", (el) => {
            let achieved = formatNumber(stats.TotalAchieved);
            let achievedEl = el.querySelector("[pr-el=medals-total-achieved]");
            let releasedEl = el.querySelector("[pr-el=medals-total-released]");
            let releasedCount = stats.TotalReleased;
            D2.FillTagged(el, plural(releasedCount, {one: `<0>${achieved}</0>/<1>#</1> medal achieved`, other: `<0>${achieved}</0>/<1>#</1> medals achieved`}), [achievedEl, releasedEl]);
        });


        Profiles.El("[pr-el=medals-ranks]", (el) => {
            if (profile.InRankingState && Profiles.RankIsAccurate(stats.Ranks.Global)) {
                el.classList.remove("hidden");
            } else {
                el.classList.add("hidden");
            }
        });
        Profiles.El("[pr-el=medals-global-rank]", (el) => {
            el.innerText = "#" + formatNumber(stats.Ranks.Global);
        });
        Profiles.El("[pr-el=medals-country-rank]", (el) => {
            el.innerText = "#" + formatNumber(stats.Ranks.Country);
        });


        Profiles.El("[pr-el=medals-progressbar]", (el) => {
            el.innerHTML = "";
            el.appendChild(this.MedalProgressBar());
        });

        // 10 rarest the user has, rarest first
        let showPacks = document.querySelector("[pr-el=medals-rarest-packs]");
        // firefox remembers checkboxes between reloads
        showPacks.checked = false;
        let getRarestMedals = () => profile.Medals
            .filter(medal => medal.Obtained)
            .filter(medal => showPacks.checked || !Misc.Medals.PackGroupings.includes(medal.Grouping))
            .sort((a, b) => a.Count_Achieved_By - b.Count_Achieved_By)
            .slice(0, 10);

        let renderRarestMedals = (el) => {
            el.innerHTML = "";
            for (let medal of getRarestMedals()) {
                let item = D2.DivLink("/medals/" + medal.Medal_ID, "medals-rarest-item", () => {
                    D2.CustomPlus("medal-icon", "", {"image": "true", "src": medal.Link});
                    D2.Text("h3", medal.Name);
                    let percentage = Math.round(medal.Frequency * 100 * 10000) / 10000;
                    D2.TaggedText("p", t`<0>${percentage}%</0> of users`, ["strong"]);
                    let userCount = Number(medal.Count_Achieved_By);
                    D2.Text("small", plural(userCount, {one: "# user", other: "# users"}));
                });
                if (medal.Obtained_Date) {
                    let obtainedDate = D2.TimeFull(UTCify(medal.Obtained_Date));
                    item.setAttribute("tooltip", t`Achieved ${obtainedDate}`);
                }
                el.appendChild(item);
            }
        };

        Profiles.El("[pr-el=medals-rarest-list]", (el) => {
            renderRarestMedals(el);

            // drag to scroll, the track is the embla container
            // axis lock so vertical drags scroll the page and horizontal ones stay on the carousel
            el.parentElement.setAttribute("data-axis-lock", "");
            let embla = EmblaCarousel(el.parentElement, {
                "dragFree": true,
                "align": "start",
                "containScroll": "trimSnaps"
            });

            // fades and arrows only show on a side that has more to scroll to
            let carousel = document.querySelector("[pr-el=medals-rarest-carousel]");
            let updateEdges = () => {
                let canScroll = embla.scrollSnapList().length > 1;
                let progress = embla.scrollProgress();
                carousel.classList.toggle("can-prev", canScroll && progress > 0.01);
                carousel.classList.toggle("can-next", canScroll && progress < 0.99);
            };
            embla.on("init", updateEdges);
            embla.on("reInit", updateEdges);
            embla.on("scroll", updateEdges);
            embla.on("resize", updateEdges);
            updateEdges();
            // same as the graph, what got measured while the tab was closed is wrong
            document.querySelector("[otab-name=medals]").addEventListener("page-open", () => {
                embla.reInit();
            });

            showPacks.addEventListener("change", () => {
                renderRarestMedals(el);
                embla.reInit();
                embla.scrollTo(0, true);
            });

            document.querySelector("[pr-el=medals-rarest-prev]").addEventListener("click", () => {
                embla.scrollPrev();
            });
            document.querySelector("[pr-el=medals-rarest-next]").addEventListener("click", () => {
                embla.scrollNext();
            });
        });

        this.FavouriteMedal_Set(profile.Favourite_Medal);
    }

    // fills in missing days between data points so the graph doesn't jump gaps
    ForwardFill(data) {
        const sorted = [...data].sort((a, b) => new Date(a.date) - new Date(b.date));
        const filled = [];

        for (let i = 0; i < sorted.length - 1; i++) {
            const current = sorted[i];
            const nextTs = new Date(sorted[i + 1].date).getTime();
            let ts = new Date(current.date).getTime();

            while (ts < nextTs) {
                filled.push({
                    ...current,
                    date: new Date(ts).toISOString()
                });
                ts += 86400000;
            }
        }
        filled.push(sorted[sorted.length - 1]);
        return filled;
    }

    Render_MedalGraph() {
        let profile = this.profile;

        let container = document.getElementById('medal-graph');
        const graph = new Graph(container);
        graph.renderTooltip = d => `<small>${d.date}</small><h1>${d.value}%</h1><h3>(${d.achieved}/${d.released} medals)</h3>`;
        graph.defaultColour = '#800000';
        graph.events = [];

        for (let event of MedalBatchData) {
            graph.events.push({
                type: "event",
                title: event.name,
                date: event.date
            })
        }


        let data = profile.Graphs.MedalPercentageOverTime.Relative.map(d => ({
            date: d.Date,
            value: d.Percentage,
            achieved: d.Achieved,
            released: d.Released
        }));

        for (let dataitem of data) {
            graph.events.push({
                type: "colour",
                colour: GetClub(dataitem.value).colour,
                date: dataitem.date
            })
        }
        graph.load(data);
        // the tab is closed while the page loads, so the graph can't measure its width until it opens
        document.querySelector("[otab-name=medals]").addEventListener("page-open", () => {
            graph.render();
        });
    }


    FavouriteMedal_Set(id) {
        let medal = this.profile.Medals.find(m => m.Medal_ID == id);

        Profiles.El("[pr-el=medal-favourite]", (el) => {
            el.innerHTML = "";

            if (!medal) {
                // nothing to show someone else
                if (!this.Am_User()) {
                    el.style.display = "none";
                    return;
                }

                let empty = D2.Div("medal-favourite-empty", () => {
                    D2.LucideIcon("star");
                    D2.Text("h3", t`Pick a favourite medal`);
                    D2.Text("p", t`Show off the one you're proudest of`);
                });
                empty.addEventListener("click", () => {
                    this.FavouriteMedal_Change();
                });
                el.appendChild(empty);
                return;
            }

            el.style.display = "";
            // same shape as the rarest box next to it, heading on top then the medal
            let card = D2.DivLink("/medals/" + medal.Medal_ID, "medal-favourite-card", () => {
                let heading = D2.StyledText("p", `<i data-lucide="star"></i> `);
                heading.append(t`Favourite Medal`);
                D2.Div("medal-favourite-body", () => {
                    D2.CustomPlus("medal-icon", "", {"image": "true", "src": medal.Link});
                    D2.Div("medal-favourite-text", () => {
                        D2.Text("h1", medal.Name);
                        let percentage = Math.round(medal.Frequency * 100 * 10000) / 10000;
                        let userCount = Number(medal.Count_Achieved_By);
                        D2.TaggedText("h4", plural(userCount, {one: `<0>${percentage}%</0> of users · # user`, other: `<0>${percentage}%</0> of users · # users`}), ["strong"]);
                        if (medal.Obtained_Date) {
                            let obtainedDate = D2.TimeFull(UTCify(medal.Obtained_Date));
                            D2.Text("h4", t`Achieved ${obtainedDate}`);
                        }
                    });
                });
            });

            if (this.Am_User()) {
                let edit = D2.IconButton("pencil", "", "medal-favourite-edit");
                edit.setAttribute("tooltip", t`Change favourite medal`);
                edit.addEventListener("click", (e) => {
                    // it sits inside the medal link
                    e.preventDefault();
                    this.FavouriteMedal_Change();
                });
                card.appendChild(edit);
            }

            el.appendChild(card);
        });
    }

    FavouriteMedal_Change() {
        if (!this.Am_User()) return;

        OpenFavouriteMedalPicker(this.profile, (id) => {
            this.profile.Favourite_Medal = id;
            this.FavouriteMedal_Set(id);
        });
    }
}
