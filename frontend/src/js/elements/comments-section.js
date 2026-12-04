import '../../css/elements/comments-section.css'

import {DoRequest} from "../utils/requests";
import {Button, Div, Image, LucideIcon, RoleBadge, Text} from "../utils/dom";
import {D2} from "../utils/d2";
import {UTCify} from "../utils/time";
import bbCodeParser from 'js-bbcode-parser';
import {createDropdown} from "../ui/ultra-dropdown";
import {reportOverlay} from "../ui/reportOverlay";
import {PushToast} from "../ui/toasts";
import {LoaderOverlay} from "../ui/loader-overlay";
import {PermissionChecker} from "../utils/permissionChecker";
import {Modal, ModalButton, ModalIcon} from "../ui/overlay";
import {CommaSeparatedRolesToRoleArray} from "../utils/groups";
import {makeLinksClickable} from "../utils/makeLinksClickable";
import {CenteredLoader} from "../utils/loaderUtils";
import {Clubs2} from "../utils/Clubs2";
import {t, plural} from "@lingui/core/macro";

class CommentsSection extends HTMLElement {

    section = 0;
    ref = "unknown";
    replyPanel = null;

    constructor() {
        super();
    }

    listElement = null;

    lastCommentBar = null;

    commentBar(replyingTo = null, hideParents = null, callback = null) {
        // note! : please pass in as Comment object and not ID!
        const outer = new Div("div", "comment-input");
        outer.setAttribute("bug", "comments/input");
        if (loggedIn) {
            const input = document.createElement("textarea");
            input.rows = 1;
            outer.appendChild(input);
            const button = Button(LucideIcon("send"));
            outer.appendChild(button);
            input.classList.add("input");
            input.classList.add("lighter");
            if (replyingTo == null) {
                input.setAttribute("placeholder", t`Leave a comment`);
            } else {
                input.setAttribute("placeholder", t`Leave a reply`);
            }

            // pulled out so both the button and ctrl+enter can trigger it
            const send = async () => {
                if (input.value == "") return;
                const data = {
                    "content": input.value
                };
                if (replyingTo != null) data.replyingTo = replyingTo.ID;
                button.classList.add("loading");
                const commentJson = await DoRequest("POST", `/api/comments/${this.section}/${this.ref}/send`, data);
                button.classList.remove("loading");
                const comment = this.createComment(commentJson["content"], !replyingTo);
                if (replyingTo == null) {
                    // we're toplevel, don't want to replace
                    this.listElement.prepend(comment);
                } else {
                    this.lastCommentBar = null;
                    outer.replaceWith(comment);
                }
                if (callback !== null) callback();
                // i don't know which one of these work so take them all :)
                input.innerHTML = ""
                input.innerText = ""
                input.value = ""
            };

            button.addEventListener("click", send);

            input.addEventListener("keydown", (e) => {
                if (e.key === "Enter" && (e.ctrlKey || e.metaKey)) {
                    e.preventDefault();
                    send();
                }
            });

            outer.hideParents = hideParents;
            if (replyingTo != null) {
                if (this.lastCommentBar != null) {
                    this.lastCommentBar.hideParents();
                    this.lastCommentBar.remove();
                }
                this.lastCommentBar = outer;
            }
        }
        return outer;
    }

