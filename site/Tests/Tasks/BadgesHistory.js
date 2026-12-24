import { TestTask } from "tirian-testing";

export class BadgesHistory extends TestTask {
    async Run() {
        await this.Go("/badges");
        await this.Click("[class~=badges__badge] >> nth=0");
        await this.Sees("[id=badge-sidebar].open");
        const url = this.page.url();

        await this.page.goBack();
        await this.page.waitForURL("**/badges");
        await this.DoesntSee("[id=badge-sidebar].open");

        await this.page.goForward();
        await this.page.waitForURL(url);
        await this.Sees("[id=badge-sidebar].open");
    }
}
