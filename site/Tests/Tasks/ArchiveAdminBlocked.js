import { AccountLogin } from "./AccountLogin.js";
import { ArchiveTask } from "./ArchiveTask.js";

export class ArchiveAdminBlocked extends ArchiveTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/archive");
        await this.Sees("[id=home_stats]");
        await this.DoesntSee("[class~=archive-sidebar] a[href=\"/archive/admin\"]");
        await this.DoesntSee("[otab-button=unpublished]");

        const version = await this.FirstVersion();
        await this.Go("/archive/" + version.id);
        await this.Sees("[id=version_version]");
        await this.DoesntSee("[otab-button=edit]");

        const response = await this.page.goto(this.run.url + "/archive/admin");
        if (response.status() !== 403) {
            throw new Error("/archive/admin answered " + response.status() + " and not 403");
        }
        await this.DoesntSee("[class~=archive-admin]");
    }
}
