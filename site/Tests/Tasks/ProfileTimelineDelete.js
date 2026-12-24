import { TestTask } from "tirian-testing";
import { ProfileTimelineAdd } from "./ProfileTimelineAdd.js";
import { ProfileTimelineEdit } from "./ProfileTimelineEdit.js";

export class ProfileTimelineDelete extends TestTask {
    requires = [ProfileTimelineAdd];
    undoes = [ProfileTimelineAdd, ProfileTimelineEdit];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Click("[class~=timeline-dot]");
        await this.Click("[test=timeline-delete]");
        await this.Click("[class~=basic-modal] >> text=\"Delete\"");
        await this.Sees("You don't have any items on your timeline yet");

        await this.Reload();
        await this.Sees("You don't have any items on your timeline yet");
    }
}
