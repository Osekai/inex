import { RankingsTask } from "./RankingsTask.js";

export class RankingsOpenMedal extends RankingsTask {
    async Run() {
        await this.Go("/rankings/medals_rarity");
        const medal = (await this.Rows()).at(-1);

        await this.Click("[class~=ranking-table] tbody tr:last-child .coltype-medal");
        await this.page.waitForURL("**/medals/**", { timeout: this.timeout });
        await this.Sees("[id=medal_name]:text-is(" + JSON.stringify(medal.medal) + ")");
    }
}
