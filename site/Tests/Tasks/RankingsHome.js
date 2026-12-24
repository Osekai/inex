import { RankingsTask } from "./RankingsTask.js";
import { TYPES } from "./RankingsTypes.js";

export class RankingsHome extends RankingsTask {
    async Run() {
        await this.Go("/rankings");
        for (const type of TYPES) {
            await this.Sees("[id=rankings-home-panels] a[href=\"/rankings/" + type.key + "\"] >> text=\"" + type.name + "\"");
        }

        await this.Click("[id=rankings-home-panels] a[href=\"/rankings/badges\"]");
        await this.page.waitForURL("**/rankings/badges**", { timeout: this.timeout });
        await this.Sees("[page-button=badges].active");
        await this.Rows();
    }
}
