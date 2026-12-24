import { RankingsTask } from "./RankingsTask.js";

export class RankingsSearchUser extends RankingsTask {
    async Run() {
        await this.Go("/rankings/pp");
        // not the first one, everybody would be #1 if searching counted again
        const user = (await this.Rows()).at(-1);

        await this.Search(user.name);
        const rows = await this.Rows();
        for (const row of rows) {
            if (!row.name.toLowerCase().includes(user.name.toLowerCase())) {
                throw new Error("searching for " + user.name + " found " + row.name);
            }
        }
        const found = rows.find((row) => row.id === user.id);
        if (found === undefined) {
            throw new Error("searching for " + user.name + " didn't find them");
        }
        this.CheckSame(user, found);

        await this.Reload();
        await this.HasValue("Search", user.name);
        this.CheckSame(rows, await this.Rows());
    }
}
