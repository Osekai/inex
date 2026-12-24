import { ArchiveTask } from "./ArchiveTask.js";

export class ArchiveHome extends ArchiveTask {
    async Run() {
        await this.Go("/archive");
        const stat = "[class~=archive-home-stat]:has-text(\"versions archived\") h1";
        await this.Sees(stat);
        const text = await this.page.locator(stat).innerText();
        const total = Number(text.replace(/\D/g, ""));
        const listed = await this.page.locator("[id^=sidebar-group-] [version-button-id]").count();
        if (total !== listed) {
            throw new Error("the homepage says " + total + " versions and the sidebar has " + listed);
        }

        await this.Sees("[id=home_recent] a");
        await this.Sees("[id=home_popular] >> text=\"#1\"");
        await this.ImageLoaded("[id=home_popular] img");

        const row = "[id=home_popular] a >> nth=0";
        const link = await this.page.locator(row).getAttribute("href");
        const name = await this.page.locator(row + " >> p").innerText();
        await this.Click(row);
        await this.page.waitForURL("**" + link, { timeout: this.timeout });
        await this.Sees("[id=version_version]");
        const version = await this.page.locator("[id=version_version]").innerText();
        if (!name.endsWith(version)) {
            throw new Error("clicked " + name + " and got " + version);
        }
    }
}
