import { RankingsTask } from "./RankingsTask.js";

// there's one above the table and one below, they're always on the same page
const TOP = "[link-id=ranking]:not([primary])";
const BOTTOM = "[link-id=ranking][primary]";

export class RankingsPages extends RankingsTask {
    async SeesPage(page) {
        await this.SeesParam("ranking", page);
        await this.Sees(TOP + " .selected button:text-is(\"" + page + "\")");
        await this.Sees(BOTTOM + " .selected button:text-is(\"" + page + "\")");
        return await this.Rows();
    }

    async Run() {
        await this.Go("/rankings/mapsets");
        const first = await this.SeesPage("1");

        await this.Click(TOP + " [aria-label=\"Next page\"]");
        const second = await this.SeesPage("2");

        // as if it's one long page
        const rows = [...first, ...second];
        this.CheckOrder(rows);
        if (new Set(rows.map((row) => row.id)).size !== rows.length) {
            throw new Error("somebody is in there twice");
        }
        for (let i = 1; i < rows.length; i++) {
            if (rows[i].texts[0] === rows[i - 1].texts[0] && rows[i].id < rows[i - 1].id) {
                throw new Error(rows[i].name + " and " + rows[i - 1].name + " have the same amount but aren't in id order");
            }
        }

        await this.Reload();
        this.CheckSame(second, await this.SeesPage("2"));

        await this.Click(BOTTOM + " button:text-is(\"3\")");
        const third = await this.SeesPage("3");
        this.CheckOrder([...rows, ...third]);

        await this.Click(BOTTOM + " [aria-label=\"Previous page\"]");
        this.CheckSame(second, await this.SeesPage("2"));

        // another option starts over
        await this.Click("Loved");
        await this.SeesParam("type", "loved");
        const loved = await this.SeesPage("1");
        this.CheckOrder(loved);
        for (const row of loved) {
            if (!/^[\d,]+ loved maps?$/.test(row.texts[0])) {
                throw new Error("loved has a row that says \"" + row.texts[0] + "\"");
            }
        }
    }
}
