import { TestTask } from "tirian-testing";

// what the archive's tasks have in common
export class ArchiveTask extends TestTask {
    // the newest one in the sidebar, the page has to be open
    async FirstVersion() {
        const button = this.page.locator("[id^=sidebar-group-] [version-button-id]").first();
        return {
            id: await button.getAttribute("version-button-id"),
            name: await button.locator("h1").innerText(),
        };
    }

    // error toasts stay until they're clicked, and end up in front of things
    async Refused(message) {
        await this.Sees("[class~=toasts__toast-error] >> text=" + message);
        await this.Click("[class~=toasts__toast-error]");
        await this.DoesntSee("[class~=toasts__toast-error]");
    }

    // without their cookies, so like somebody who's logged out
    async VisitorSees(id) {
        return await this.page.evaluate(async (id) => {
            const response = await fetch("/api/archive/" + id, { credentials: "omit" });
            const data = await response.json();
            return data.success === true;
        }, id);
    }

    // only for the version from ArchiveVersionCreate
    async DeleteVersion(id, name) {
        await this.Go("/archive/" + id + "?versiontab=edit");
        // deleting touches the bucket when it has one of these, so never go on if it does
        await this.Sees("[id=editor] >> text=\"No file yet\"");
        await this.DoesntSee("[class~=archive-editor-screenshot]");

        await this.Click("[id=editor] >> text=\"Delete\"");
        await this.Sees("Delete " + name + "?");
        await this.Click("[class~=basic-modal] >> text=\"Delete\"");
        await this.page.waitForURL(/\/archive(\?|$)/, { timeout: this.timeout });
        await this.Sees("[id=home_stats]");
    }
}
