import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

const APPS = ["medals", "badges", "rankings", "profiles", "archive"];

export class NavbarCheck extends TestTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/");
        for (const app of APPS) {
            const link = "[class~=navbar-links].desktop a[href=\"/" + app + "\"]";
            await this.Sees(link + " >> text=\"" + app + "\"");
            await this.ImageLoaded(link + " img");
        }

        // opening one closes the one before it
        await this.Click("[dropdown-button=settings-dropdown]");
        await this.Sees("Where to go when visiting a player link");
        await this.Sees("Weblate account");

        await this.Click("[dropdown-button=bugs]");
        await this.Sees("Report a bug");
        await this.Sees("Feature request / Other feedback");
        await this.DoesntSee("Where to go when visiting a player link");

        await this.Click("[id=notif-button]");
        await this.Sees("[id=notifications] :is(.no-notifs, .notification)");

        await this.ImageLoaded("[dropdown-button=pfp-dropdown] img");
        await this.Click("[dropdown-button=pfp-dropdown]");
        const header = "[class~=navbar-pfp-dropdown-header][href=\"/profiles/" + this.user + "\"]";
        await this.Sees(header);
        await this.ImageLoaded(header + " > img");
        await this.Sees("Your profile on osu!");
        await this.Sees("Log Out");
        await this.DoesntSee("Log in with osu!");

        // the name has to be the one on their profile
        const name = await this.page.locator(header + " h1").innerText();
        await this.Click("[dropdown=pfp-dropdown] >> text=\"Your profile\"");
        await this.page.waitForURL("**/profiles/" + this.user + "**");
        await this.Sees("[pr-el=username]");
        const profileName = await this.page.locator("[pr-el=username]").innerText();
        // their roles are in there too
        if (name.split("\n")[0].trim() !== profileName.trim()) {
            throw new Error("the navbar says " + name + " and the profile says " + profileName);
        }

        await this.Sees("[class~=navbar-links].desktop a.active[href=\"/profiles\"]");
    }
}
