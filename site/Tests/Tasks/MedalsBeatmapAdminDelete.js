import { TestTask } from "tirian-testing";
import { AccountAdmin } from "./AccountAdmin.js";
import { MedalsBeatmapAdd } from "./MedalsBeatmapAdd.js";
import { MedalsBeatmapReport } from "./MedalsBeatmapReport.js";
import { MedalsBeatmapVote } from "./MedalsBeatmapVote.js";
import { MedalsBeatmapWrong } from "./MedalsBeatmapWrong.js";

// it's for other people's, but those are real
export class MedalsBeatmapAdminDelete extends TestTask {
    requires = [AccountAdmin, MedalsBeatmapAdd];
    undoes = [MedalsBeatmapAdd, MedalsBeatmapReport, MedalsBeatmapVote, MedalsBeatmapWrong];

    async Run() {
        const beatmap = this.Result(MedalsBeatmapAdd);
        await this.Go("/medals/1");
        await this.Click(beatmap + " .bottom div.square");
        await this.Click("[class~=beatmap-dropdown].jsdropdown-open >> text=\"AdminDelete\"");
        await this.Click("[class~=basic-modal] >> text=\"Delete\"");
        await this.DoesntSee(beatmap);

        await this.Reload();
        await this.Sees("[id=medal_beatmaps] .beatmap");
        await this.DoesntSee(beatmap);
    }
}
