import { TestTask } from "tirian-testing";

export class ProfileLeaderboard extends TestTask {
    async Run() {
        await this.Go("/profiles");
        await this.Sees("[pr-el=leaderboard] >> text=/\\dpp$/");
        await this.Click("[pr-el=leaderboard-mode] .osekai-gamemode-taiko");
        await this.Sees("[pr-el=leaderboard] >> text=/\\dpp$/");
        await this.Click("[leaderboard-type=medals]");
        await this.Sees("[pr-el=leaderboard] >> text=/\\d medals?$/");
    }
}
