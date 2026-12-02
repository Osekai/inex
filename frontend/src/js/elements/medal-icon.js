import '../../css/elements/medal-icon.css'
import {MedalIcons} from "../data/MedalIcons";
import {rgbToHsl} from "../utils/colour";
import {D2} from "../utils/d2";
import {t} from "@lingui/core/macro";


class MedalIcon extends HTMLElement {

    base;
    icon;
    fancy = false;
    image = false;

    constructor() {
        super();
    }

    static get observedAttributes() {
        return ["src", "fancy", "image"];
    }

    async load(key) {
        if (!key) return;
        if (key.endsWith(".png")) key = key.substring(0, key.length - 4);
        this.innerHTML = "";

        // one prebuilt png instead of a base plus an inline svg, much lighter when there's lots on a page
        if (this.image) {
            let image = D2.Image("base", "/assets/medals/client/" + key + ".png", null, t`medal`);
            this.base = image;
            let imageWrapper = document.createElement("div");
            imageWrapper.classList.add("base-wrapper");
            imageWrapper.appendChild(image);
            this.appendChild(imageWrapper);

            if (image.complete) {
                this.dispatchEvent(new Event("load"));
            } else {
                image.addEventListener("load", () => this.dispatchEvent(new Event("load")), { once: true });
                image.addEventListener("error", () => this.dispatchEvent(new Event("load")), { once: true });
            }
            return;
        }

        const iconData = await MedalIcons.GetIconWithBase(key);

        // generate a unique prefix for this instance's svg ids
        const uid = `medal-${Math.random().toString(36).slice(2, 8)}`;

        const parse = (svgString) => {
            // collect all ids first
            const ids = [...svgString.matchAll(/\bid="([^"]+)"/g)].map(m => m[1]);

            // rewrite each id and all its references in one pass per id
            let rewritten = svgString;
            for (const id of ids) {
                const newId = `${uid}-${id}`;
                // replace the definition
                rewritten = rewritten.replace(
                    new RegExp(`\\bid="${id}"`, 'g'),
                    `id="${newId}"`
                );
                // replace all url(#id) references
                rewritten = rewritten.replace(
                    new RegExp(`url\\(#${id}\\)`, 'g'),
                    `url(#${newId})`
                );
                // replace all href="#id" references
                rewritten = rewritten.replace(
                    new RegExp(`href="#${id}"`, 'g'),
                    `href="#${newId}"`
                );
            }

            const tmp = document.createElement("div");
            tmp.innerHTML = rewritten;
            return tmp.querySelector("svg");
        };

        let baseIsImage = true;
        let base = D2.Image("", "/assets/medals/bases/" + iconData.colour + ".png", "base");
        if(this.fancy) {
            baseIsImage = false;
            base = parse(iconData.base.svg);
        }
        const icon = parse(iconData.svg);

        this.innerHTML = "";


        base.classList.add("base");
        icon.classList.add("icon");
        this.base = base;
        this.icon = icon;

        base.removeAttribute("width");
        base.removeAttribute("height");
        icon.removeAttribute("width");
        icon.removeAttribute("height");

        if (base) {
            let baseWrapper = document.createElement("div");
            baseWrapper.classList.add("base-wrapper");
            baseWrapper.appendChild(base);
            this.appendChild(baseWrapper);
        }
        if (icon) {
            let iconWrapper = document.createElement("div");
            iconWrapper.classList.add("icon-wrapper");
            iconWrapper.appendChild(icon);
            this.appendChild(iconWrapper);
        }

        if (!baseIsImage) {
            this.dispatchEvent(new Event("load"));
        } else {
            if (base.complete) {
                this.dispatchEvent(new Event("load"));
            } else {
                base.addEventListener("load", () => this.dispatchEvent(new Event("load")), { once: true });
                base.addEventListener("error", () => this.dispatchEvent(new Event("load")), { once: true });
            }
        }
    }

    getColour() {
        // this is slightly silly and could be precomputed easily but it's safer this way

        let paths = this.base.querySelectorAll("path");
        let first = paths[0];

        let colour = window.getComputedStyle(first).fill;
        const [r, g, b] = colour.match(/[\d.]+/g).map(Number);
        let hsl = rgbToHsl(r, g, b);
        console.log("hsl", hsl);
        return hsl;
    }

    connectedCallback() {

    }

    disconnectedCallback() {

    }

    attributeChangedCallback(name, oldValue, newValue) {
        if (name === "src") {
            this.load(newValue);
        }
        if (name === "fancy") {
            this.fancy = newValue == "true";
            this.load(this.getAttribute("src"));
        }
        if (name === "image") {
            this.image = newValue == "true";
            this.load(this.getAttribute("src"));
        }
    }

    adoptedCallback() {

    }
}

try {
    customElements.define("medal-icon", MedalIcon);
} catch {

}
export default MedalIcon;