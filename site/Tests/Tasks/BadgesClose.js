import { TestTask } from "tirian-testing";

export class BadgesClose extends TestTask {
    async Run() {
        // the button, and next to the sidebar
        for (const target of ["[id=close-sidebar]", "[id=close-sidebar-2]"]) {
            await this.Go("/badges/owc2011");
            await this.Sees("[id=badge-sidebar].open");
            await this.Click(target);
            await this.page.waitForURL("**/badges");
            await this.DoesntSee("[id=badge-sidebar].open");
        }

        await this.Reload();
        await this.Sees("[id=grid].loaded");
        await this.DoesntSee("[id=badge-sidebar].open");
    }
}
