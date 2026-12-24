import { ArchiveTask } from "./ArchiveTask.js";

export class ArchiveMobile extends ArchiveTask {
    async Run() {
        const open = "[class~=archive-outer].sidebar-open";
        const size = this.page.viewportSize();
        await this.page.setViewportSize({ width: 500, height: 900 });
        try {
            await this.Go("/archive");
            const version = await this.FirstVersion();
            await this.Click("[id=archive_browse]");
            await this.Sees(open);

            // picking one closes it
            await this.Click("[version-button-id=\"" + version.id + "\"]");
            await this.DoesntSee(open);
            await this.Sees("[id=version_version] >> text=\"" + version.name + "\"");

            await this.Click("[id=archive_sidebar_open]");
            await this.Sees(open);
            await this.Click("[id=archive_sidebar_close]");
            await this.DoesntSee(open);

            await this.Click("[id=back]");
            await this.Sees("[id=home_stats]");
        } finally {
            await this.page.setViewportSize(size);
        }
    }
}
