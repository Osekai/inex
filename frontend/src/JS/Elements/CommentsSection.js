import { plural, t } from "@lingui/core/macro";
import bbCodeParser from "js-bbcode-parser";
import { D2, DoRequest, HasPermission } from "tirian";
import { Dropdown, UpdateAutosize } from "tirian/ui";
import { SanitizeHTML, Timings, UTCify } from "tirian/utils";
import { DeleteModal } from "../UI/DeleteModal.js";
import { ReportOverlay } from "../UI/ReportOverlay.js";
import { RoleBadge } from "../UI/RoleBadge.js";
import { InitVoteButton } from "../UI/VoteButton.js";
import { GetClub } from "../Utils/Clubs.js";
import { LinkUrls } from "../Utils/Links.js";
import { CurrentUser } from "../Utils/User.js";
import "../../Css/Elements/CommentsSection.css";

// <comments-section section="Medals_Data" ref="1">, LoadComments(ref) or the autoload attribute fills it.
// sort-button is the id of an element that switches the order
class CommentsSection extends HTMLElement {
    section = "";
    ref = "";
    data = [];
    list = null;
    sortButton = null;
    // the reply box that's open, there's only one at a time
    openReply = null;

    sortType = "upvotes";
    sortTypes = {
        upvotes: { name: t`Upvotes`, icon: "thumbs-up", order: (a, b) => b.VoteCount - a.VoteCount },
        replies: { name: t`Replies`, icon: "message-square-reply", order: (a, b) => b.Replies - a.Replies },
        date: { name: t`Date Posted`, icon: "calendar", order: (a, b) => UTCify(b.Date) - UTCify(a.Date) },
    };

    connectedCallback() {
        // moving it on the page runs this again
        if (this.list !== null) {
            return;
        }
        this.section = this.getAttribute("section");
        this.ref = this.getAttribute("ref");

        if (CurrentUser() !== null) {
            this.appendChild(this.CreateInput(t`Leave a comment`, null, (comment) => {
                this.data.push(comment);
                this.list.prepend(this.CreateComment(comment));
            }));
        }
        this.list = D2.Div();
        this.appendChild(this.list);

        // the ones in medal solutions don't have it
        this.sortButton = document.getElementById(this.getAttribute("sort-button"));
        if (this.sortButton !== null) {
            this.ShowSortType();
            this.sortButton.addEventListener("click", () => {
                const types = Object.keys(this.sortTypes);
                this.sortType = types[(types.indexOf(this.sortType) + 1) % types.length];
                this.ShowSortType();
                this.ShowComments();
            });
        }

        if (this.hasAttribute("autoload")) {
            this.LoadComments(this.ref);
        }
    }

    async LoadComments(ref) {
        this.ref = String(ref);
        this.list.replaceChildren(D2.Loader(false));

        const resp = await DoRequest("POST", `/api/comments/${this.section}/${ref}/get`);
        // another one was opened in the meantime
        if (this.ref !== String(ref)) {
            return;
        }
        this.data = [];
        if (resp.success) {
            this.data = resp.content;
        }
        this.ShowComments();
    }

    ShowSortType() {
        const type = this.sortTypes[this.sortType];
        const sortName = type.name;
        D2.FillTagged(this.sortButton, t`sort by <0>${sortName}</0>`, ["strong"]);
        this.sortButton.append(D2.LucideIcon(type.icon));
    }

    ShowComments() {
        const timing = new Timings("ShowComments");
        const order = this.sortTypes[this.sortType].order;
        const sorted = [...this.data].sort((a, b) => {
            if (a.Is_Pinned != b.Is_Pinned) {
                return b.Is_Pinned - a.Is_Pinned;
            }
            return order(a, b);
        });
        this.openReply = null;
        this.list.replaceChildren(...sorted.map((comment) => this.CreateComment(comment)));
        timing.End();
    }

