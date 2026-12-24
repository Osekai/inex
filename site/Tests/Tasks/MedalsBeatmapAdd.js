import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

// the first map on osu!, returns the selector for it
export class MedalsBeatmapAdd extends TestTask {
    requires = [AccountLogin];
    // asks osu! about it
    timeout = 20000;

    async Run() {
        const beatmap = "[class~=beatmap]:has(a[href=\"https://osu.ppy.sh/b/75\"])";
        await this.Go("/medals/1");
        await this.Sees("[id=medal_beatmaps] .beatmap");
        await this.DoesntSee(beatmap);

        await this.Click("Add Beatmap");
        await this.Type("Beatmap URL", "https://osu.ppy.sh/beatmapsets/1#osu/75");
        await this.Type("Note (optional)", "test note");
        await this.Click("[class~=basic-modal-input] >> text=\"Add\"");
        await this.Sees("Added beatmap!");
        await this.Sees(beatmap + " >> text=\"DISCO PRINCE\"");

        await this.Reload();
        await this.Sees(beatmap + " >> text=\"DISCO PRINCE\"");
        await this.Sees(beatmap + " >> text=\"test note\"");
        return beatmap;
    }
}
