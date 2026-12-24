import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

// the user needs at least 60 medals, and to be in the rankings
export class MedalsSuggestions extends TestTask {
    requires = [AccountLogin];
    // compares them with everyone who has about the same medals
    timeout = 30000;

    async Run() {
        await this.Go("/medals");
        const suggestion = "[class~=medal-suggestion]:not(.placeholder) .info h1 >> nth=0";
        await this.Sees(suggestion);
        const name = await this.page.locator(suggestion).innerText();
        await this.Click(suggestion);
        await this.Sees("[id=medal_name] >> text=" + JSON.stringify(name));
    }
}
