import { RankingsTask } from "./RankingsTask.js";

export class RankingsSearchCountry extends RankingsTask {
    async Run() {
        await this.Go("/rankings/pp");
        await this.Rows();
        await this.SearchBy("Country");
        await this.SeesParam("col", "Country");

        // the code works, and so does the name
        await this.Search("JP");
        const rows = await this.Rows();
        for (let i = 0; i < rows.length; i++) {
            if (!rows[i].flag.endsWith("/jp.svg")) {
                throw new Error(rows[i].name + " isn't from Japan");
            }
            if (i > 0 && rows[i].rank <= rows[i - 1].rank) {
                throw new Error("#" + rows[i].rank + " is under #" + rows[i - 1].rank);
            }
        }
        await this.Search("Japan");
        this.CheckSame(rows, await this.Rows());

        await this.Reload();
        await this.HasValue("Search", "Japan");
        await this.Sees("[id=searchtype-dropdown] button:text-is(\"Country\")");
        this.CheckSame(rows, await this.Rows());
    }
}
