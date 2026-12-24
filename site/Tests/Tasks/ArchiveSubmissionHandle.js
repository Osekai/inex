import { AccountAdmin } from "./AccountAdmin.js";
import { ArchiveSubmit } from "./ArchiveSubmit.js";
import { ArchiveTask } from "./ArchiveTask.js";

const ROW = "[id=submissions] .archive-admin-row:has-text(\"test submission\")";

export class ArchiveSubmissionHandle extends ArchiveTask {
    requires = [ArchiveSubmit, AccountAdmin];

    async Run() {
        await this.Go("/archive");
        await this.Click("[class~=archive-sidebar] a[href=\"/archive/admin\"]");
        await this.page.waitForURL("**/archive/admin", { timeout: this.timeout });
        await this.Sees(ROW + " >> text=Pending");
        await this.Sees(ROW + " >> text=\"test description\"");
        await this.Sees(ROW + " a[href=\"https://example.com/test.zip\"]");

        await this.Click(ROW + " >> text=\"Accept\"");
        await this.Sees(ROW + " >> text=Accepted");
        await this.DoesntSee(ROW + " >> text=\"Accept\"");

        await this.Click(ROW + " >> text=\"Deny\"");
        await this.Sees(ROW + " >> text=Denied");

        await this.Reload();
        await this.Sees(ROW + " >> text=Denied");
        await this.DoesntSee(ROW + " >> text=\"Deny\"");
    }
}
