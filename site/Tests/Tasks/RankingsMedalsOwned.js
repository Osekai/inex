import { AccountLogin } from "./AccountLogin.js";
import { RankingsTask } from "./RankingsTask.js";

// the user needs at least one medal
export class RankingsMedalsOwned extends RankingsTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/rankings/medals_rarity");
        await this.Rows();
        // that one is for people who aren't logged in
        await this.DoesntSee("[class~=coltype-check] [data-lucide=info]");

        // from the back, that's where the ones everybody has are
        await this.Click("[link-id=ranking][primary] > div > div:last-child button");
        await this.Rows();
        const owned = this.page.locator(".ranking-table tr:has(.coltype-check [data-lucide=check]) .coltype-medal");
        while (await owned.count() === 0) {
            if (new URL(this.page.url()).searchParams.get("ranking") === "1") {
                throw new Error("they don't have any medals");
            }
            await this.Click("[link-id=ranking][primary] [aria-label=\"Previous page\"]");
            await this.Rows();
        }

        // the medal has to agree
        await owned.first().click({ timeout: this.timeout });
        await this.page.waitForURL("**/medals/**", { timeout: this.timeout });
        await this.Sees("[id=medal_name]:text-matches(\".\")");
        await this.Sees("[id=medal_obtained]");
    }
}
