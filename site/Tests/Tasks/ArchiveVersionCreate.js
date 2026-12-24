import { AccountAdmin } from "./AccountAdmin.js";
import { ArchiveTask } from "./ArchiveTask.js";

const VERSION = "test-version";

// everything after this is done to this one, never to a real version
export class ArchiveVersionCreate extends ArchiveTask {
    requires = [AccountAdmin];

    async Create(version, date) {
        await this.Type("[id=create] input[type=text]", version);
        await this.Type("[id=create] input[type=date]", date);
        await this.Click("[id=create] >> text=\"Create\"");
    }

    async Run() {
        // a run that stopped halfway leaves its version behind
        await this.Go("/archive?legacy=" + VERSION);
        const path = new URL(this.page.url()).pathname;
        if (path !== "/archive") {
            await this.DeleteVersion(path.split("/").pop(), VERSION);
        }

        await this.Go("/archive/admin");
        await this.Create("test version", "2007-01-01");
        await this.Refused("Invalid version");
        await this.Create(VERSION, "");
        await this.Refused("Invalid release date");
        await this.Create(VERSION, "2006-12-31");
        await this.Refused("Release date is too far back");

        await this.Create(VERSION, "2007-01-01");
        await this.page.waitForURL(/\/archive\/\d+/, { timeout: this.timeout });
        const id = new URL(this.page.url()).pathname.split("/").pop();
        await this.HasValue("[id=editor] .input-with-text:has(p:text-is(\"Version\")) input", VERSION);
        await this.Sees("This version is unpublished, only admins can see it.");
        await this.Click("[otab-button=unpublished]");
        await this.Sees("[id=sidebar-unpublished] [version-button-id=\"" + id + "\"]");

        await this.Go("/archive/admin");
        await this.Create(VERSION, "2007-01-01");
        await this.Refused("That version already exists");
        return { id: id, name: VERSION };
    }
}
