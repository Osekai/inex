import { TestTask } from "tirian-testing";
import { ProfileFavouriteMedalSet } from "./ProfileFavouriteMedalSet.js";

// the user needs at least two medals
export class ProfileFavouriteMedalChange extends TestTask {
    requires = [ProfileFavouriteMedalSet];

    async Run() {
        await this.Go("/profiles/" + this.user + "?page=medals");
        await this.Click("[class~=medal-favourite-edit]");

        await this.Type("Search your medals...", "no medal is called this");
        await this.Sees("No medals match that search");
        await this.Type("Search your medals...", "");

        const medal = "[class~=medal-picker-medal] >> nth=1";
        const id = await this.page.locator(medal).evaluate((node) => node.medalId);
        await this.Click(medal);
        await this.Click("Confirm");
        await this.Sees("[pr-el=medal-favourite] a[href=\"/medals/" + id + "\"]");

        await this.Reload();
        await this.Sees("[pr-el=medal-favourite] a[href=\"/medals/" + id + "\"]");
    }
}
