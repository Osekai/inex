import { ArchiveTask } from "./ArchiveTask.js";
import { ArchiveVersionCreate } from "./ArchiveVersionCreate.js";

const MIRRORS = "[id=editor] .panel:has(h1:text-is(\"Mirrors\"))";
const SAVE = "[class~=archive-editor-savebar] >> text=\"Save\"";

export class ArchiveVersionMirrors extends ArchiveTask {
    requires = [ArchiveVersionCreate];

    async Add(name, url) {
        await this.Type(MIRRORS + " .input-with-text:has(p:text-is(\"Name\")) input", name);
        await this.Type(MIRRORS + " .input-with-text:has(p:text-is(\"URL\")) input", url);
        await this.Click("Add Mirror");
    }

    async Run() {
        const version = this.Result(ArchiveVersionCreate);
        const mirror = "[class~=archive-editor-mirror]:has-text(\"test mirror\")";

        await this.Go("/archive/" + version.id + "?versiontab=edit");
        await this.Click("Add Mirror");
        await this.Refused("Mirrors need a name and a URL");

        await this.Add("test mirror", "test link");
        await this.Click(SAVE);
        await this.Refused("Invalid URL");
        await this.Click(mirror + " button");
        await this.DoesntSee(mirror);
        await this.Sees("No unsaved changes");

        await this.Add("test mirror", "https://example.com/test.zip");
        await this.Click(SAVE);
        await this.Sees("No unsaved changes");
        await this.Go("/archive/" + version.id);
        await this.Sees("[id=version_mirrors] a[href=\"https://example.com/test.zip\"] >> text=\"test mirror\"");

        await this.Go("/archive/" + version.id + "?versiontab=edit");
        await this.Click(mirror + " button");
        await this.Click(SAVE);
        await this.Sees("No unsaved changes");
        await this.Go("/archive/" + version.id);
        await this.Sees("[id=version_version]");
        await this.DoesntSee("[id=version_mirrors_outer]");
    }
}
