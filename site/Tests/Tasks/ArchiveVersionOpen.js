import { ArchiveTask } from "./ArchiveTask.js";

export class ArchiveVersionOpen extends ArchiveTask {
    async Run() {
        await this.Go("/archive");
        const version = await this.FirstVersion();
        const button = "[version-button-id=\"" + version.id + "\"]";
        const title = "[id=version_version] >> text=\"" + version.name + "\"";

        await this.Click(button);
        await this.page.waitForURL("**/archive/" + version.id, { timeout: this.timeout });
        await this.Sees(title);
        await this.Sees("[id=version_release] >> text=/^released /");
        await this.Sees(button + ".active");
        await this.DoesntSee("[id=home_stats]");

        await this.page.goBack();
        await this.Sees("[id=home_stats]");
        await this.DoesntSee(title);
        await this.page.goForward();
        await this.Sees(title);

        await this.Reload();
        await this.Sees(title);
        await this.Sees(button + ".active");

        await this.Click("[id=archive_home]");
        await this.page.waitForURL(/\/archive(\?|$)/, { timeout: this.timeout });
        await this.Sees("[id=home_stats]");
    }
}
