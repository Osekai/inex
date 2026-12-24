import { TestTask } from "tirian-testing";
import { ProfileGoalsAdd } from "./ProfileGoalsAdd.js";

export class ProfileGoalDelete extends TestTask {
    requires = [ProfileGoalsAdd];
    undoes = [ProfileGoalsAdd];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Click("[class~=goal]:has-text(\"Reach Level 999\") .goal-delete");
        await this.Click("[class~=basic-modal] >> text=\"Delete\"");
        await this.DoesntSee("Reach Level 999");

        await this.Reload();
        // the others are still there
        await this.Sees("Reach Level 998");
        await this.DoesntSee("Reach Level 999");
    }
}
