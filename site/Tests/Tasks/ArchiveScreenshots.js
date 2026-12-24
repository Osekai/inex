import { ArchiveTask } from "./ArchiveTask.js";

export class ArchiveScreenshots extends ArchiveTask {
    async Run() {
        await this.Go("/archive");
        const button = this.page.locator("[id^=sidebar-group-] [version-button-id]:has(img.thumb)").first();
        await this.Go("/archive/" + await button.getAttribute("version-button-id"));

        const slide = "[class~=archive-carousel-slide].active";
        await this.ImageLoaded(slide + " img");
        await this.Sees("[class~=archive-carousel-dots] .dot.active");

        // some versions only have one
        if (await this.page.locator("[class~=archive-carousel-dots] .dot").count() > 1) {
            await this.Click("[class~=archive-carousel-dots] .dot:nth-child(2)");
            await this.Sees("[class~=archive-carousel-dots] .dot:nth-child(2).active");
            await this.Sees("[class~=archive-carousel-slide]:nth-child(2).active");
        }

        await this.Click(slide);
        await this.Sees("[class~=pswp]");
        // it ignores escape while it's still opening
        await this.page.waitForTimeout(1000);
        await this.page.keyboard.press("Escape");
        await this.DoesntSee("[class~=pswp]");
    }
}
