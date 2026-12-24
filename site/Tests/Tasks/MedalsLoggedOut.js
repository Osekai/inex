import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

export class MedalsLoggedOut extends TestTask {
    undoes = [AccountLogin];

    async Run() {
        await this.page.context().clearCookies();
        await this.Go("/medals");
        await this.Sees("Log in to get medal recommendations!");
        await this.Sees("[id=recommendations-grid] a[href=\"/login\"]");
        await this.Sees("[id=filter-button].disabled");

        await this.Go("/medals/1");
        await this.Sees("[id=medal_beatmaps] .vote-button.disabled");
        await this.Sees("[id=medal_beatmaps_add].disabled");
        await this.DoesntSee("[id=medal-edit-button]");
    }
}
