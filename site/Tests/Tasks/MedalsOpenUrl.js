import { TestTask } from "tirian-testing";

export class MedalsOpenUrl extends TestTask {
    async Run() {
        // old links have ids or _ for spaces
        for (const name of ["500%20Combo", "500_Combo", "1"]) {
            await this.Go("/medals/" + name);
            await this.page.waitForURL("**/medals/500%20Combo");
            await this.Sees("[id=medal_name] >> text=\"500 Combo\"");
            await this.Sees("[test=medal-1].active");
        }

        await this.Reload();
        await this.Sees("[id=medal_name] >> text=\"500 Combo\"");

        // one that doesn't exist is just the homepage
        await this.Go("/medals/not-a-medal");
        await this.Sees("Our recommendations for you");
        await this.DoesntSee("[id=medal_name]");
    }
}
