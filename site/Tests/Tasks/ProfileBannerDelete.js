import { TestTask } from "tirian-testing";
import { ProfileBannerCreate } from "./ProfileBannerCreate.js";
import { ProfileBannerTheme } from "./ProfileBannerTheme.js";

export class ProfileBannerDelete extends TestTask {
    requires = [ProfileBannerCreate];
    undoes = [ProfileBannerCreate, ProfileBannerTheme];
    timeout = 20000;

    async Run() {
        await this.Go("/profiles/" + this.user + "?page=banners");
        await this.Click("[class~=banner-list] >> text=\"test banner\"");
        await this.Click("[class~=banner-editor-buttons] >> text=\"Delete\"");
        await this.Click("[class~=basic-modal] >> text=\"Delete\"");
        await this.DoesntSee("[class~=banner-list] >> text=\"test banner\"");

        await this.Reload();
        await this.Sees("Create Banner");
        await this.DoesntSee("[class~=banner-list] >> text=\"test banner\"");
    }
}
