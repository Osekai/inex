import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

// the user needs at least one medal
export class ProfileFavouriteMedalSet extends TestTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/profiles/" + this.user + "?page=medals");
        await this.Click("Pick a favourite medal");

        const medal = "[class~=medal-picker-medal] >> nth=0";
        const id = await this.page.locator(medal).evaluate((node) => node.medalId);
        await this.Click(medal);
        await this.Click("Confirm");
        await this.Sees("[pr-el=medal-favourite] a[href=\"/medals/" + id + "\"]");

        await this.Reload();
        await this.Sees("[pr-el=medal-favourite] a[href=\"/medals/" + id + "\"]");
    }
}
