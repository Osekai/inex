import { TestTask } from "tirian-testing";
import { MedalsBeatmapAdd } from "./MedalsBeatmapAdd.js";

export class MedalsBeatmapWrong extends TestTask {
    requires = [MedalsBeatmapAdd];
    timeout = 20000;

    async Add(url) {
        await this.Type("Beatmap URL", url);
        await this.Click("[class~=basic-modal-input] >> text=\"Add\"");
    }

    async Run() {
        await this.Go("/medals/1");
        await this.Sees(this.Result(MedalsBeatmapAdd));
        const beatmaps = this.page.locator("[id=medal_beatmaps] .beatmap");
        const before = await beatmaps.count();

        await this.Click("Add Beatmap");
        // the whole set, not a difficulty
        await this.Add("https://osu.ppy.sh/beatmapsets/1");
        await this.Sees("That's not a link to a beatmap's difficulty");
        await this.Add("https://osu.ppy.sh/b/999999999");
        await this.Sees("osu! doesn't know that beatmap");
        await this.Add("https://osu.ppy.sh/b/75");
        await this.Sees("That beatmap is already here");
        // errors stay until they're clicked
        await this.Click("That beatmap is already here");
        await this.Click("Nevermind");
        await this.DoesntSee("[class~=basic-modal-input]");

        await this.Reload();
        await this.Sees(this.Result(MedalsBeatmapAdd));
        const after = await beatmaps.count();
        if (after !== before) {
            throw new Error("there were " + before + " beatmaps and now there are " + after);
        }
    }
}
