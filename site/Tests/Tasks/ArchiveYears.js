import { ArchiveTask } from "./ArchiveTask.js";

// the oldest year, it's at the bottom of the list
export class ArchiveYears extends ArchiveTask {
    async Run() {
        await this.Go("/archive");
        await this.Sees("[id=archive-years] a");
        const group = await this.page.locator("[class~=archive-pages] a").first().getAttribute("otab-button");
        const section = await this.page.locator("[id=sidebar-" + group + "] .archive-year").last().getAttribute("id");
        const button = "[id=archive-years] a >> nth=-1";
        const year = await this.page.locator(button).innerText();
        if (!section.endsWith(year.replace("'", ""))) {
            throw new Error("the last year is " + year + " but the list ends with " + section);
        }

        await this.Click(button);
        // it scrolls there slowly
        await this.page.waitForFunction((id) => {
            const element = document.getElementById(id);
            const list = element.parentElement.getBoundingClientRect();
            const top = element.getBoundingClientRect().top;
            return top >= list.top - 1 && top < list.bottom;
        }, section, { timeout: this.timeout });
    }
}
