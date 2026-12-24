import { t } from "@lingui/core/macro";
import { D2, DoRequest, PageData } from "tirian";
import { Polling, UTCify } from "tirian/utils";
import { CurrentUser } from "../Utils/User.js";

class Process {
    polling;

    elements = {};
    constructor(ui) {
        const user = CurrentUser();
        const button = document.getElementById("process-state-button");

        this.elements['outer'] = D2.Div("process-state-outer", () => {
            this.elements['user'] = D2.Div("process-state-user", () => {
                this.elements['avatar'] = D2.Image("avatar", "https://a.ppy.sh/" + user.id);
                this.elements['username'] = D2.Text("h1", user.username);
                this.elements['text-last'] = D2.Text("small", t`Last processed`);
            });
            this.elements['next'] = D2.Div("process-state-next", () => {
                this.elements['ring'] = D2.Div("process-state-ring");
                this.elements['texts'] = D2.Div("process-state-texts", () => {
                    this.elements['text-header'] = D2.Text("h1", t`You're not in the queue.`);
                    this.elements['text-best'] = D2.Text("h2", ":(");
                    this.elements['text-worse'] = D2.Text("small");
                });
            });
            D2.Div("info", () => {
                D2.Icon("info");
                D2.Text("p", t`We slowly refresh everyone's osu! data, prioritizing top players first. This shows when yours is next. Changes can take a few hours to appear.`);
            });
        });
        ui.appendChild(this.elements['outer']);

        const polling = new Polling(60, async () => {
            const state = await DoRequest("GET", PageData("scripts-api-url") + "queue/user/" + user.id, null, { toast: false });
            // not tracked, keeps the "not in the queue" text
            if (!state.success) {
                button.style.setProperty("--progress", "0%");
                this.elements['ring'].style.setProperty("--progress", "0%");
                return;
            }
            const start = UTCify(state.data.lastProcessed).getTime();
            const end = UTCify(state.data.estimatedNext).getTime();

            let percent = Math.min(Math.max((Date.now() - start) / (end - start) * 100, 0), 100);
            if (percent > 99) percent = 99;
            if (percent < 1) percent = 1;
            button.style.setProperty("--progress", Math.round(percent) + "%");

            this.elements['ring'].style.setProperty("--progress", Math.round(percent) + "%");
            const position = state.data.position;
            this.elements['text-header'].innerText = t`You're #${position} in the queue.`;

            D2.FillTagged(this.elements['text-best'], t`Best case you'll be processed <0/>`, [
                D2.Text("span", D2.TimeRelative(UTCify(state.data.estimatedNext), { mode: "approx" }))
            ]);
            D2.FillTagged(this.elements['text-worse'], t`Worst case you'll be processed <0/>`, [
                D2.Text("span", D2.TimeRelative(UTCify(state.data.due), { mode: "approx" }))
            ]);

            D2.FillTagged(this.elements['text-last'], t`Last processed <0/>`, [
                D2.Text("span", D2.TimeRelative(UTCify(state.data.lastProcessed)))
            ]);
        });

        this.polling = polling;

        button.addEventListener("click", () => {
            polling.forceRun();
        });
    }
}

export function InitProcess() {
    const ui = document.getElementById("process-state-ui");
    // only there when logged in
    if (ui === null) {
        return;
    }
    new Process(ui);
}
