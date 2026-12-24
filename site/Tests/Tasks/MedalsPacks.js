import { TestTask } from "tirian-testing";

export class MedalsPacks extends TestTask {
    async Run() {
        await this.Go("/medals/7");
        await this.Sees("[id=medal_name] >> text=\"Video Game Pack vol.1\"");
        await this.Sees("[id=medal_beatmaps] .pack >> text=/Video Game Pack/");
        await this.Sees("[id=medal_beatmaps] .pack >> text=/^\\d+ maps$/");
        await this.Sees("[id=medal_beatmaps] .pack a[href^=\"https://osu.ppy.sh/beatmaps/packs/\"]");
        await this.DoesntSee("[id=medal_beatmaps_add]");
    }
}
