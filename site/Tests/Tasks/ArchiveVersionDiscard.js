import { ArchiveTask } from "./ArchiveTask.js";
import { ArchiveVersionCreate } from "./ArchiveVersionCreate.js";

const NAME = "[id=editor] .panel:has(h1:text-is(\"Details\")) .input-with-text:has(p:text-is(\"Name\")) input";

export class ArchiveVersionDiscard extends ArchiveTask {
    requires = [ArchiveVersionCreate];

    async Run() {
        const version = this.Result(ArchiveVersionCreate);
        await this.Go("/archive/" + version.id + "?versiontab=edit");
        await this.Sees("No unsaved changes");
        const before = await this.page.locator(NAME).inputValue();
        await this.Type(NAME, "test discard");
        await this.Sees("You have unsaved changes!");

        await this.Click("[id=archive_home]");
        await this.Sees("Discard your changes?");
        await this.Click("[class~=basic-modal] >> text=\"Cancel\"");
        await this.DoesntSee("Discard your changes?");
        await this.HasValue(NAME, "test discard");

        await this.Click("[id=archive_home]");
        await this.Click("[class~=basic-modal] >> text=\"Discard\"");
        await this.Sees("[id=home_stats]");

        await this.Go("/archive/" + version.id + "?versiontab=edit");
        await this.HasValue(NAME, before);
    }
}
