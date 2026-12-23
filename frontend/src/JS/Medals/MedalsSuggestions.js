import { t } from "@lingui/core/macro";
import { D2, DoRequest } from "tirian";
import { getAverageRGB, rgbToHsl } from "tirian/utils";
import { CurrentUser } from "../Utils/User.js";
import { MedalData } from "./MedalData.js";

export class MedalsSuggestions {
    grid = document.getElementById("recommendations-grid");
    onSelect = null;

    constructor(onSelect) {
        this.onSelect = onSelect;
    }

    async Load() {
        const user = CurrentUser();
        if (user === null) {
            this.ShowMessage(t`Log in to get medal recommendations!`, t`We'll check what medals you have, and find which ones would be best to go for next`);
            this.grid.appendChild(D2.Link(t`Log in`, "button cta", "/login"));
            return;
        }
        if (user.medals.length < 60) {
            this.ShowMessage(t`Not enough medals to show recommendations`, t`Get 60 medals first, and then we'll have some to show you!`);
            return;
        }

        this.ShowLoadingText();
        const interval = setInterval(() => {
            this.ShowLoadingText();
        }, 3600);

        let resp;
        try {
            resp = await DoRequest("POST", "/api/medals/suggestions");
        } catch (e) {
            // it already showed what went wrong
            this.ShowMessage(t`No recommendations yet`, "");
            return;
        } finally {
            clearInterval(interval);
        }
        if (!resp.success) {
            this.ShowMessage(t`No recommendations yet`, resp.message);
            return;
        }

        this.grid.replaceChildren();
        for (const suggestion of resp.content) {
            const medal = MedalData.FromID(suggestion.Medal);
            if (medal !== null) {
                this.grid.appendChild(this.CreateSuggestion(medal, this.grid.childElementCount));
            }
        }
    }

    ShowMessage(title, text) {
        this.grid.classList.add("not-enough");
        this.grid.replaceChildren(D2.LucideIcon("frown"), D2.Text("h1", title), D2.Text("p", text));
    }

    ShowLoadingText() {
        const texts = [
            t`Matching Hexagons...`,
            t`Finding the best match for you...`,
            t`Your medal date awaits...`,
            t`Checking your best scores...`,
            t`Checking your worst scores...`,
            t`Fun awaits!`,
            t`Finding your least favourite medals...`,
            t`Planning your medal getaway`,
            t`This is hard...`,
        ];
        const container = document.getElementById("loader-funny-text");
        container.prepend(D2.Text("h1", texts[Math.floor(Math.random() * texts.length)]));
        [...container.children].forEach((child, index) => {
            child.style.setProperty("--offset", index);
        });
    }

    CreateSuggestion(medal, index) {
        let image;
        const button = D2.Div("medal-suggestion col-reset", () => {
            D2.Div("info", () => {
                image = D2.Image("", "/assets/medals/web/" + medal.Link);
                D2.Div("", () => {
                    D2.Text("h1", medal.Name);
                    D2.Text("h2", medal.Description);
                    D2.StyledText("h3", medal.InstructionsHtml());
                });
            });
            D2.StyledText("div", medal.SolutionHtml(), "medal__info-solution");
        });
        button.style.setProperty("--offset", index);
        button.addEventListener("click", () => {
            this.onSelect(medal);
        });

        image.addEventListener("load", () => {
            const { r, g, b } = getAverageRGB(image);
            const [hue, saturation] = rgbToHsl(r, g, b);
            button.style.setProperty("--hue", hue * 360);
            button.style.setProperty("--sat", saturation * 3);
        });
        return button;
    }
}
