import { RankingsTask } from "./RankingsTask.js";

// column is where what it's sorted by is
const RANKINGS = [
    { key: "pp", column: 3, stdev: "standard deviated pp", total: "total pp" },
    { key: "level", column: 3, stdev: "standard deviated level", total: "total level" },
    { key: "accuracy", column: 3, stdev: "standard deviated accuracy", total: "total accuracy" },
    { key: "playtime", column: 2, stdev: "playtime", total: "playtime" },
];

export class RankingsOptions extends RankingsTask {
    async SeesOption(ranking, option) {
        await this.Sees("[id=opt-type-" + option + "]:checked + label");
        const rows = await this.Rows();
        await this.Sees("[class~=ranking-table] th:nth-child(" + ranking.column + "):text-is(\"" + ranking[option] + "\")");
        await this.Sees("[class~=coltype-scoregraph] .gamemode-taiko");
        this.CheckOrder(rows);
        return rows;
    }

    async Run() {
        for (const ranking of RANKINGS) {
            await this.Go("/rankings/" + ranking.key);
            const stdev = await this.SeesOption(ranking, "stdev");

            await this.Click("Total");
            await this.SeesParam("type", "total");
            const total = await this.SeesOption(ranking, "total");
            // nothing else says which one it is there. the others can be the same, like 100% in every mode
            if (ranking.key === "playtime" && stdev[0].texts[0] === total[0].texts[0]) {
                throw new Error("total playtime is the same as the standard deviated one");
            }

            await this.Reload();
            this.CheckSame(total, await this.SeesOption(ranking, "total"));

            await this.Click("Standard Deviation");
            await this.SeesParam("type", null);
            this.CheckSame(stdev, await this.SeesOption(ranking, "stdev"));
        }
    }
}
