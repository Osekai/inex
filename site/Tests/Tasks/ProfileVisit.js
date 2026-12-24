import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

// peppy's
export class ProfileVisit extends TestTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/profiles");
        await this.Type("Search for a user...", "peppy");
        await this.Click("[pr-el=search-results] a[href=\"/profiles/2\"]");
        await this.page.waitForURL("**/profiles/2**");
        await this.Sees("[pr-el=username] >> text=\"peppy\"");

        // none of this is for other people
        await this.DoesntSee("[pr-el=bio-edit]");
        await this.DoesntSee("[class~=goal-input]");
        await this.DoesntSee("[otab-button=banners]");

        await this.Go("/profiles");
        await this.Sees("[pr-el=recently-viewed] a[href=\"/profiles/2\"]");
    }
}
