import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

export class ProfileTimelineAdd extends TestTask {
    requires = [AccountLogin];

    async Run() {
        await this.Go("/profiles/" + this.user);
        // the middle of it, so halfway between joining and today
        await this.Click("[class~=timeline-track]");
        await this.Click("[class~=timeline-editor] >> text=\"Add\"");
        await this.Sees("Write something first!");

        await this.Type("Got my first 727pp play!", "test event");
        await this.Click("[class~=timeline-editor] >> text=\"Add\"");
        await this.Sees("[class~=timeline-entry] >> text=\"test event\"");

        await this.Reload();
        await this.Click("[class~=timeline-dot]");
        await this.Sees("[class~=timeline-entry] >> text=\"test event\"");
    }
}