    createComment(comment, toplevel = true) {
        var commentOuter = Div("div", "comment-" + (toplevel ? "outer" : "reply"));

        const outerContainer = Div("div", "comment");

        var commentContainer = Div("div", "comment-inner");
        var replyContainer = Div("div", "comment-replies");

        var replyInputContainer = Div("div", "comment-reply-input");


        var recalcReplyHeight = () => {
            // scrollHeight includes the margins between replies
            replyContainer.style.setProperty("--reply-height", replyContainer.scrollHeight + "px");
        }

        var replyResizeObserver = new ResizeObserver(() => {
            recalcReplyHeight();
        });


        var name = Div("div", "name");
        var nameInner = Div("a", "name-inner");

        nameInner.appendChild(Image("https://a.ppy.sh/" + comment.User_ID, "", true));
        var nameText = Text("h1", comment.Username);
        if (comment.Username == "") {
            nameText.innerText = t`Unknown User`;
            nameText.prepend(LucideIcon("circle-help"))
        }

        console.log(comment);
        let medalPercentage = comment.Medals / medals.content.length * 100;
        let club = Clubs2.Get(medalPercentage)
        let image = Image(club.icon, "club-icon", true);


        nameInner.appendChild(nameText);
        name.appendChild(nameInner);
        nameInner.appendChild(image);

        nameInner.href = "/profiles/" + comment.User_ID;

        if (comment.Roles != null) {
            var groupsDiv = Div("div", "groups");
            var groups = CommaSeparatedRolesToRoleArray(comment.Roles);
            for (var group of groups) {
                groupsDiv.append(RoleBadge(group));
            }
            name.appendChild(groupsDiv);
        }

        const postedAt = UTCify(comment.Date);
        const commentDate = Text("h3", D2.TimeRelative(postedAt));
        commentDate.setAttribute("tooltip", D2.TimeFull(postedAt, {time: "minutes"}));
        name.appendChild(commentDate);

        var content = Div("div", "content");
        content.innerHTML = bbCodeParser.parse(comment.Text.replace("\n", "<br>"));
        makeLinksClickable(content);

        commentContainer.appendChild(name);
        commentContainer.appendChild(content);

        var toolbar = Div("div", "comment-toolbar");


        var upvote = Text("button", "");
        upvote.prepend(LucideIcon("thumbs-up"));
        toolbar.appendChild(upvote);

        var upvote_count = Text("p", comment.VoteCount);
        upvote.appendChild(upvote_count);

        if (comment.HasVoted === 1) upvote.classList.add("active");


        var replies_opened = false;

        var reply = Text("button", t`Reply`);
        reply.prepend(LucideIcon("reply"));
        toolbar.appendChild(reply);

        var extrabutton = Div("button", "")
        toolbar.appendChild(extrabutton);
        extrabutton.appendChild(LucideIcon("ellipsis"));


        var extrabutton_dropdown = Div("div", "dropdown-content");
        commentOuter.appendChild(extrabutton_dropdown);

        createDropdown(extrabutton, extrabutton_dropdown, "bottomleft");

        var report = Button(t`Report`, "icon-button");
        extrabutton_dropdown.appendChild(report);
        report.prepend(LucideIcon("triangle-alert"));
        report.addEventListener("click", () => {
            const reportedUsername = comment.Username;
            reportOverlay(t`Report ${reportedUsername}'s comment`, async (value) => {
                await DoRequest("POST", `/api/comments/${comment.ID}/report`, {
                    
                    "reporter_name": userData.username,
                    
                    "reporter_id": userData.id,
                    "reason": value,
                    "url": location.href
                })
                PushToast({
                    "theme": "success",
                    content: t`Thanks for the report! We'll look into it soon!`
                })
            })
        })


        var del = async (admin = false) => {
            var modal = new Modal(t`Are you sure you want to delete this post?`, t`This cannot be undone!`, [new ModalButton(t`Delete`, async () => {
                var url = `/api/comments/${comment.ID}/` + (admin == true ? "admindelete" : "delete");
                var loader = new LoaderOverlay(t`Deleting`);
                var r = await DoRequest('POST', url);
                loader.overlay.remove();
                if (r.success) {
                    commentOuter.remove();
                } else {
                    PushToast({
                        theme: "error",
                        content: r.message
                    })
                }
                modal.overlay.remove();
            }), new ModalButton(t`Cancel`, () => {
                modal.close();
            })], new ModalIcon("alert-triangle", "#ff623e"));
        }

        if (PermissionChecker("comments.pin")) {
            var adm_pin = Button("AdminPin", "cta icon-button");

            extrabutton_dropdown.appendChild(adm_pin);
            adm_pin.prepend(LucideIcon("pin"));
            adm_pin.addEventListener("click", async () => {
                await DoRequest(`/api/comments/${comment.ID}/pin`);
                this.loadComments(this.ref);
            });
        }

        if (loggedIn && comment.User_ID === userData.id) {
            var _delete = Button(t`Delete`, "warning icon-button");
            extrabutton_dropdown.appendChild(_delete);
            _delete.prepend(LucideIcon("trash"));
            _delete.addEventListener("click", async () => {
                await del();
            });
        }

        if (PermissionChecker("comments.delete.any")) {
            var adm_delete = Button("AdminDelete", "warning icon-button");

            extrabutton_dropdown.appendChild(adm_delete);
            adm_delete.prepend(LucideIcon("zap"));
            adm_delete.addEventListener("click", async () => {
                await del(true);
            });
        }


        if (loggedIn) {
            upvote.addEventListener("click", async () => {
                upvote.classList.add("loading");
                var data = await DoRequest("POST", "/api/vote/Common_Comments/" + comment.ID)
                if (data.message === "vote_add") {
                    upvote.classList.add("active");
                    comment.VoteCount++;
                } else if (data.message === "vote_remove") {
                    upvote.classList.remove("active");
                    comment.VoteCount--;
                }
                upvote_count.innerText = comment.VoteCount;
                upvote.classList.remove("loading");
            })


            reply.addEventListener("click", () => {
                if (replyContainer.querySelector(".comment-input") == null) {
                    replyContainer.prepend(this.commentBar(comment, () => {
                        if (replies_opened === false) {
                            commentOuter.classList.remove("replies-opened")
                        }
                    }, () => {
                        setTimeout(() => {
                            recalcReplyHeight();
                        }, 50)
                        setTimeout(() => {
                            recalcReplyHeight();
                        }, 150)
                    }));
                    commentOuter.classList.add("replies-opened");
                    recalcReplyHeight();
                } else {
                    if (replies_opened === false) {
                        commentOuter.classList.remove("replies-opened")
                    }
                    replyContainer.querySelector(".comment-input").remove();
                    recalcReplyHeight();
                }
            })
        }
        if (!loggedIn) {
            upvote.classList.add("disabled");
            reply.classList.add("disabled");
        }

        if (toplevel && comment.Replies > 0) {
            var viewReplies = Div("button", "view-replies");
            var replyCount = comment.Replies;
            viewReplies.innerText = plural(replyCount, {one: "# Reply", other: "# Replies"});
            viewReplies.prepend(LucideIcon("chevron-down"));
            toolbar.appendChild(viewReplies);
            viewReplies.classList.add("right");
        }


        if (comment.Is_Pinned == 1) {
            commentContainer.classList.add("pinned");
            var pin = Div("div", "pin");
            pin.appendChild(LucideIcon("pin"));
            pin.setAttribute("tooltip", t`Pinned Comment`)
            name.appendChild(pin)
        }

        commentContainer.appendChild(toolbar);


        outerContainer.appendChild(commentContainer);
        outerContainer.appendChild(replyInputContainer);
        outerContainer.appendChild(replyContainer);

        if (toplevel && comment.Replies > 0) {
            viewReplies.addEventListener("click", async () => {
                if (!replies_opened) {
                    viewReplies.classList.add("loading");
                    var replies = (await DoRequest("POST", `/api/comments/${this.section}/${this.ref}/get`, {
                        "ParentID": comment.ID
                    }))["content"];

                    for (let reply of replies) {
                        let replyEl = this.createComment(reply, false);
                        replyContainer.appendChild(replyEl);
                        replyResizeObserver.observe(replyEl);
                    }
                    replies_opened = true;
                    recalcReplyHeight();
                    commentOuter.classList.add("replies-opened");
                    viewReplies.classList.remove("loading");
                } else {
                    commentOuter.classList.toggle("replies-opened");
                }
            })
        }

        commentOuter.appendChild(outerContainer);
        return commentOuter;
    }

