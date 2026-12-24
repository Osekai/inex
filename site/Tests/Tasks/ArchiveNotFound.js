import { ArchiveTask } from "./ArchiveTask.js";

export class ArchiveNotFound extends ArchiveTask {
    async Run() {
        await this.Go("/archive/99999999");
        await this.Sees("[id=home_stats]");
        await this.DoesntSee("[id=version_version]");

        const response = await this.page.goto(this.run.url + "/archive/nothing");
        if (response.status() !== 404) {
            throw new Error("/archive/nothing answered " + response.status() + " and not 404");
        }
        await this.Sees("[class~=e404]");
    }
}
