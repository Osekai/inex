import { TestTask } from "tirian-testing";

export class BadgesScroll extends TestTask {
    async Run() {
        await this.Go("/badges");
        await this.Sees("[id=grid].loaded");
        await this.Sees("[id=grid] >> text=/^first awarded /");
        await this.Sees("[id=grid] >> text=/\\d players?$/");
        // the oldest ones, only what's on screen is in the page
        await this.DoesntSee("[id=grid] >> text=/^first awarded .*2013/");

        await this.page.evaluate(() => {
            window.scrollTo(0, document.documentElement.scrollHeight);
        });
        await this.Sees("[id=grid] >> text=/^first awarded .*2013/");
    }
}
