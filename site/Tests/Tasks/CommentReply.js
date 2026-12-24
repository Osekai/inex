import { TestTask } from "tirian-testing";
import { CommentPost } from "./CommentPost.js";

export class CommentReply extends TestTask {
    requires = [CommentPost];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Click("Reply");
        await this.Type("Leave a reply", "test reply");
        await this.Click("[test=send-reply]");
        await this.Sees("test reply");

        await this.Reload();
        await this.Click("1 Reply");
        await this.Sees("test reply");
    }
}
