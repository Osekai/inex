import {ArchiveData} from "./ArchiveData";
import {D2} from "../../utils/d2";
import {marked} from "marked";
import EmblaCarousel from "embla-carousel";
import Autoplay from "embla-carousel-autoplay";
import Lightbox from "../../ui/lightbox";
import {PushToast} from "../../ui/toasts";
import {t, plural} from "@lingui/core/macro";

export class ArchiveUI {
    static ShowPage(page) {
        let container = document.querySelector("[otab-container='page']");
        // otabs might not be loaded yet, the default is what it'll pick up when it is
        container.setAttribute("otab-default", page);
        if (typeof container.switch === "function") {
            container.switch(page, false);
        }
    }

    static ShowGroup(version) {
        let container = document.querySelector("[otab-container='sidebar']");
        let tab = "group-" + version.Group_ID;
        if (version.Published != 1) {
            tab = "unpublished";
        }
        if (typeof container.switch === "function") {
            container.switch(tab, false);
        }
    }

    static ShowHome() {
        this.ShowPage("home");
    }

    static SetHidden(id, hidden) {
        document.getElementById(id).classList.toggle("hidden", hidden);
    }

    static LoadHeader(version) {
        document.getElementById("version_name").innerText = version.Meta_Name ?? "";
        this.SetHidden("version_name", version.Meta_Name == null);
        document.getElementById("version_version").innerText = version.Version;
        let releaseDate = D2.TimeFull(ArchiveData.ReleaseDate(version), {style: "short"});
        document.getElementById("version_release").innerText = t`released ${releaseDate}`;
        document.getElementById("version_views").innerText = (parseInt(version.Analytics_Views) || 0).toLocaleString();
        document.getElementById("version_downloads").innerText = (parseInt(version.Analytics_Downloads) || 0).toLocaleString();

        let archiver = document.getElementById("version_archiver");
        archiver.innerHTML = "";
        if (version.Meta_Archiver_ID != null) {
            // same shape as the medals beatmap uploader
            archiver.appendChild(D2.DivLink("/profiles/" + version.Meta_Archiver_ID, "uploader", () => {
                D2.Image("", "https://a.ppy.sh/" + version.Meta_Archiver_ID);
                let name = D2.Text("strong", version.Archiver_Name ?? ("#" + version.Meta_Archiver_ID));
                D2.TaggedText("h3", t`archived by <0/>`, [name]);
            }));
        } else {
            archiver.appendChild(D2.Text("h3", t`archiver unknown`));
        }

        let header = document.getElementById("version_header");
        if (version.Thumbnail != null) {
            header.style.setProperty("--bg", "url(" + version.Thumbnail + ")");
        } else {
            header.style.removeProperty("--bg");
        }
    }

    // shared with the editor's download panel
    static DownloadCard(full) {
        return D2.Div("archive-download-card", () => {
            D2.LucideIcon("server");
            D2.Div("texts", () => {
                D2.Text("h3", t`Download from Osekai servers`);
                D2.Text("p", ArchiveData.FormatSize(full.File_Size) + " · " + full.Version + "." + full.File_Format);
            });
            let button = D2.DivLink(full.Download ?? "", "lumen-button", () => {
                D2.LucideIcon("download");
                D2.Text("span", t`Download`);
            });
            button.target = "_blank";
            button.addEventListener("click", () => {
                ArchiveData.Record(full.ID, "download");
            });
        });
    }

    static LoadDownloads(full) {
        // info page only has the button in the hero toolbar, the editor uses the full card
        let download = document.getElementById("version_download");
        download.innerHTML = "";
        if (full.Download != null) {
            let fileInfo = ArchiveData.FormatSize(full.File_Size) + " · " + full.Version + "." + full.File_Format;
            let button = D2.DivLink(full.Download, "archive-hero-download", () => {
                D2.LucideIcon("download");
                D2.Div("texts", () => {
                    D2.Text("span", t`Download`);
                    D2.Text("small", fileInfo);
                });
            });
            button.target = "_blank";
            button.setAttribute("tooltip", fileInfo);
            button.addEventListener("click", () => {
                ArchiveData.Record(full.ID, "download");
            });
            download.appendChild(button);
        }
        this.SetHidden("version_download", full.Download == null);

        let mirrors = document.getElementById("version_mirrors");
        mirrors.innerHTML = "";
        for (let mirror of full.Mirrors) {
            let link = D2.Link(mirror.Name, "archive-mirror", mirror.URL);
            link.target = "_blank";
            link.addEventListener("click", () => {
                ArchiveData.Record(full.ID, "download");
            });
            mirrors.appendChild(link);
        }
        this.SetHidden("version_mirrors_outer", full.Mirrors.length == 0);
    }

