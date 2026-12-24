import { TestTask } from "tirian-testing";
import { ProfileTimelineAdd } from "./ProfileTimelineAdd.js";

export class ProfileTimelineEdit extends TestTask {
    requires = [ProfileTimelineAdd];

    async Run() {
        await this.Go("/profiles/" + this.user);
        await this.Click("[class~=timeline-dot]");
        await this.Click("[test=timeline-edit]");
        await this.Type("Got my first 727pp play!", "test edit");
        await this.Click("[class~=timeline-editor] >> text=\"Save\"");
        await this.Sees("[class~=timeline-entry] >> text=\"test edit\"");

        await this.Reload();
        await this.Click("[class~=timeline-dot]");
        await this.Sees("[class~=timeline-entry] >> text=\"test edit\"");
    }
}
