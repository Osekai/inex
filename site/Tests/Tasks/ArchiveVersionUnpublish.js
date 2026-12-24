import { ArchiveTask } from "./ArchiveTask.js";
import { ArchiveVersionCreate } from "./ArchiveVersionCreate.js";
import { ArchiveVersionPublish } from "./ArchiveVersionPublish.js";

export class ArchiveVersionUnpublish extends ArchiveTask {
    requires = [ArchiveVersionPublish];
    undoes = [ArchiveVersionPublish];

    async Run() {
        const version = this.Result(ArchiveVersionCreate);
        await this.Go("/archive/" + version.id + "?versiontab=edit");
        await this.Click("[id=editor] >> text=\"Unpublish\"");
        await this.Sees("This version is unpublished, only admins can see it.");
        if (await this.VisitorSees(version.id)) {
            throw new Error("everyone can still see it");
        }

        await this.Go("/archive");
        await this.Sees("[id=home_recent] a");
        await this.DoesntSee("[id=home_recent] a[href=\"/archive/" + version.id + "\"]");
    }
}
