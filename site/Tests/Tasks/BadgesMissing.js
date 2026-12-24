import { TestTask } from "tirian-testing";

export class BadgesMissing extends TestTask {
    async Run() {
        await this.Go("/badges/this_badge_doesnt_exist");
        await this.Sees("[id=grid].loaded");
        await this.DoesntSee("[id=badge-sidebar].open");

        // the others still open
        await this.Click("[class~=badges__badge] >> nth=0");
        await this.Sees("[id=badge-sidebar].open");
        await this.DoesntSee("[id=badge-description] >> text=\"Name\"");
    }
}
