import { ArchiveTask } from "./ArchiveTask.js";
import { ArchiveVersionCreate } from "./ArchiveVersionCreate.js";
import { ArchiveVersionPublish } from "./ArchiveVersionPublish.js";

const ROW = "[id=featured_list] .archive-admin-row:has(.description:text-is(\"test feature\"))";

export class ArchiveFeaturedAdd extends ArchiveTask {
    requires = [ArchiveVersionPublish];

    // from a run that stopped halfway
    async Cleanup() {
        await this.Sees("[id=featured_list] :is(.archive-admin-row, .archive-admin-info)");
        let left = await this.page.locator(ROW).count();
        while (left > 0) {
            left--;
            await this.Click(ROW + " >> nth=0 >> text=\"Delete\"");
            await this.DoesntSee(ROW + " >> nth=" + left);
        }
    }

    async Run() {
        const version = this.Result(ArchiveVersionCreate);
        const date = "[id=featured_create] input[type=date]";
        const end = new Date();
        end.setDate(end.getDate() + 2);

        await this.Go("/archive/admin");
        await this.Cleanup();

        await this.Click("Create a Feature");
        await this.Refused("Pick a version to feature");

        await this.Click("[id=featured_create] .dropdown");
        await this.Type("[class~=jsdropdown-open] input", version.name);
        await this.Click("[class~=jsdropdown-open] >> text=/^" + version.name + "/");
        await this.Click("Create a Feature");
        await this.Refused("Write something about why it's cool!");

        await this.Type("[id=featured_create] .cm-content", "test feature");
        await this.Type(date, "2020-01-01");
        await this.Click("Create a Feature");
        await this.Refused("End date can't be in the past");

        await this.Type(date, end.toISOString().slice(0, 10));
        await this.Click("Create a Feature");
        await this.Sees("Featured!");
        await this.Sees(ROW + " >> text=\"live\"");

        // the newest one is the first in the carousel
        await this.Go("/archive");
        await this.Click("[class~=archive-featured-slide].active:has-text(\"test feature\") >> text=\"View this version!\"");
        await this.page.waitForURL("**/archive/" + version.id, { timeout: this.timeout });
    }
}
