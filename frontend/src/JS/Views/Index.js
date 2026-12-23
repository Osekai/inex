import { D2, View } from "tirian";
import tippy from "tippy.js";
import "../../Css/Views/Home.css";

export default class Home extends View {
    async init() {
        this.DonationHistory();

        // the page script can start before or after everything has loaded
        if (document.readyState === "complete") {
            this.StartScene();
        } else {
            window.addEventListener("load", () => {
                this.StartScene();
            }, { signal: this.signal });
        }
    }

    StartScene() {
        const conf = {
            elementId: "unicorn-holder",
            fps: 60,
            scale: 1,
            dpi: 1,
            filePath: "/inex-saros.json",
            fixed: true
        };
        if (window.innerWidth < 600) {
            conf.scale = 0.8;
        }

        // the view loads it with its own script tag
        if (window.UnicornStudio === undefined) {
            this.SceneFailed("unicorn studio didn't load");
            return;
        }

        window.UnicornStudio.addScene(conf)
            .then((scene) => {
                scene.paused = true;
                setTimeout(() => {
                    // tiny delay to let the site init properly
                    document.body.classList.add("saros-loaded");
                    scene.paused = false;
                }, 50);
            })
            .catch((err) => {
                this.SceneFailed(err);
            });
    }

    SceneFailed(err) {
        console.error(err);
        document.body.classList.add("saros-loaded");
        document.body.classList.add("saros-loaded-fail");
    }

    // donation history on the donator cards, one row per donation
    DonationHistory() {
        for (const card of document.querySelectorAll(".donator-card[data-donations]")) {
            const donations = JSON.parse(card.getAttribute("data-donations"));
            const content = D2.Div("donator-tooltip", () => {
                for (const donation of donations) {
                    D2.Div("donator-tooltip-row", () => {
                        D2.Div("top", () => {
                            D2.Text("span", D2.TimeFull(donation.Date, { style: "short" }), "date");
                            D2.Text("span", "£" + donation.Amount.toFixed(2), "amount");
                        });
                        if (donation.Note != null) {
                            D2.Text("span", donation.Note, "note");
                        }
                    });
                }
            });
            tippy(card, { content: content });
        }
    }
}
