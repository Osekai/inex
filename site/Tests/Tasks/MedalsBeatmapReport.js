import { TestTask } from "tirian-testing";
import { MedalsBeatmapAdd } from "./MedalsBeatmapAdd.js";

export class MedalsBeatmapReport extends TestTask {
    requires = [MedalsBeatmapAdd];

    async Run() {
        await this.Go("/medals/1");
        await this.Click(this.Result(MedalsBeatmapAdd) + " .bottom div.square");
        await this.Click("[class~=beatmap-dropdown].jsdropdown-open >> text=\"Report\"");
        await this.Sees("Report DISCO PRINCE");

        // nothing to send yet
        await this.Sees("[class~=basic-modal-input] .cta.disabled");
        await this.Type("[class~=basic-modal-input] textarea", "test report");
        await this.Click("[class~=basic-modal-input] >> text=\"Send\"");
        await this.Sees("Thanks for the report!");
        await this.DoesntSee("Report DISCO PRINCE");
    }
}
