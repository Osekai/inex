import { AccountLogin } from "./AccountLogin.js";
import { RankingsTask } from "./RankingsTask.js";

export class RankingsLoggedOut extends RankingsTask {
    undoes = [AccountLogin];

    async Run() {
        await this.page.context().clearCookies();
        await this.Go("/rankings/medals_rarity");
        await this.Rows();
        await this.Sees("[class~=coltype-check] [data-lucide=info]");
        await this.DoesntSee("[class~=coltype-check] :is([data-lucide=check], [data-lucide=x])");
    }
}
