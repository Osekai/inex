import { t } from "@lingui/core/macro";
import { D2, PageData } from "tirian";
import { rgbToHsl, Timings } from "tirian/utils";
import "../../Css/Elements/MedalIcon.css";

let icons = null;

// every medal's svg, only downloaded once
function LoadIcons() {
    if (icons === null) {
        const timing = new Timings("LoadMedalIcons");
        icons = fetch(PageData("medal-icons")).then((response) => {
            const stream = response.body.pipeThrough(new DecompressionStream("gzip"));
            return new Response(stream).json();
        }, (e) => {
            // no connection, the pngs are used instead and the next icon tries again
            icons = null;
            console.warn("Couldn't load the medal icons", e);
            return { medals: {}, bases: {} };
        }).finally(() => {
            timing.End();
        });
    }
    return icons;
}

// two of the same svg on a page would share their gradients otherwise
function ParseSvg(svg) {
    const prefix = "medal-" + Math.random().toString(36).slice(2, 8) + "-";
    const unique = svg
        .replace(/\bid="([^"]+)"/g, `id="${prefix}$1"`)
        .replace(/url\(#([^)]+)\)/g, `url(#${prefix}$1)`)
        .replace(/href="#([^"]+)"/g, `href="#${prefix}$1"`);

    const template = document.createElement("template");
    template.innerHTML = unique;
    const element = template.content.querySelector("svg");
    element.removeAttribute("width");
    element.removeAttribute("height");
    return element;
}

// <medal-icon src="link.png">, "load" fires once it's there.
// fancy="true" has an svg base too, image="true" is a single png for pages with lots of them
class MedalIcon extends HTMLElement {
    static observedAttributes = ["src", "fancy", "image"];

    base = null;
    current = 0;

    attributeChangedCallback() {
        this.current++;
        this.Load(this.current);
    }

    async Load(request) {
        // the other attributes are usually set right after
        await Promise.resolve();
        const src = this.getAttribute("src");
        if (request !== this.current || src === null || src === "") {
            return;
        }
        const key = src.replace(/\.png$/, "");

        if (this.getAttribute("image") === "true") {
            this.ShowImage("/assets/medals/client/" + key + ".png");
            return;
        }

        let data = null;
        let base = null;
        try {
            const all = await LoadIcons();
            data = all.medals[key] ?? null;
            if (data !== null) {
                base = all.bases[data.colour];
            }
        } catch (e) {
            reportError(e);
        }
        if (request !== this.current) {
            return;
        }

        // a new medal that isn't in the file yet
        if (data === null) {
            this.ShowImage("/assets/medals/web/" + key + ".png");
            return;
        }

        const icon = ParseSvg(data.svg);
        icon.classList.add("icon");
        if (this.getAttribute("fancy") === "true") {
            this.base = ParseSvg(base.svg);
            this.base.classList.add("base");
            this.Show([["base-wrapper", this.base], ["icon-wrapper", icon]]);
            this.Loaded();
            return;
        }

        this.base = D2.Image("base", "/assets/medals/bases/" + data.colour + ".png");
        this.Show([["base-wrapper", this.base], ["icon-wrapper", icon]]);
        this.WaitFor(this.base);
    }

    ShowImage(url) {
        this.base = D2.Image("base", url, null, t`medal`);
        this.Show([["base-wrapper", this.base]]);
        this.WaitFor(this.base);
    }

    Show(layers) {
        this.replaceChildren(...layers.map(([className, element]) => D2.Div(className, element)));
    }

    WaitFor(image) {
        if (image.complete) {
            this.Loaded();
            return;
        }
        image.addEventListener("load", () => this.Loaded(), { once: true });
        image.addEventListener("error", () => this.Loaded(), { once: true });
    }

    Loaded() {
        this.dispatchEvent(new Event("load"));
    }

    // [h, s, l] as 0-1, null when the base isn't an svg
    GetColour() {
        const path = this.base?.querySelector("path") ?? null;
        if (path === null) {
            return null;
        }
        const [r, g, b] = window.getComputedStyle(path).fill.match(/[\d.]+/g).map(Number);
        return rgbToHsl(r, g, b);
    }
}

customElements.define("medal-icon", MedalIcon);
