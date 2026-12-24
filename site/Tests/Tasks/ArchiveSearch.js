import { ArchiveTask } from "./ArchiveTask.js";

export class ArchiveSearch extends ArchiveTask {
    async Run() {
        await this.Go("/archive");
        const version = await this.FirstVersion();
        const total = await this.page.locator("[id^=sidebar-group-] [version-button-id]").count();
        const result = "[id=search-results] [version-button-id=\"" + version.id + "\"]";

        await this.Type("[id=version_search]", version.name.toUpperCase());
        await this.Sees(result);
        await this.DoesntSee("[class~=archive-versions]");
        const found = await this.page.locator("[id=search-results] [version-button-id]").count();
        if (found >= total) {
            throw new Error("searching for " + version.name + " still shows all " + total + " versions");
        }

        await this.Type("[id=version_search]", "no version is called this");
        await this.Sees("Can't find that version!");
        await this.DoesntSee(result);

        await this.Click("[id=version_search_clear]");
        await this.HasValue("[id=version_search]", "");
        await this.Sees("[class~=archive-versions]");
        await this.DoesntSee("Can't find that version!");

        await this.Type("[id=version_search]", version.name);
        await this.Click(result);
        await this.page.waitForURL("**/archive/" + version.id, { timeout: this.timeout });
        await this.Sees("[id=version_version] >> text=\"" + version.name + "\"");
    }
}
