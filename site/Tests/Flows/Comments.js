import { TestFlow } from "tirian-testing";
import { AccountLogin } from "../Tasks/AccountLogin.js";
import { CommentDelete } from "../Tasks/CommentDelete.js";
import { CommentLink } from "../Tasks/CommentLink.js";
import { CommentPost } from "../Tasks/CommentPost.js";
import { CommentRepliesSpam } from "../Tasks/CommentRepliesSpam.js";
import { CommentReply } from "../Tasks/CommentReply.js";
import { CommentVote } from "../Tasks/CommentVote.js";

export class Comments extends TestFlow {
    requires = [AccountLogin];

    async Run() {
        await this.Do(CommentPost);
        await this.Do(CommentVote);
        await this.Do(CommentReply);
        await this.Do(CommentRepliesSpam);
        await this.Do(CommentDelete);
        await this.Do(CommentLink);
    }
}
