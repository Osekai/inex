import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

// something for the second user to reply to, returns the selector for it
export class NotificationComment extends TestTask {
    requires = [AccountLogin];

    async Run() {
        const comment = "[id=comments] .comment-outer:has-text(\"test notification\")";
        await this.Go("/medals/1");
        await this.Type("Leave a comment", "test notification");
        await this.Click("[id=comments] [test=send-comment]");
        await this.Sees(comment);
        return comment;
    }
}