    // styled after eclipse's warnings
    // sits above the description, about the client not the archiver
    static Warning(title, description) {
        return D2.Div("archive-warning-box", () => {
            D2.Div("header", () => {
                D2.LucideIcon("alert-triangle");
                D2.Text("h3", title);
            });
            D2.Text("p", description);
        });
    }

    static LoadWarnings(full) {
        let warnings = document.getElementById("version_warnings");
        warnings.innerHTML = "";

        if (full.Flag_Auto_Updates == 1) {
            warnings.appendChild(this.Warning(t`Automatically Updated`, t`This client originally auto-updated. We've applied a _staging file to prevent this.`));
        }
        if (full.Flag_Requires_Server == 1) {
            warnings.appendChild(this.Warning(t`Requires Server`, t`This client cannot be opened without connecting to a private server.`));
        }

        this.SetHidden("version_warnings", warnings.children.length == 0);
    }

    static CHANGELOG_ICONS = {
        "add": "plus",
        "fix": "wrench",
        "remove": "minus",
        "important": "alert-triangle",
    };

    static CHANGELOG_PREVIEW = 12;

    static ChangelogDay(day) {
        return D2.Div("archive-changelog-day", () => {
            D2.Text("h3", D2.TimeFull(new Date(day.date + "T00:00:00"), {style: "short"}));
            for (let entry of day.entries) {
                D2.Div("archive-changelog-entry type-" + entry.Type, () => {
                    let icon = this.CHANGELOG_ICONS[entry.Type];
                    if (icon == null) icon = "dot";
                    D2.LucideIcon(icon);
                    D2.Div("archive-changelog-text", () => {
                        if (entry.Area != null) D2.Text("span", entry.Area, "archive-changelog-area");
                        D2.LinkedText("p", entry.Text);
                    });
                    if (entry.Author != null) D2.Text("span", entry.Author, "archive-changelog-author");
                });
            }
        });
    }

    // grouped by day, newest first, ends on the previous version we have
    static LoadChangelog(full) {
        let container = document.getElementById("version_changelog_entries");
        container.innerHTML = "";

        let days = [];
        for (let entry of full.Changelog) {
            let last = days[days.length - 1];
            if (last == null || last.date != entry.Date) {
                last = {"date": entry.Date, "entries": []};
                days.push(last);
            }
            last.entries.push(entry);
        }

        // only the newest few up front, the rest waits behind a button instead of a scroll box
        let shown = 0;
        let rest = [];
        for (let day of days) {
            if (shown >= this.CHANGELOG_PREVIEW) {
                rest.push(day);
                continue;
            }
            container.appendChild(this.ChangelogDay(day));
            shown += day.entries.length;
        }

        if (rest.length > 0) {
            let restCount = 0;
            for (let day of rest) {
                restCount += day.entries.length;
            }
            let more = D2.Custom("button", "archive-changelog-more", () => {
                D2.LucideIcon("chevrons-down");
                D2.Text("span", plural(restCount, {one: "Show # more change", other: "Show # more changes"}));
            });
            more.addEventListener("click", () => {
                for (let day of rest) {
                    more.before(this.ChangelogDay(day));
                }
                more.remove();
            });
            container.appendChild(more);
        }

        if (full.Changelog_Previous != null) {
            let previous = full.Changelog_Previous;
            let link = D2.DivLink("/archive/" + previous.ID, "archive-changelog-previous", () => {
                D2.LucideIcon("history");
                let previousVersion = previous.Version;
                D2.Text("span", t`Previous archived version: ${previousVersion}`);
                D2.LucideIcon("arrow-right");
            });
            link.addEventListener("click", (e) => {
                if (this.OnVersionLink == null) return;
                if (e.ctrlKey || e.metaKey || e.button == 1) return;
                e.preventDefault();
                this.OnVersionLink(previous.ID);
            });
            container.appendChild(link);
        }

        this.SetHidden("version_changelog_entries", container.children.length == 0);
    }

    static carousel = null;

