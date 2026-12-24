import { RankingsTask } from "./RankingsTask.js";

export class RankingsMobile extends RankingsTask {
    async Run() {
        const size = this.page.viewportSize();
        await this.page.setViewportSize({ width: 500, height: 900 });
        try {
            await this.Go("/rankings/badges");
            await this.Rows();
            await this.DoesntSee("[page-button=subscribers]");

            await this.Click("[id=pages-toggle]");
            await this.Click("[page-button=subscribers]");
            await this.page.waitForURL("**/rankings/subscribers**", { timeout: this.timeout });
            await this.Sees("[id=pages-toggle-text]:text-is(\"Mappers / Subscribers\")");
            await this.Rows();
        } finally {
            await this.page.setViewportSize(size);
        }
    }
}
