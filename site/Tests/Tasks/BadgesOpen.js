import { TestTask } from "tirian-testing";

const TITLE = "osu! World Cup #1 Winning Team";

export class BadgesOpen extends TestTask {
    async SeesBadge() {
        await this.Sees("[id=badge-sidebar].open [id=badge-description] >> text=\"" + TITLE + "\"");
        await this.Sees("[id=badge-name-real] >> text=\"owc2011.png\"");
        await this.ImageLoaded("[id=badge-img]");
        await this.ImageLoaded("[id=badge-img-1x]");
        await this.ImageLoaded("[id=badge-users-list] img");

        const users = await this.page.locator("[id=badge-users]").innerText();
        const count = await this.page.locator("[id=badge-users-list] .badge__user").count();
        if (count === 0 || parseInt(users) !== count) {
            throw new Error("it says " + users + " users and the list has " + count);
        }
    }

    async Run() {
        await this.Go("/badges");
        await this.Type("Search Badges", "owc2011");
        await this.Click("[class~=badges__badge] >> text=\"" + TITLE + "\"");
        await this.page.waitForURL("**/badges/owc2011");
        await this.Sees("[class~=badges__badge].active");
        await this.SeesBadge();

        await this.Reload();
        await this.SeesBadge();
        // for the embed
        const title = await this.page.title();
        if (!title.includes(TITLE)) {
            throw new Error("the page's title is " + title);
        }
    }
}
