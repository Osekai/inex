import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

const OBTAINED = "[class~=medals__medal-button].obtained";
const MISSING = "[class~=medals__medal-button]:not(.obtained)";

// the user needs at least one medal, and can't have every medal
export class MedalsFilter extends TestTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/medals");
        await this.Sees(OBTAINED);
        await this.Sees(MISSING);

        await this.Click("[id=filter-button]");
        await this.Click("Hide Achieved");
        await this.DoesntSee(OBTAINED);
        await this.Sees(MISSING);
        await this.Reload();
        await this.Sees(MISSING);
        await this.DoesntSee(OBTAINED);

        await this.Click("[id=filter-button]");
        await this.Click("Mark Achieved");
        await this.Sees("[id=medal-page].filter-obtained .medals__medal-button.obtained");

        await this.Click("[id=filter-button]");
        await this.Click("Show All");
        await this.Sees("[id=medal-page]:not(.filter-obtained) .medals__medal-button.obtained");
    }
}
