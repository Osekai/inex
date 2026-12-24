import { AccountLogin } from "./AccountLogin.js";
import { ArchiveTask } from "./ArchiveTask.js";

// the flow does this as somebody else, so the main user stays logged in
export class ArchiveLoggedOut extends ArchiveTask {
    undoes = [AccountLogin];

    async Run() {
        await this.page.context().clearCookies();
        await this.Go("/archive");
        await this.Sees("[class~=archive-home-submit] a[href=\"/login\"]");
        await this.Sees("[class~=archive-sidebar] a[href=\"/login\"]");
        await this.DoesntSee("[submit-version]");

        // not opened, /login goes on to osu!
        const response = await this.page.request.get(this.run.url + "/archive/admin", { maxRedirects: 0 });
        const location = response.headers()["location"] ?? "";
        if (response.status() !== 302 || !location.endsWith("/login")) {
            throw new Error("/archive/admin answered " + response.status() + " and not a redirect to /login");
        }
    }
}
