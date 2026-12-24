import { ArchiveTask } from "./ArchiveTask.js";

// osu!'s own changelog stops in 2017, newer versions don't have one
export class ArchiveChangelog extends ArchiveTask {
    async Run() {
        await this.Go("/archive");
        const sections = await this.page.locator("[id^=sidebar-group-] .archive-year").evaluateAll((nodes) => {
            return nodes.map((node) => node.id);
        });
        const section = sections.find((id) => {
            const year = Number(id.split("-year-")[1]);
            return year >= 2009 && year <= 2016;
        });
        if (section === undefined) {
            throw new Error("there's no version from 2009 to 2016");
        }

        // the oldest of its year, that usually has the most changes since the one before it
        const button = this.page.locator("[id=" + section + "] [version-button-id]").last();
        await this.Go("/archive/" + await button.getAttribute("version-button-id"));
        const entry = "[class~=archive-changelog-entry]";
        await this.Sees(entry);

        // only there when it has a lot of them
        const more = "[class~=archive-changelog-more]";
        if (await this.page.locator(more).count() > 0) {
            const before = await this.page.locator(entry).count();
            await this.Click(more);
            await this.DoesntSee(more);
            if (await this.page.locator(entry).count() <= before) {
                throw new Error("showing more changes didn't show any");
            }
        }

        const previous = "[class~=archive-changelog-previous]";
        const link = await this.page.locator(previous).getAttribute("href");
        const name = (await this.page.locator(previous).innerText()).split(": ")[1].trim();
        await this.Click(previous);
        await this.page.waitForURL("**" + link, { timeout: this.timeout });
        await this.Sees("[id=version_version] >> text=\"" + name + "\"");
    }
}
