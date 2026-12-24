import { ArchiveTask } from "./ArchiveTask.js";
import { ArchiveVersionChangelog } from "./ArchiveVersionChangelog.js";
import { ArchiveVersionCreate } from "./ArchiveVersionCreate.js";
import { ArchiveVersionDiscard } from "./ArchiveVersionDiscard.js";
import { ArchiveVersionEdit } from "./ArchiveVersionEdit.js";
import { ArchiveVersionMirrors } from "./ArchiveVersionMirrors.js";
import { ArchiveVersionPublish } from "./ArchiveVersionPublish.js";

export class ArchiveVersionDelete extends ArchiveTask {
    requires = [ArchiveVersionCreate];
    undoes = [
        ArchiveVersionCreate,
        ArchiveVersionEdit,
        ArchiveVersionDiscard,
        ArchiveVersionChangelog,
        ArchiveVersionMirrors,
        ArchiveVersionPublish,
    ];

    async Run() {
        const version = this.Result(ArchiveVersionCreate);
        await this.DeleteVersion(version.id, version.name);

        await this.Go("/archive/" + version.id);
        await this.Sees("[id=home_stats]");
        await this.DoesntSee("[id=version_version]");
    }
}
