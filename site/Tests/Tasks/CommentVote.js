import { TestTask } from "tirian-testing";
import { CommentPost } from "./CommentPost.js";

export class CommentVote extends TestTask {
    requires = [CommentPost];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Click("[test=vote-comment]");
        await this.Sees("[test=vote-comment].active");

        await this.Reload();
        await this.Sees("[test=vote-comment].active");

        // and take it back
        await this.Click("[test=vote-comment]");
        await this.Reload();
        await this.Sees("[test=vote-comment]:not(.active)");
    }
}
