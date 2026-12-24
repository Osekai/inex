import { TestTask } from "tirian-testing";
import { AccountAdmin } from "./AccountAdmin.js";

// nothing in here is saved
export class MedalsEditorPreview extends TestTask {
    requires = [AccountAdmin];

    async Run() {
        await this.Go("/medals/1");
        await this.Sees("[id=medal_solution] >> text=/500 combo/i");
        // the editor comes in later, until then the button does nothing
        await this.page.waitForLoadState("networkidle");

        await this.Click("[id=medal-edit-button]");
        await this.Sees("Edit 500 Combo");
        await this.HasValue("First Achieved By", "431");
        await this.HasValue("Supports Stable", true);
        await this.Type("[class~=cm-content]", "test solution");
        await this.Click("Close without saving");
        await this.DoesntSee("Edit 500 Combo");
        await this.Sees("[id=medal_solution] >> text=/500 combo/i");

        await this.Click("[id=medal-edit-button]");
        await this.Type("[class~=cm-content]", "test solution");
        await this.Type("Mods", "HD,HR");
        await this.Click("Supports Stable");
        await this.Click("Preview Changes");
        await this.Sees("[id=medal_solution] >> text=\"test solution\"");
        await this.Sees("[id=mods] >> text=\"HD\"");
        await this.Sees("[id=mods] >> text=\"HR\"");
        await this.Sees("[id=support-stable].unsupported");
        await this.Sees("You have unsaved medals! : 500 Combo");

        await this.Reload();
        await this.Sees("[id=medal_solution] >> text=/500 combo/i");
        await this.Sees("[id=support-stable]:not(.unsupported)");
        await this.DoesntSee("You have unsaved medals!");
    }
}
