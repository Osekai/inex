import { TestTask } from "tirian-testing";

const BADGE = "[class~=badges__badge]";

// from one badge to another, the sidebar only fits next to the grid on a wide screen
export class BadgesSwitch extends TestTask {
    async Open(index) {
        const title = await this.page.locator(BADGE + " h1").nth(index).textContent();
        await this.Click(BADGE + " >> nth=" + index);
        await this.Sees("[id=badge-sidebar].open [id=badge-description] >> text=" + JSON.stringify(title));
    }

    async Run() {
        const size = this.page.viewportSize();
        await this.page.setViewportSize({ width: 1600, height: 900 });
        try {
            await this.Go("/badges");
            await this.Sees("[id=grid].loaded");
            await this.Open(0);
            await this.Open(1);

            const active = await this.page.locator(BADGE + ".active").count();
            if (active !== 1) {
                throw new Error(active + " badges are active");
            }

            // the open one again closes it
            await this.Click(BADGE + ".active");
            await this.page.waitForURL("**/badges");
            await this.DoesntSee("[id=badge-sidebar].open");
            await this.DoesntSee(BADGE + ".active");
        } finally {
            await this.page.setViewportSize(size);
        }
    }
}
