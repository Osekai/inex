import { RankingsTask } from "./RankingsTask.js";

export class RankingsSearchEmpty extends RankingsTask {
    async Run() {
        await this.Go("/rankings/pp");
        const rows = await this.Rows();

        await this.Search("no user is called this");
        await this.Sees("No results found");
        await this.DoesntSee("[link-id=ranking]");

        await this.Reload();
        await this.Sees("No results found");
        await this.DoesntSee("[link-id=ranking]");

        await this.Search("");
        this.CheckSame(rows, await this.Rows());
        await this.Sees("[link-id=ranking]");
    }
}
