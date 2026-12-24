import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

export class ProfileGamemode extends TestTask {
    requires = [AccountLogin];

    async Run() {
        // starts on another one, clicking the mode it's already on does nothing
        await this.Go("/profiles/" + this.user + "/osu");
        await this.Click("[pr-el=gamemode-selector] .osekai-gamemode-taiko");
        await this.page.waitForURL("**/profiles/" + this.user + "/taiko");
        await this.Sees("[pr-el=gamemode-icon].osekai-gamemode-taiko");
    }
}
