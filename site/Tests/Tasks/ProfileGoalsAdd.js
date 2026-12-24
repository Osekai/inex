import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

// one of every type
const GOALS = [
    { type: "PP", value: "999", title: "Reach 999 PP" },
    { type: "Global Rank", value: "1", title: "Reach #1 Global Rank" },
    { type: "Country Rank", value: "1", title: "Reach #1 Country Rank" },
    { type: "Medals", value: "999", title: "Reach 999 Medals" },
    { type: "% Medals", value: "100", title: "Reach 100% of all Medals" },
    { type: "Level", value: "999", title: "Reach Level 999" },
    { type: "SS Count", value: "999", title: "Get 999 SS Ranks" },
    { type: "Ranked Score", value: "999", title: "Reach 999 Ranked Score" },
    { type: "Badges", value: "999", title: "Earn 999 Badges" },
];

export class ProfileGoalsAdd extends TestTask {
    requires = [AccountLogin];

    async Add(type, value) {
        await this.Click("[class~=goal-type-button] >> text=\"" + type + "\"");
        await this.Type("Target", value);
        await this.Click("[class~=goal-input] >> text=\"Add\"");
    }

    async Run() {
        await this.Go("/profiles/" + this.user);
        for (const goal of GOALS) {
            await this.Add(goal.type, goal.value);
            await this.Sees(goal.title);
        }

        // the same one twice
        await this.Add("Badges", "999");
        await this.Sees("You already have this goal");

        // badges don't have a mode, so the picker is off until it's on something else
        await this.Click("[class~=goal-type-button] >> text=\"Level\"");
        await this.Click("[class~=goal-input] .osekai-gamemode-taiko");
        await this.Add("Level", "998");
        await this.Sees("[class~=goal]:has-text(\"Reach Level 998\") .osekai-gamemode-taiko");

        await this.Reload();
        for (const goal of GOALS) {
            await this.Sees(goal.title);
        }
        await this.Sees("[class~=goal]:has-text(\"Reach Level 998\") .osekai-gamemode-taiko");
    }
}
