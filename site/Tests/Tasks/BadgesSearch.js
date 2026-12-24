import { TestTask } from "tirian-testing";

const BADGE = "[class~=badges__badge]";

export class BadgesSearch extends TestTask {
    async SeesOnly(title) {
        await this.Sees(BADGE + " >> text=\"" + title + "\"");
        const count = await this.page.locator(BADGE).count();
        if (count !== 1) {
            throw new Error("there are " + count + " badges and not only " + title);
        }
    }

    async Run() {
        await this.Go("/badges");
        await this.Sees(BADGE);

        // its name isn't on the badge itself
        await this.Type("Search Badges", "owc2011");
        await this.SeesOnly("osu! World Cup #1 Winning Team");
        await this.ImageLoaded(BADGE + " img");

        await this.Type("Search Badges", "elite MAPPER 2011");
        await this.SeesOnly("Elite Mapper 2011");

        await this.Type("Search Badges", "no badge is called this");
        await this.DoesntSee(BADGE);

        await this.Type("Search Badges", "");
        await this.Sees(BADGE + " >> nth=1");
    }
}
