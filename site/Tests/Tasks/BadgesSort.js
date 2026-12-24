import { TestTask } from "tirian-testing";

const FIRST = "[class~=badges__badge] >> nth=0";

export class BadgesSort extends TestTask {
    async SortBy(from, to) {
        await this.Click("[id=sort-dropdown] >> text=\"" + from + "\"");
        await this.Click("[class~=jsdropdown-open] >> text=\"" + to + "\"");
        await this.Sees("[id=sort-dropdown] >> text=\"" + to + "\"");
    }

    // names aren't in the grid, only in the url
    async FirstName() {
        await this.Click(FIRST);
        await this.Sees("[id=badge-sidebar].open");
        const name = decodeURIComponent(new URL(this.page.url()).pathname.split("/")[2]);
        await this.Click("[id=close-sidebar]");
        await this.DoesntSee("[id=badge-sidebar].open");
        return name;
    }

    async CheckPlayers(dir) {
        const texts = await this.page.locator("[class~=badges__badge] h3:nth-child(2)").allTextContents();
        const counts = texts.map((text) => parseInt(text.match(/\d+/)[0]));
        const sorted = counts.toSorted((a, b) => {
            if (dir === "asc") {
                return a - b;
            }
            return b - a;
        });
        if (counts.length < 2 || counts.join() !== sorted.join()) {
            throw new Error("player counts aren't sorted " + dir + ": " + counts.join(", "));
        }
    }

    async Run() {
        await this.Go("/badges");
        await this.Sees("[id=grid].loaded");
        await this.Click("[id=ascend-button]");
        await this.page.waitForURL("**/badges?dir=asc");
        await this.Sees(FIRST + " >> text=/^first awarded .*2013/");

        await this.SortBy("Date Achieved", "Name");
        await this.page.waitForURL("**/badges?sort=name");
        const first = await this.FirstName();
        await this.Click("[id=ascend-button]");
        const last = await this.FirstName();
        if (first.localeCompare(last) >= 0) {
            throw new Error("A to Z starts with " + first + " and Z to A with " + last);
        }

        await this.SortBy("Name", "Player Count");
        await this.page.waitForURL("**/badges?sort=player_count");
        await this.CheckPlayers("desc");
        await this.Click("[id=ascend-button]");
        await this.page.waitForURL("**/badges?sort=player_count&dir=asc");
        await this.CheckPlayers("asc");

        await this.Reload();
        await this.Sees("[id=grid].loaded");
        await this.Sees("[id=sort-dropdown] >> text=\"Player Count\"");
        await this.CheckPlayers("asc");
    }
}
