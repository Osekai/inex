import { RankingsTask } from "./RankingsTask.js";

export class RankingsOpenProfile extends RankingsTask {
    async Run() {
        await this.Go("/rankings/pp");
        const user = (await this.Rows())[0];

        // profiles open in a new tab
        const [profile] = await Promise.all([
            this.page.waitForEvent("popup", { timeout: this.timeout }),
            this.Click("[class~=ranking-table] tbody tr:first-child .coltype-user"),
        ]);
        await profile.waitForURL("**/profiles/" + user.id + "**", { timeout: this.timeout });
        // it says USERNAME until it's loaded
        await profile.locator("[pr-el=username]:not(:text-is(\"USERNAME\"))").waitFor({ timeout: this.timeout });
        await profile.close();
    }
}
