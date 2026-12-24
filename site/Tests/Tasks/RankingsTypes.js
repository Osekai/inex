import { RankingsTask } from "./RankingsTask.js";

export const TYPES = [
    { key: "medals_users", name: "Users", text: /^[\d,]+ medals?$/ },
    { key: "medals_rarity", name: "Rarity", text: /^[\d,]+$/ },
    { key: "pp", name: "PP", text: /^[\d,]+pp$/ },
    { key: "level", name: "Level", text: /^[\d,]+\.\d\d$/ },
    { key: "accuracy", name: "Accuracy", text: /^\d+(\.\d+)?$/ },
    { key: "replays", name: "Replays", text: /^[\d,]+ replays? watched$/ },
    { key: "mapsets", name: "Mapsets", text: /^[\d,]+ ranked maps?$/ },
    { key: "subscribers", name: "Subscribers", text: /^[\d,]+ subscribers?$/ },
    { key: "badges", name: "Badges", text: /^[\d,]+ badges?$/ },
    { key: "playtime", name: "Playtime", text: /^[\d,]+ hours?$/ },
];

export class RankingsTypes extends RankingsTask {
    async Run() {
        // the last one, so every click goes somewhere else
        await this.Go("/rankings/playtime");
        await this.Rows();

        for (const type of TYPES) {
            await this.Click("[page-button=" + type.key + "] >> text=\"" + type.name + "\"");
            await this.page.waitForURL("**/rankings/" + type.key + "**", { timeout: this.timeout });
            await this.Sees("[page-button=" + type.key + "].active");

            const rows = await this.Rows();
            if (type.key === "medals_rarity") {
                // how many have it is at the end, and this one goes from least to most
                for (const row of rows) {
                    row.texts = [row.texts.at(-1)];
                }
                for (let i = 0; i < rows.length; i++) {
                    if (rows[i].rank !== i + 1) {
                        throw new Error("#" + (i + 1) + " says it's #" + rows[i].rank);
                    }
                    if (i > 0 && this.Value(rows[i].texts[0]) < this.Value(rows[i - 1].texts[0])) {
                        throw new Error(rows[i].medal + " is rarer than " + rows[i - 1].medal + " but under it");
                    }
                }
            } else {
                this.CheckOrder(rows);
            }
            for (const row of rows) {
                if (!type.text.test(row.texts[0])) {
                    throw new Error(type.key + " has a row that says \"" + row.texts[0] + "\"");
                }
            }
        }
    }
}
