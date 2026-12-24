import { ArchiveTask } from "./ArchiveTask.js";

export class ArchiveGroups extends ArchiveTask {
    async Run() {
        await this.Go("/archive");
        const first = await this.page.locator("[class~=archive-pages] a").nth(0).getAttribute("otab-button");
        const second = await this.page.locator("[class~=archive-pages] a").nth(1).getAttribute("otab-button");
        await this.Sees("[id=sidebar-" + first + "]");
        await this.DoesntSee("[id=sidebar-" + second + "]");

        await this.Click("[otab-button=" + second + "]");
        await this.Sees("[id=sidebar-" + second + "]");
        await this.DoesntSee("[id=sidebar-" + first + "]");

        await this.Reload();
        await this.Sees("[id=sidebar-" + second + "]");
        await this.DoesntSee("[id=sidebar-" + first + "]");
    }
}
