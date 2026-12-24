import { ArchiveTask } from "./ArchiveTask.js";

// links to the old eclipse site, they had the version's name in them
export class ArchiveLegacyLink extends ArchiveTask {
    async Run() {
        await this.Go("/archive");
        const version = await this.FirstVersion();

        // some of the old ones had osu! in front
        for (const legacy of [version.name, "osu!" + version.name]) {
            await this.Go("/archive?legacy=" + encodeURIComponent(legacy));
            await this.page.waitForURL("**/archive/" + version.id, { timeout: this.timeout });
            await this.Sees("[id=version_version] >> text=\"" + version.name + "\"");
        }

        await this.Go("/archive?legacy=nothing");
        await this.page.waitForURL("**/archive", { timeout: this.timeout });
        await this.Sees("[id=home_stats]");
    }
}
