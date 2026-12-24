import { TestTask } from "tirian-testing";
import { MedalsBeatmapAdd } from "./MedalsBeatmapAdd.js";

export class MedalsBeatmapVote extends TestTask {
    requires = [MedalsBeatmapAdd];

    async Run() {
        const vote = this.Result(MedalsBeatmapAdd) + " .vote-button";
        await this.Go("/medals/1");
        await this.Click(vote);
        await this.Sees(vote + ".active:text-is(\"1\")");

        await this.Reload();
        await this.Sees(vote + ".active:text-is(\"1\")");

        // and take it back
        await this.Click(vote);
        await this.Sees(vote + ":not(.active):text-is(\"0\")");
        await this.Reload();
        await this.Sees(vote + ":not(.active):text-is(\"0\")");
    }
}
