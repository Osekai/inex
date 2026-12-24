import { TestTask } from "tirian-testing";

export class RankingsNotFound extends TestTask {
    async Run() {
        // Go() would stop at the 404
        const response = await this.page.goto(this.run.url + "/rankings/nothing");
        if (response.status() !== 404) {
            throw new Error("the page answered " + response.status());
        }
        await this.Click("[class~=e404] a[href=\"/rankings\"]");
        await this.Sees("[id=rankings-home-panels] a");
    }
}
