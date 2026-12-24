import { TestTask } from "tirian-testing";
import { CommentPost } from "./CommentPost.js";
import { CommentRepliesSpam } from "./CommentRepliesSpam.js";
import { CommentReply } from "./CommentReply.js";
import { CommentVote } from "./CommentVote.js";

export class CommentDelete extends TestTask {
    requires = [CommentPost];
    undoes = [CommentPost, CommentReply, CommentRepliesSpam, CommentVote];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Click("[test=comment-menu]");
        await this.Click("Delete");
        // the button in the "are you sure"
        await this.Sees("Are you sure you want to delete this post?");
        await this.Click("Delete");
        await this.DoesntSee("test comment");

        await this.Reload();
        await this.DoesntSee("test comment");
    }
}
