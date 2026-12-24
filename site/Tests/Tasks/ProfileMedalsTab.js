import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

// the user can't have every medal
export class ProfileMedalsTab extends TestTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Click("[class~=tabs] >> text=\"Medals\"");
        await this.ImageLoaded("[pr-el=medals-club-badge]");
        await this.Sees("[class~=medals-rarest-item]");
        await this.Sees("[class~=medal-history-year]");

        await this.Click("Show Packs");
        await this.HasValue("Show Packs", true);
        await this.Sees("[class~=medals-rarest-item]");

        await this.Click("[id=unachieved-sort] >> text=\"Category\"");
        await this.Click("Rarest first");
        await this.Sees("[class~=medals-unachieved-row]");
    }
}
