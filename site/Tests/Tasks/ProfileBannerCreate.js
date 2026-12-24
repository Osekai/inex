import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

export class ProfileBannerCreate extends TestTask {
    requires = [AccountLogin];
    // every preview is a page of its own
    timeout = 20000;

    async Run() {
        await this.Go("/profiles/" + this.user + "?page=banners");
        await this.Click("Create Banner");
        await this.Click("[class~=banner-create] >> text=\"Medal Scoreboard\"");

        await this.Type("[class~=banner-editor-header] input", "test banner");
        await this.Click("[class~=banner-editor-header] .osekai-gamemode-taiko");
        await this.Click("[class~=banner-editor-inputs] >> text=\"Club\"");
        await this.Click("Custom");
        await this.Type("[class~=colour-picker-input-outer] input", "#123456");
        // it only takes the colour on enter, and the picker opens over everything else
        await this.page.keyboard.press("Enter");
        await this.Sees("[class~=colour-picker-dropdown].jsdropdown-open");
        await this.page.keyboard.press("Escape");

        const id = await this.page.locator("[class~=banner-list-item].selected").getAttribute("data-id");
        await this.Click("Raw Link");
        await this.HasValue("[class~=banner-link-text]", "https://imagepier.osekai.net/banner/" + this.user + "/" + id + ".png");

        await this.Click("[class~=banner-editor-buttons] >> text=\"Save\"");
        await this.Sees("Saved your banner!");

        await this.Reload();
        await this.Click("[class~=banner-list] >> text=\"test banner\"");
        await this.HasValue("[class~=banner-editor-header] input", "test banner");
        await this.HasValue("[class~=colour-picker-input-outer] input", "#123456");
        await this.Sees("[class~=banner-editor-header] .active .osekai-gamemode-taiko");

        // the banner by itself, what people post
        await this.Go("/profiles/banner/" + id + "/html");
        await this.Sees("[id=banner]");
        await this.ImageLoaded("[class~=pb-pfp]");
    }
}