    // onSent gets the new comment
    CreateInput(placeholder, replyingTo, onSent) {
        let input, button;
        const outer = D2.Div("comment-input", () => {
            input = D2.TextArea(placeholder, 1);
            input.classList.add("lighter");
            button = D2.IconOnlyButton("send", "", "button");
        });
        // the test attributes are for site/Tests
        if (replyingTo === null) {
            button.setAttribute("test", "send-comment");
        } else {
            button.setAttribute("test", "send-reply");
        }

        const send = async () => {
            if (input.value.trim() === "" || button.classList.contains("loading")) {
                return;
            }
            const data = { content: input.value };
            if (replyingTo !== null) {
                data.replyingTo = replyingTo.ID;
            }

            button.classList.add("loading");
            try {
                const resp = await DoRequest("POST", `/api/comments/${this.section}/${this.ref}/send`, data);
                if (resp.success) {
                    input.value = "";
                    UpdateAutosize(input);
                    onSent(resp.content);
                }
            } finally {
                button.classList.remove("loading");
            }
        };
        button.addEventListener("click", send);
        input.addEventListener("keydown", (e) => {
            if (e.key === "Enter" && (e.ctrlKey || e.metaKey)) {
                e.preventDefault();
                send();
            }
        });
        return outer;
    }

    CreateComment(comment, toplevel = true, onRemoved = null) {
        let inner, replies, upvote, voteCount, reply, extra, viewReplies, viewRepliesText;
        let className = "comment-reply";
        if (toplevel) {
            className = "comment-outer";
        }

        const outer = D2.Div(className, () => {
            D2.Div("comment", () => {
                inner = D2.Div("comment-inner", () => {
                    this.CreateHeader(comment);
                    this.CreateContent(comment);

                    D2.Div("comment-toolbar", () => {
                        upvote = D2.Custom("button", "", () => {
                            D2.LucideIcon("thumbs-up");
                            voteCount = D2.Text("p", comment.VoteCount);
                        });
                        reply = D2.Custom("button", "", () => {
                            D2.LucideIcon("reply");
                            D2.Text("span", t`Reply`);
                        });
                        extra = D2.Custom("button", "", () => {
                            D2.LucideIcon("ellipsis");
                        });
                        if (toplevel && comment.Replies > 0) {
                            viewReplies = D2.Custom("button", "view-replies right", () => {
                                D2.LucideIcon("chevron-down");
                                viewRepliesText = D2.Text("span", this.ReplyCount(comment));
                            });
                        }
                    });
                });
                replies = D2.Div("comment-replies");
            });
        });
        inner.classList.toggle("pinned", comment.Is_Pinned == 1);
        if (toplevel) {
            upvote.setAttribute("test", "vote-comment");
            extra.setAttribute("test", "comment-menu");
        }
        this.CreateMenu(comment, extra, outer, onRemoved);

        if (CurrentUser() === null) {
            upvote.classList.add("disabled");
            reply.classList.add("disabled");
        } else {
            InitVoteButton(upvote, voteCount, "Common_Comments", comment);
        }

        // the css animates to this height
        const updateHeight = () => {
            replies.style.setProperty("--reply-height", replies.scrollHeight + "px");
        };
        const resize = new ResizeObserver(updateHeight);
        const addReply = (element) => {
            replies.appendChild(element);
            resize.observe(element);
            updateHeight();
        };
        let loaded = false;

        const changeReplyCount = (difference) => {
            comment.Replies += difference;
            if (viewReplies === undefined) {
                return;
            }
            viewRepliesText.innerText = this.ReplyCount(comment);
            if (comment.Replies <= 0) {
                viewReplies.remove();
            }
        };
        const replyRemoved = () => changeReplyCount(-1);

        reply.addEventListener("click", () => {
            const wasOpen = this.openReply !== null && this.openReply.parentElement === replies;
            this.CloseReply();
            if (wasOpen) {
                return;
            }
            const input = this.CreateInput(t`Leave a reply`, comment, (newReply) => {
                this.openReply = null;
                input.remove();
                addReply(this.CreateComment(newReply, false, replyRemoved));
                changeReplyCount(1);
            });
            replies.prepend(input);
            resize.observe(input);
            this.openReply = input;
            outer.classList.add("replies-opened");
            updateHeight();
        });

        if (viewReplies !== undefined) {
            viewReplies.addEventListener("click", async () => {
                if (loaded) {
                    outer.classList.toggle("replies-opened");
                    return;
                }
                viewReplies.classList.add("loading");
                try {
                    const resp = await DoRequest("POST", `/api/comments/${this.section}/${this.ref}/get`, { ParentID: comment.ID });
                    // one that was just sent is in there too
                    for (const element of replies.querySelectorAll(":scope > .comment-reply")) {
                        element.remove();
                    }
                    for (const item of resp.content) {
                        addReply(this.CreateComment(item, false, replyRemoved));
                    }
                    loaded = true;
                    outer.classList.add("replies-opened");
                } finally {
                    viewReplies.classList.remove("loading");
                }
            });
        }
        return outer;
    }