    data = null

    async loadComments(ref) {
        this.ref = ref;
        this.listElement.innerHTML = "";
        this.listElement.appendChild(CenteredLoader());

        this.data = (await DoRequest("POST", `/api/comments/${this.section}/${ref}/get`))["content"];
        this.loadCommentsUI();
    }


    async load() {
        this.appendChild(this.commentBar());

        this.section = this.getAttribute("section");
        this.ref = this.getAttribute("ref");

        if (this.getAttribute("autoload")) {
            this.loadComments(this.ref);
        }

        this.listElement = Div();
        this.listElement.setAttribute("bug", "comments/list");

        this.appendChild(this.listElement);
    }

    sortDropdown = null;
    sortTypes = {
        "upvotes": {
            "name": t`Upvotes`,
            "icon": "thumbs-up",
            "order": (a, b) => b.VoteCount - a.VoteCount // Sort by VoteCount in descending order
        },
        "replies": {
            "name": t`Replies`,
            "icon": "message-square-reply",
            "order": (a, b) => b.Replies - a.Replies // Sort by VoteCount in descending order
        },
        "date": {
            "name": t`Date Posted`,
            "icon": "calendar",
            "order": (a, b) => UTCify(b.Date) - UTCify(a.Date) // Sort by Date in descending order
        }
    };
    sortType = "upvotes";

    loadCommentsUI() {
        this.listElement.innerHTML = "";

        const sortFunction = this.getSortFunction(this.sortType);
        const sortedData = [...this.data].sort(sortFunction);

        for (let comment of sortedData) {
            this.listElement.appendChild(this.createComment(comment));
        }
    }

    getSortFunction(sortType) {
        const baseOrder = this.sortTypes[sortType].order;

        return (a, b) => {
            if (a.Is_Pinned && !b.Is_Pinned) return -1;
            if (!a.Is_Pinned && b.Is_Pinned) return 1;
            return baseOrder(a, b);
        };
    }


    async connectedCallback() {
        this.sortDropdown = document.getElementById(this.getAttribute("dropdown"));

        // embedded ones (medal solutions etc) don't have a dropdown to hook into
        if (this.sortDropdown === null) {
            await this.load();
            return;
        }

        var updateSortDropdownElement = () => {
            const sortName = this.sortTypes[this.sortType].name;
            D2.FillTagged(this.sortDropdown, t`sort by <0>${sortName}</0>`, ["strong"]);
            this.sortDropdown.append(LucideIcon(this.sortTypes[this.sortType].icon))
        };

        updateSortDropdownElement();

        this.sortDropdown.addEventListener("click", () => {
            const sortKeys = Object.keys(this.sortTypes);
            let currentIndex = sortKeys.indexOf(this.sortType);
            this.sortType = sortKeys[(currentIndex + 1) % sortKeys.length];
            updateSortDropdownElement();
            this.loadCommentsUI();
        });

        await this.load();
    }

    disconnectedCallback() {

    }

    static get observedAttributes() {
        return [];
    }

    attributeChangedCallback(name, oldValue, newValue) {

    }

    adoptedCallback() {

    }
}

try {
    customElements.define("comments-section", CommentsSection);
} catch {

}
export default CommentsSection;