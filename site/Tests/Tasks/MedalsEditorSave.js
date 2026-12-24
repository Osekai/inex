import { TestTask } from "tirian-testing";
import { AccountAdmin } from "./AccountAdmin.js";

// gives 500 Combo a mod and takes it away again
export class MedalsEditorSave extends TestTask {
    requires = [AccountAdmin];
    // saving also gets packs without a length from osu!
    timeout = 60000;

    // everything else about it, saving sends all of it
    async Others() {
        return await this.page.locator("script[page-data=medals]").evaluate((node) => {
            const medal = JSON.parse(node.textContent).find((row) => row.Medal_ID === 1);
            delete medal.Mods;
            return JSON.stringify(medal);
        });
    }

    async Save(mods) {
        await this.Go("/medals/1");
        // the editor comes in later, until then the button does nothing
        await this.page.waitForLoadState("networkidle");
        await this.Click("[id=medal-edit-button]");
        await this.Type("Mods", mods);
        await this.Click("Save Changes");
        await this.Sees("Saved 500 Combo");
        await this.Reload();
        await this.Sees("[id=medal_name] >> text=\"500 Combo\"");
    }

    async Run() {
        await this.Go("/medals/1");
        const before = await this.Others();

        try {
            await this.Save("EZ");
            await this.Sees("[id=mods] >> text=\"EZ\"");
        } finally {
            // it works with any mods, so it never has one
            await this.Save("");
        }
        await this.DoesntSee("[id=mods]");

        const after = await this.Others();
        if (after !== before) {
            throw new Error("saving changed more than the mods, from " + before + " to " + after);
        }
    }
}
