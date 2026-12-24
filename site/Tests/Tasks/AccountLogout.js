import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

export class AccountLogout extends TestTask {
    requires = [AccountLogin];
    undoes = [AccountLogin];

    async LoggedOut() {
        await this.Go("/badges");
        await this.DoesntSee("[id=notif-button]");
        await this.Click("[dropdown-button=pfp-dropdown]");
        await this.Sees("Log in with osu!");
    }

    async Run() {
        await this.Go("/badges");
        await this.Sees("[id=notif-button]");
        const cookies = await this.page.context().cookies();

        await this.Click("[dropdown-button=pfp-dropdown]");
        await this.Click("[dropdown=pfp-dropdown] a[href=\"/logout\"]");
        await this.page.waitForURL(/:\/\/[^/]+\/$/);
        await this.LoggedOut();

        // the session has to be gone too, not only the cookie
        await this.page.context().clearCookies();
        await this.page.context().addCookies(cookies);
        await this.LoggedOut();
    }
}
