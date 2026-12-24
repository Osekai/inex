import { TestTask } from "tirian-testing";
import { CommentReply } from "./CommentReply.js";

// clicking it a few times before the replies are there used to add them more than once
export class CommentRepliesSpam extends TestTask {
    requires = [CommentReply];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Sees("1 Reply");
        await this.page.locator("[class~=view-replies]").evaluate((node) => {
            for (let i = 0; i < 5; i++) {
                node.click();
            }
        });
        await this.Sees("test reply");

        await this.person.Settle(this.timeout);
        await this.Sees("test reply");
        const count = await this.page.locator("[class~=comment-reply]").count();
        if (count !== 1) {
            throw new Error("the reply is there " + count + " times");
        }
    }
}
