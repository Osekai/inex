import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";
import { NotificationComment } from "./NotificationComment.js";

// done by the second user, see NotificationOpen
export class NotificationReply extends TestTask {
    requires = [AccountLogin];

    async Run() {
        const comment = this.Result(NotificationComment, { as: 1 });
        await this.Go("/medals/1");
        await this.Click(comment + " .comment-toolbar >> text=\"Reply\"");
        await this.Type("Leave a reply", "test reply");
        await this.Click("[test=send-reply]");
        await this.Sees(comment + " .comment-reply >> text=\"test reply\"");
        return true;
    }
}
