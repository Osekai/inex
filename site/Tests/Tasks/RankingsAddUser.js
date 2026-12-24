import { RankingsTask } from "./RankingsTask.js";

// only what doesn't work, somebody who's added can't be taken out again
export class RankingsAddUser extends RankingsTask {
    async Run() {
        await this.Go("/rankings/pp");
        const rows = await this.Rows();

        await this.Go("/rankings");
        await this.Type("[id=add_userid]", "no user is called this");
        await this.Click("[id=add_addbutton]");
        await this.Sees("User not found");

        await this.Type("[id=add_userid]", String(rows[0].id));
        await this.Click("[id=add_addbutton]");
        await this.Sees("User already exists");
    }
}
