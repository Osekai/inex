import { TestTask } from "tirian-testing";

const SEARCH = "[id=medal_search]";

export class MedalsSearch extends TestTask {
    async Run() {
        await this.Go("/medals");
        await this.Sees("[test=medal-3]");
        await this.Type(SEARCH, "500 combo");
        await this.Sees("[test=medal-1]");
        await this.DoesntSee("[test=medal-3]");

        // only in its instructions, quotes are for names
        await this.Type(SEARCH, "hard rock");
        await this.Sees("[test=medal-121]");
        await this.DoesntSee("[test=medal-1]");
        await this.Type(SEARCH, "\"hard rock\"");
        await this.DoesntSee("[test=medal-121]");

        await this.Type(SEARCH, "@mods=hr");
        await this.Sees("[test=medal-121]");
        await this.DoesntSee("[test=medal-1]");

        await this.Type(SEARCH, "no medal is called this");
        await this.Sees("Can't find that medal!");

        await this.Click("[id=medal_search_clear]");
        await this.HasValue(SEARCH, "");
        await this.Sees("[test=medal-1]");
        await this.Sees("[test=medal-3]");
        await this.DoesntSee("Can't find that medal!");
    }
}
