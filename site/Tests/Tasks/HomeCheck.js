import { TestTask } from "tirian-testing";

const APPS = ["medals", "rankings", "badges", "profiles", "archive"];

export class HomeCheck extends TestTask {
    async Run() {
        await this.Go("/");
        await this.Sees("Welcome to Osekai!");
        for (const app of APPS) {
            const card = "[class~=panel-apps] a[href=\"/" + app + "\"]";
            await this.Sees(card + " h2");
            await this.ImageLoaded(card + " > img");
        }

        await this.Sees("[class~=saros-member]:has-text(\"Tanza\") >> text=\"Project Lead\"");
        await this.ImageLoaded("[class~=saros-member-avatar]");
        await this.Sees("[class~=translators]");
        await this.Sees("[class~=donator-card] >> text=/^£\\d/");
        await this.page.locator("[class~=donator-card]").first().hover();
        await this.Sees("[class~=donator-tooltip-row]");

        await this.Click("[class~=panel-apps] a[href=\"/badges\"]");
        await this.page.waitForURL("**/badges");
    }
}
