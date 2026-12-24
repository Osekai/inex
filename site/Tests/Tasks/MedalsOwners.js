import { TestTask } from "tirian-testing";

const LIST = "[extra-info-panel=users] .inner";
const COLLAPSE = "[extra-info-panel=users] [selector=collapse]";

export class MedalsOwners extends TestTask {
    async Run() {
        await this.Go("/medals/1");
        await this.Sees("[id=medal_name] >> text=\"500 Combo\"");
        await this.DoesntSee(LIST);
        await this.Click(COLLAPSE);
        await this.Sees(LIST);

        // 100 at a time
        await this.Sees("[id=medal_users_list] .medal-owner >> nth=99");
        await this.DoesntSee("[id=medal_users_list] .medal-owner >> nth=100");
        await this.Click("[id=medal_users_list] >> text=\"Load More\"");
        await this.Sees("[id=medal_users_list] .medal-owner >> nth=100");

        await this.Reload();
        await this.Sees(LIST);
        await this.Click(COLLAPSE);
        await this.DoesntSee(LIST);
    }
}
