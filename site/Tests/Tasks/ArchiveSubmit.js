import { AccountLogin } from "./AccountLogin.js";
import { ArchiveTask } from "./ArchiveTask.js";

const MODAL = "[class~=archive-submit-modal]";

export class ArchiveSubmit extends ArchiveTask {
    requires = [AccountLogin];

    async Run() {
        const link = MODAL + " .input-with-text:has-text(\"Download link\") input";
        const submit = MODAL + " >> text=\"Submit\"";

        await this.Go("/archive");
        await this.Click("Submit a version");
        await this.Click(MODAL + " >> text=\"Cancel\"");
        await this.DoesntSee(MODAL);

        await this.Click("Submit a version");
        await this.Click(submit);
        await this.Refused("Please give it a name");

        await this.Type(MODAL + " .input-with-text:has-text(\"Version\") input", "test submission");
        await this.Type(link, "test link");
        await this.Click(submit);
        await this.Refused("Please give a valid link to the download");

        await this.Type(link, "https://example.com/test.zip");
        await this.Type(MODAL + " textarea", "test description");
        await this.Click(submit);
        await this.Sees("Thanks! We'll take a look soon.");
        await this.DoesntSee(MODAL);
    }
}
