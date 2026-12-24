import { TestFlow } from "tirian-testing";
import { HomeBackground } from "../Tasks/HomeBackground.js";
import { HomeCheck } from "../Tasks/HomeCheck.js";
import { HomeDiscordLinks } from "../Tasks/HomeDiscordLinks.js";

export class Home extends TestFlow {
    async Run() {
        await this.Do(HomeCheck);
        await this.Do(HomeBackground);
        await this.Do(HomeDiscordLinks);
    }
}
