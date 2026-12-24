import { TestTask } from "tirian-testing";
import { ProfileBannerCreate } from "./ProfileBannerCreate.js";

export class ProfileBannerTheme extends TestTask {
    requires = [ProfileBannerCreate];
    timeout = 20000;

    async Run() {
        await this.Go("/profiles/" + this.user + "?page=banners");
        await this.Click("[class~=banner-list] >> text=\"test banner\"");
        await this.Click("[class~=banner-theme-select]");
        await this.Click("[class~=banner-create] >> text=\"Eclipse Banner\"");

        await this.Click("[class~=banner-editor-inputs] >> text=\"Club\"");
        await this.Click("Gradient");
        await this.Type("[class~=banner-editor-inputs] input[type=number]", "90");
        await this.Click("[class~=banner-editor-buttons] >> text=\"Save\"");
        await this.Sees("Saved your banner!");

        await this.Reload();
        await this.Sees("using theme Eclipse Banner");
        await this.Click("[class~=banner-list] >> text=\"test banner\"");
        await this.HasValue("[class~=banner-editor-inputs] input[type=number]", "90");
    }
}
