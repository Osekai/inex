import { ArchiveTask } from "./ArchiveTask.js";

// only where it points, clicking it would download the whole version
export class ArchiveDownload extends ArchiveTask {
    async Run() {
        await this.Go("/archive");
        const page = await this.page.locator("[id=home_popular] a").first().getAttribute("href");
        await this.Go(page);

        await this.Sees("[id=version_download] a >> text=\"Download\"");
        const id = page.split("/").pop();
        const name = await this.page.locator("[id=version_version]").innerText();
        const link = await this.page.locator("[id=version_download] a").getAttribute("href");
        if (!link.includes("/version/" + id + "/" + name + ".")) {
            throw new Error("the download of " + name + " goes to " + link);
        }
    }
}
