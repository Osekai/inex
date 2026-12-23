import { t } from "@lingui/core/macro";
import { D2 } from "tirian";
import { StarRatingColour, StarRatingTextColour } from "../Utils/StarRatingColour.js";

// what solutions can use on top of markdown

// <star-rating>5+</star-rating>
class StarRating extends HTMLElement {
    ready = false;

    connectedCallback() {
        // runs again when a note around it moves its text
        if (this.ready) {
            return;
        }
        this.ready = true;

        const rating = parseFloat(this.innerText);
        const inner = D2.Div("", [...this.childNodes]);
        inner.prepend(D2.LucideIcon("star"));
        inner.style.setProperty("--background", StarRatingColour(rating));
        inner.style.setProperty("--foreground", StarRatingTextColour(rating));
        this.replaceChildren(inner);
    }
}

// <solution-note>, with advice, extra or important on it for another look
class SolutionNote extends HTMLElement {
    icon = "book-plus";
    label = t`Solution Note`;
    colour = "#fffa";
    ready = false;

    connectedCallback() {
        if (this.ready) {
            return;
        }
        this.ready = true;

        if (this.hasAttribute("advice")) {
            this.icon = "hand-helping";
            this.label = t`Advice`;
            this.colour = "#39FFA0";
        }
        if (this.hasAttribute("extra")) {
            this.icon = "info";
            this.label = t`Extra Info`;
            this.colour = "#66b3ff";
        }
        if (this.hasAttribute("important")) {
            this.icon = "siren";
            this.label = t`Important`;
            this.colour = "#dd4a68";
        }

        const text = D2.Custom("p", "", [...this.childNodes]);
        const icon = D2.LucideIcon(this.icon);
        icon.setAttribute("tooltip", this.label);
        this.classList.add("solution-note");
        this.style.setProperty("--background", this.colour);
        this.replaceChildren(icon, text);
    }
}

// <stable-difference>
class StableDifference extends SolutionNote {
    icon = "triangle-alert";
    label = t`Stable Differences`;
    colour = "#dd4a68";
}

customElements.define("star-rating", StarRating);
customElements.define("solution-note", SolutionNote);
customElements.define("stable-difference", StableDifference);
