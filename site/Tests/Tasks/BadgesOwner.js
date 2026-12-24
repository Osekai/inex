import { TestTask } from "tirian-testing";

export class BadgesOwner extends TestTask {
    async Run() {
        await this.Go("/badges/owc2011");
        // opens in a new tab, js adds that a moment later
        const owner = "[id=badge-users-list] .badge__user[target=_blank] >> nth=0";
        await this.Sees(owner);
        const [profile] = await Promise.all([
            this.page.waitForEvent("popup"),
            this.Click(owner),
        ]);
        try {
            const path = await this.page.locator(owner).getAttribute("href");
            await profile.waitForURL("**" + path + "**");
            // USERNAME until it's loaded
            await profile.locator("[pr-el=username]:not(:text-is(\"USERNAME\"))").waitFor();
        } finally {
            await profile.close();
        }
    }
}
