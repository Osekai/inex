import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

// on their own profile, it's empty after scrubbing
export class CommentPost extends TestTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Type("Leave a comment", "test comment");
        await this.Click("[test=send-comment]");
        await this.Sees("test comment");

        await this.Reload();
        await this.Sees("test comment");
    }
}
