import { TestTask } from "tirian-testing";

const GROUP = "[class~=medals__medal-section]:has([test=medal-1])";
// has no height when it's closed
const MEDALS = GROUP + " > .medals__collapsible";

export class MedalsCollapse extends TestTask {
    async Run() {
        await this.Go("/medals");
        await this.Sees(MEDALS);
        await this.Click("Skill & Dedication");
        await this.Sees(GROUP + ".collapsed");
        await this.DoesntSee(MEDALS);

        await this.Reload();
        await this.Sees(GROUP + ".collapsed");
        await this.DoesntSee(MEDALS);

        // a link to a medal in it opens it for now
        await this.Go("/medals/1");
        await this.Sees(MEDALS);

        await this.Go("/medals");
        await this.Sees(GROUP + ".collapsed");
        await this.DoesntSee(MEDALS);
        await this.Click("Skill & Dedication");
        await this.Sees(MEDALS);
        await this.Reload();
        await this.Sees(GROUP + ":not(.collapsed)");
        await this.Sees(MEDALS);
    }
}
