import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

const URL = "https://osu.ppy.sh/beatmapsets/1";
const LINK = "[class~=comment] .content a[href=\"" + URL + "\"]";

export class CommentLink extends TestTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Type("Leave a comment", "test link " + URL + " test");
        await this.Click("[test=send-comment]");
        await this.Sees(LINK);

        await this.Reload();
        await this.Sees(LINK);
        // and nothing around it
        const text = await this.page.locator(LINK).innerText();
        if (text !== URL) {
            throw new Error("the link is " + text);
        }
    }
}
