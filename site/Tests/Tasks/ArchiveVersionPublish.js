import { ArchiveTask } from "./ArchiveTask.js";
import { ArchiveVersionCreate } from "./ArchiveVersionCreate.js";

export class ArchiveVersionPublish extends ArchiveTask {
    requires = [ArchiveVersionCreate];

    async Run() {
        const version = this.Result(ArchiveVersionCreate);
        await this.Go("/archive/" + version.id + "?versiontab=edit");
        await this.Sees("This version is unpublished, only admins can see it.");
        if (await this.VisitorSees(version.id)) {
            throw new Error("everyone can see it before it's published");
        }

        await this.Click("[id=editor] >> text=\"Publish\"");
        await this.Sees("This version is published and visible to everyone.");
        if (!await this.VisitorSees(version.id)) {
            throw new Error("only admins can see it after it's published");
        }

        await this.Go("/archive");
        await this.Sees("[id=home_recent] a[href=\"/archive/" + version.id + "\"]");
    }
}
