import { RankingsTask } from "./RankingsTask.js";

export class RankingsSearchID extends RankingsTask {
    async Run() {
        await this.Go("/rankings/medals_users");
        const user = (await this.Rows()).at(-1);

        await this.SearchBy("User ID");
        await this.Search(String(user.id));
        // just them, not everybody with those numbers in it
        this.CheckSame([user], await this.Rows());
    }
}