    ReplyCount(comment) {
        const replyCount = comment.Replies;
        return plural(replyCount, { one: "# Reply", other: "# Replies" });
    }

    CloseReply() {
        if (this.openReply === null) {
            return;
        }
        const replies = this.openReply.parentElement;
        this.openReply.remove();
        this.openReply = null;
        if (replies !== null && replies.childElementCount === 0) {
            replies.closest(".comment-outer, .comment-reply").classList.remove("replies-opened");
        }
    }

    CreateHeader(comment) {
        D2.Div("name", () => {
            D2.DivLink("/profiles/" + comment.User_ID, "name-inner", () => {
                D2.Image("", "https://a.ppy.sh/" + comment.User_ID, null, "", true);
                D2.Custom("h1", "", () => {
                    if (comment.Username === null || comment.Username === "") {
                        D2.LucideIcon("circle-question-mark");
                        D2.Text("span", t`Unknown User`);
                    } else {
                        D2.Text("span", comment.Username);
                    }
                });
                D2.Image("club-icon", GetClub(comment.Medals / comment.Medals_Total * 100).icon, null, "", true);
            });
            D2.Div("groups", () => comment.Roles.map((role) => RoleBadge(role)));
            D2.TimeText("h3", UTCify(comment.Date));
            if (comment.Is_Pinned == 1) {
                D2.Div("pin", () => {
                    D2.LucideIcon("pin");
                }).setAttribute("tooltip", t`Pinned Comment`);
            }
        });
    }

    CreateContent(comment) {
        // the parser escapes the text, sanitizing is for what bbcode can still do
        const html = bbCodeParser.parse(comment.Text).replaceAll("\n", "<br>");
        LinkUrls(D2.StyledText("div", SanitizeHTML(html), "content"));
    }

    CreateMenu(comment, button, outer, onRemoved) {
        const user = CurrentUser();
        const url = "/api/comments/" + comment.ID;
        const remove = () => {
            this.data = this.data.filter((item) => item !== comment);
            outer.remove();
            if (onRemoved !== null) {
                onRemoved();
            }
        };

        const menu = D2.Div("dropdown-content", () => {
            if (user !== null) {
                const reportedUsername = comment.Username;
                D2.IconButton("triangle-alert", t`Report`).addEventListener("click", () => {
                    ReportOverlay(t`Report ${reportedUsername}'s comment`, (reason) => DoRequest("POST", url + "/report", { reason }));
                });
            }
            if (HasPermission("comments.pin")) {
                D2.IconButton("pin", "AdminPin", "cta").addEventListener("click", async () => {
                    await DoRequest("POST", url + "/pin");
                    this.LoadComments(this.ref);
                });
            }
            if (user !== null && comment.User_ID === user.id) {
                D2.IconButton("trash", t`Delete`, "warning").addEventListener("click", () => {
                    DeleteModal(url + "/delete", remove);
                });
            }
            if (HasPermission("comments.delete.any")) {
                D2.IconButton("zap", "AdminDelete", "warning").addEventListener("click", () => {
                    DeleteModal(url + "/admindelete", remove);
                });
            }
        });
        if (menu.childElementCount === 0) {
            button.remove();
            return;
        }
        for (const item of menu.children) {
            item.setAttribute("dropdown-close", "");
        }
        outer.appendChild(menu);
        new Dropdown(menu, button);
    }
}

customElements.define("comments-section", CommentsSection);
