import { TestTask } from "tirian-testing";
import { NotificationComment } from "./NotificationComment.js";
import { NotificationReply } from "./NotificationReply.js";

// nobody gets one for their own reply, so this takes two people
export class NotificationOpen extends TestTask {
    requires = [NotificationComment];

    async Run() {
        if (this.User(2) === null) {
            throw new Error("TEST_USERS needs a second osu! id for this");
        }
        const replied = await this.Do(NotificationReply, { as: 2 });
        if (replied !== true) {
            throw new Error("the second user couldn't reply");
        }

        await this.Go("/badges");
        await this.Sees("[id=notif-pill] >> text=\"1\"");
        await this.Click("[id=notif-button]");
        const notification = "[class~=notification]:has-text(\"test reply\")";
        await this.Sees(notification + " >> text=\"test notification\"");
        await this.DoesntSee("[id=notif-pill]");

        // it links to the medal's id
        await this.Click(notification + " >> text=\"on 500 Combo\"");
        await this.page.waitForURL("**/medals/500%20Combo");
        await this.Sees("[id=medal_name] >> text=\"500 Combo\"");
        await this.DoesntSee("[id=notif-pill]");
    }
}