    // called once per version tree, always uses the current carousel
    static BindCarouselArrows() {
        document.getElementById("version_carousel_prev").addEventListener("click", () => {
            if (this.carousel != null) this.carousel.scrollPrev();
        });
        document.getElementById("version_carousel_next").addEventListener("click", () => {
            if (this.carousel != null) this.carousel.scrollNext();
        });
    }

    static ScreenName(screenshot, index) {
        const screenshotNumber = index + 1;
        return screenshot.Game_Screen ?? t`Screenshot ${screenshotNumber}`;
    }

    static LoadScreenshots(full) {
        let container = document.getElementById("version_screenshots");
        let dots = document.getElementById("version_carousel_dots");
        container.innerHTML = "";
        dots.innerHTML = "";
        if (this.carousel != null) {
            this.carousel.destroy();
            this.carousel = null;
        }

        let screenshots = full.Screenshots;
        this.SetHidden("version_carousel", screenshots.length == 0);
        // dots double as the screenshot names, so they stay even with just one
        this.SetHidden("version_carousel_dots", screenshots.length == 0);
        if (screenshots.length == 0) return;

        // the hero background is the first screenshot, blurred in css
        document.getElementById("version_header").style.setProperty("--bg", "url(" + screenshots[0].Full + ")");

        let items = screenshots.map(screenshot => ({
            "src": screenshot.Full,
            "thumb": screenshot.Thumb,
            "caption": screenshot.Game_Screen ?? "",
        }));

        screenshots.forEach((screenshot, index) => {
            let slide = D2.Div("archive-carousel-slide", () => {
                D2.Image("", screenshot.Thumb, null, screenshot.Game_Screen ?? "");
            });
            slide.addEventListener("click", () => {
                // side slides just bring themselves to the middle, the middle one opens the lightbox
                if (this.carousel.selectedScrollSnap() != index) {
                    this.carousel.scrollTo(index);
                    return;
                }
                Lightbox.open(items, index);
            });
            container.appendChild(slide);

            // pill with the screen name, active one gets highlighted
            let name = this.ScreenName(screenshot, index);
            let dot = D2.Custom("button", "dot", () => {
                D2.Text("span", name);
            });
            dot.setAttribute("tooltip", name);
            dot.addEventListener("click", () => this.carousel.scrollTo(index));
            dots.appendChild(dot);
        });

        let viewport = document.querySelector("#version_carousel .archive-carousel-viewport");
        // same as the profiles carousel, sideways drags stay on the carousel and vertical ones scroll the page
        viewport.setAttribute("data-axis-lock", "");
        this.carousel = EmblaCarousel(viewport, {"loop": screenshots.length > 1, "align": "center"}, [
            Autoplay({"delay": 6000, "stopOnMouseEnter": true, "stopOnInteraction": false}),
        ]);

        let update = () => {
            let current = this.carousel.selectedScrollSnap();
            container.querySelectorAll(".archive-carousel-slide").forEach((slide, index) => {
                slide.classList.toggle("active", index == current);
            });
            dots.querySelectorAll(".dot").forEach((dot, index) => {
                dot.classList.toggle("active", index == current);
            });
        };
        this.carousel.on("select", update);
        update();

        // scale/fade follow the actual scroll position every frame, based on embla's tween example
        let imgs = Array.from(container.querySelectorAll(".archive-carousel-slide img"));
        let tween = () => {
            let engine = this.carousel.internalEngine();
            let progress = this.carousel.scrollProgress();
            let snaps = this.carousel.scrollSnapList();

            snaps.forEach((snap, index) => {
                let diff = snap - progress;

                // looped slides get moved to the other end, so measure from there instead
                if (engine.options.loop) {
                    for (let loopItem of engine.slideLooper.loopPoints) {
                        let target = loopItem.target();
                        if (loopItem.index != index || target == 0) continue;
                        if (Math.sign(target) == -1) diff = snap - (1 + progress);
                        if (Math.sign(target) == 1) diff = snap + (1 - progress);
                    }
                }

                // 1 in the middle, 0 a full slide or more away
                let amount = 1 - Math.min(Math.abs(diff * snaps.length), 1);
                imgs[index].style.transform = "scale(" + (0.9 + 0.1 * amount) + ")";
                imgs[index].style.opacity = 0.4 + 0.6 * amount;
            });
        };
        this.carousel.on("scroll", tween);
        this.carousel.on("reInit", tween);
        tween();
    }

