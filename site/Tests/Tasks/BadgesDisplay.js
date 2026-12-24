import { TestTask } from "tirian-testing";

const NORMAL = "[class~=display-toggle]:has([data-lucide=layout-grid])";
const COMPACT = "[class~=display-toggle]:has([data-lucide=grid-3x3])";
const TITLE = "[class~=badges__badge] h1";

export class BadgesDisplay extends TestTask {
    async Run() {
        await this.Go("/badges");
        await this.Sees(TITLE);

        await this.Click(COMPACT);
        await this.Sees("[id=grid].compact [class~=badges__badge]");
        await this.DoesntSee(TITLE);

        await this.Reload();
        await this.Sees(COMPACT + ".enabled");
        await this.Sees("[id=grid].compact [class~=badges__badge]");
        await this.DoesntSee(TITLE);

        await this.Click(NORMAL);
        await this.Sees(TITLE);
        await this.Reload();
        await this.Sees(NORMAL + ".enabled");
        await this.Sees(TITLE);
    }
}
