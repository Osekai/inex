import "../../css/views/home_saros.css";
import * as UnicornStudio from '../external/unicornStudio.umd.js'
import lottie from "lottie-web";
import tippy from "tippy.js";
import {D2} from "../utils/d2";

var conf = {
    elementId: "unicorn-holder",
    fps: 60,
    scale: 1,
    dpi: 1,
    filePath: "/public/inex-saros.json",
    fixed: true
};
if (window.innerWidth < 600) {
    conf.scale = 0.8;
}

window.addEventListener("load", () => {
    UnicornStudio.addScene(conf)
        .then((scene) => {
            scene.paused = true;
            setTimeout(() => {
                // tiny delay to let the site init properly
                document.body.classList.add("saros-loaded");
                scene.paused = false;
            }, 50);
        })
        .catch((err) => {
            console.error(err);
            document.body.classList.add("saros-loaded");
            document.body.classList.add("saros-loaded-fail");
        });
})

// donation history on the donator cards, one row per donation
for (let card of document.querySelectorAll(".donator-card[data-donations]")) {
    let donations = JSON.parse(card.getAttribute("data-donations"));
    let content = D2.Div("donator-tooltip", () => {
        for (let donation of donations) {
            D2.Div("donator-tooltip-row", () => {
                D2.Div("top", () => {
                    D2.Text("span", D2.TimeFull(donation.Date, {style: "short"}), "date");
                    D2.Text("span", "£" + donation.Amount.toFixed(2), "amount");
                });
                if (donation.Note != null) {
                    D2.Text("span", donation.Note, "note");
                }
            });
        }
    });
    tippy(card, {content: content});
}
