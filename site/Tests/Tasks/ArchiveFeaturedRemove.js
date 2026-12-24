import { ArchiveFeaturedAdd } from "./ArchiveFeaturedAdd.js";
import { ArchiveTask } from "./ArchiveTask.js";

const ROW = "[id=featured_list] .archive-admin-row:has(.description:text-is(\"test feature\"))";

export class ArchiveFeaturedRemove extends ArchiveTask {
    requires = [ArchiveFeaturedAdd];
    undoes = [ArchiveFeaturedAdd];

    async Run() {
        await this.Go("/archive/admin");
        await this.Click(ROW + " >> text=\"Delete\"");
        await this.DoesntSee(ROW);

        await this.Reload();
        await this.Sees("[id=featured_list] :is(.archive-admin-row, .archive-admin-info)");
        await this.DoesntSee(ROW);

        await this.Go("/archive");
        await this.Sees("[id=home_stats]");
        await this.DoesntSee("[id=home_featured] >> text=\"test feature\"");
    }
}
