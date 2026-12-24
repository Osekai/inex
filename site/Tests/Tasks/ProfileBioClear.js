import { TestTask } from "tirian-testing";
import { ProfileBioSet } from "./ProfileBioSet.js";

export class ProfileBioClear extends TestTask {
    requires = [ProfileBioSet];
    undoes = [ProfileBioSet];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Click("[pr-el=bio-edit]");
        await this.Type("[pr-el=bio-editor] .toastui-editor-md-container .ProseMirror", "");
        await this.Click("[pr-el=bio-editor] >> text=\"Save\"");
        await this.Sees("You haven't written a bio yet");

        await this.Reload();
        await this.Sees("You haven't written a bio yet");
    }
}
