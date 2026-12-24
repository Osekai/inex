import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

export class ProfileBioSet extends TestTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Click("[pr-el=bio-edit]");
        await this.Type("[pr-el=bio-editor] .toastui-editor-md-container .ProseMirror", "test **bio**");
        await this.Click("[pr-el=bio-editor] >> text=\"Save\"");
        // bold, so the markdown got rendered
        await this.Sees("[pr-el=bio-content] strong >> text=\"bio\"");

        await this.Reload();
        await this.Sees("[pr-el=bio-content] strong >> text=\"bio\"");
    }
}
