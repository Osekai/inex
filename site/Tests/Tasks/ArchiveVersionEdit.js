import { ArchiveTask } from "./ArchiveTask.js";
import { ArchiveVersionCreate } from "./ArchiveVersionCreate.js";

const DETAILS = "[id=editor] .panel:has(h1:text-is(\"Details\"))";
const SAVE = "[class~=archive-editor-savebar] >> text=\"Save\"";

// not the version itself, a file in the bucket would be renamed with it
export class ArchiveVersionEdit extends ArchiveTask {
    requires = [ArchiveVersionCreate];

    async Run() {
        const version = this.Result(ArchiveVersionCreate);
        const name = DETAILS + " .input-with-text:has(p:text-is(\"Name\")) input";
        const video = DETAILS + " .input-with-text:has(p:text-is(\"Video (YouTube ID)\")) input";

        await this.Go("/archive/" + version.id + "?versiontab=edit");
        await this.Sees("No unsaved changes");
        await this.Type(name, "test name");
        await this.Type(DETAILS + " .cm-content", "test **description**");
        await this.Click("Requires a private server");
        await this.Type(video, "?");
        await this.Sees("You have unsaved changes!");
        await this.Click(SAVE);
        await this.Refused("Invalid video");

        await this.Type(video, "");
        await this.Click(SAVE);
        await this.Sees("No unsaved changes");

        await this.Reload();
        await this.HasValue(name, "test name");
        await this.HasValue("Requires a private server", true);
        await this.HasValue("Automatically updates", false);

        await this.Click("[otab-button=info]");
        await this.Sees("[id=version_name] >> text=\"test name\"");
        await this.Sees("[id=version_description] strong >> text=\"description\"");
        await this.Sees("[id=version_warnings] >> text=\"Requires Server\"");
        await this.DoesntSee("[id=version_warnings] >> text=\"Automatically Updated\"");
    }
}
