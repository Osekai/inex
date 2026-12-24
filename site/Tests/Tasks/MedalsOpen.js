import { TestTask } from "tirian-testing";

export class MedalsOpen extends TestTask {
    async Run() {
        await this.Go("/medals");
        await this.Sees("Our recommendations for you");

        await this.Click("[test=medal-1]");
        await this.page.waitForURL("**/medals/500%20Combo");
        await this.Sees("[id=medal_name] >> text=\"500 Combo\"");
        await this.Sees("[test=medal-1].active");
        await this.DoesntSee("Our recommendations for you");

        await this.Click("[test=medal-3]");
        await this.page.waitForURL("**/medals/750%20Combo");
        await this.Sees("[id=medal_name] >> text=\"750 Combo\"");
        await this.Sees("[test=medal-1]:not(.active)");

        await this.page.goBack();
        await this.Sees("[id=medal_name] >> text=\"500 Combo\"");
        await this.page.goBack();
        await this.Sees("Our recommendations for you");
        await this.DoesntSee("[id=medal_name]");
    }
}
