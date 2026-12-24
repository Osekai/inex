import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

// the user needs at least one medal
export class ProfileGoalComplete extends TestTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Click("[class~=goal-type-button] >> text=\"Medals\"");
        await this.Type("Target", "1");
        await this.Click("[class~=goal-input] >> text=\"Add\"");
        await this.Sees("[class~=goal].complete:has-text(\"Reach 1 Medals\")");

        await this.Reload();
        await this.Sees("[class~=goal].complete:has-text(\"Reach 1 Medals\")");
    }
}