    // the version that's on screen, each version gets its own copy of the template so they can crossfade
    static tree = null;

    static NewTree() {
        let stack = document.getElementById("version_stack");
        let scroller = document.getElementById("main-col");
        let old = this.tree;

        if (old != null) {
            // the old one is just a picture now, its ids belong to the new tree
            for (let el of old.querySelectorAll("[id]")) {
                el.removeAttribute("id");
            }
            // keep it where it was on screen while we jump back to the top
            old.style.top = (-scroller.scrollTop) + "px";
            old.classList.add("leaving");
            stack.classList.add("transitioning");
        }

        let tree = document.importNode(document.getElementById("version_template").content, true).firstElementChild;
        if (old != null) {
            tree.classList.add("entering");
        }
        stack.appendChild(tree);
        this.tree = tree;
        scroller.scrollTop = 0;
        this.BindCarouselArrows();

        if (old != null) {
            // double frame so the entering styles actually get painted first
            requestAnimationFrame(() => {
                requestAnimationFrame(() => {
                    tree.classList.remove("entering");
                    old.classList.add("gone");
                    setTimeout(() => {
                        old.remove();
                        if (stack.querySelector(".leaving") == null) {
                            stack.classList.remove("transitioning");
                        }
                    }, 350);
                });
            });
        }
    }

    static async LoadVersion(version, record = true) {
        this.ShowPage("version");
        this.ShowGroup(version);

        if (record) {
            ArchiveData.Record(version.ID, "view");
        }

        // first one in has nothing to fade from, show the header straight away
        let filledEarly = false;
        if (this.tree == null) {
            this.NewTree();
            this.LoadHeader(version);
            filledEarly = true;
        }

        let full = await ArchiveData.GetFull(version.ID);
        // they clicked something else while it was loading
        if (ArchiveData.CurrentVersion != version.ID) return;

        if (!filledEarly) {
            this.NewTree();
            this.LoadHeader(version);
        }

        if (full == null) {
            this.tree.querySelector(".archive-version-columns").classList.add("hidden");
            this.SetHidden("version_carousel", true);
            this.SetHidden("version_carousel_dots", true);
            PushToast({theme: "error", content: t`Couldn't load this version, try again in a bit!`});
            return;
        }

        this.Fill(full);
        // only on a real load, editor refreshes shouldn't reset comments
        document.getElementById("comments").loadComments(full.ID);

        if (this.OnFullLoaded != null) {
            this.OnFullLoaded(full);
        }
    }

    // fills the page without switching tabs or scrolling, used after the editor changes something
    static Refresh(version, full) {
        this.LoadHeader(version);
        this.Fill(full);
    }

    static Fill(full) {
        // markdown with the medal solution elements, extra info lives in here as <solution-note extra>
        let description = full.Meta_Description ?? "";
        document.getElementById("version_description").innerHTML = marked.parse(description);
        this.SetHidden("version_description_panel", description == "");

        let changelog = full.Meta_Changelog_Notes ?? "";
        document.getElementById("version_changelog").innerHTML = marked.parse(changelog);
        let changelogLink = document.getElementById("version_changelog_link");
        if (full.Meta_Changelog_Link != null) {
            changelogLink.href = full.Meta_Changelog_Link;
        }
        this.SetHidden("version_changelog_link", full.Meta_Changelog_Link == null);
        this.SetHidden("version_changelog", changelog == "");
        this.LoadChangelog(full);
        let hasEntries = full.Changelog.length > 0 || full.Changelog_Previous != null;
        this.SetHidden("version_changelog_panel", changelog == "" && full.Meta_Changelog_Link == null && !hasEntries);

        let video = document.getElementById("version_video");
        video.innerHTML = "";
        if (full.Meta_Video != null) {
            let iframe = D2.Custom("iframe", "");
            iframe.src = "https://www.youtube-nocookie.com/embed/" + encodeURIComponent(full.Meta_Video);
            iframe.allowFullscreen = true;
            video.appendChild(iframe);
        }
        this.SetHidden("version_video_panel", full.Meta_Video == null);

        this.LoadDownloads(full);
        this.LoadWarnings(full);
        this.LoadScreenshots(full);
    }

    // the editor hooks in here
    static OnFullLoaded = null;
    // archive.js hooks in here, the admin page also loads this file so it can't import SetVersion
    static OnVersionLink = null;
}
