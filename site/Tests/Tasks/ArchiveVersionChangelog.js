import { ArchiveTask } from "./ArchiveTask.js";
import { ArchiveVersionCreate } from "./ArchiveVersionCreate.js";

const CHANGELOG = "[id=editor] .panel:has(h1:text-is(\"Changelog\"))";
const SAVE = "[class~=archive-editor-savebar] >> text=\"Save\"";
const LINK = "https://osu.ppy.sh/home/changelog";

export class ArchiveVersionChangelog extends ArchiveTask {
    requires = [ArchiveVersionCreate];

    async Run() {
        const version = this.Result(ArchiveVersionCreate);
        await this.Go("/archive/" + version.id + "?versiontab=edit");
        await this.Type(CHANGELOG + " input", "https://example.com/changelog");
        await this.Type(CHANGELOG + " .cm-content", "test **notes**");
        await this.Click(SAVE);
        await this.Refused("Invalid changelog link");

        await this.Type(CHANGELOG + " input", LINK);
        await this.Click(SAVE);
        await this.Sees("No unsaved changes");

        await this.Go("/archive/" + version.id);
        await this.Sees("[id=version_changelog] strong >> text=\"notes\"");
        await this.Sees("[id=version_changelog_link][href=\"" + LINK + "\"]");
    }
}
