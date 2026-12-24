import { RankingsTask } from "./RankingsTask.js";

export class RankingsSearchMedal extends RankingsTask {
    CheckMedals(rows, medal) {
        for (const row of rows) {
            if (!row.medal.toLowerCase().includes(medal.toLowerCase())) {
                throw new Error("searching for " + medal + " found " + row.medal);
            }
        }
    }

    async Run() {
        await this.Go("/rankings/medals_rarity");
        const medal = (await this.Rows()).at(-1);
        await this.Search(medal.medal);
        const medals = await this.Rows();
        this.CheckMedals(medals, medal.medal);
        this.CheckSame(medal, medals.find((row) => row.medal === medal.medal));

        // everybody whose rarest one it is
        await this.Go("/rankings/medals_users");
        const user = (await this.Rows())[0];
        await this.SearchBy("Rarest Medal");
        await this.Search(user.medal);
        const users = await this.Rows();
        this.CheckMedals(users, user.medal);
        this.CheckSame(user, users[0]);
    }
}
