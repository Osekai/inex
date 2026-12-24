import { TestTask } from "tirian-testing";
import { AccountLogin } from "./AccountLogin.js";

const SIDEBAR = "[id=medal-page] > .sidebar";
const BUTTON = "[class~=medals__medal-button]";

// opening a medal at the bottom while achieved ones are hidden, it used to push the whole page up
// the user needs at least one medal, and has to miss enough of them to scroll
export class MedalsFilterBottom extends TestTask {
    requires = [AccountLogin];

    // only the sidebar can scroll, nothing around it
    async NothingMoved() {
        // it scrolls there smoothly
        await this.page.waitForTimeout(1000);
        const moved = await this.page.locator(SIDEBAR).evaluate((node) => {
            for (let parent = node.parentElement; parent !== null; parent = parent.parentElement) {
                if (parent.scrollTop !== 0) {
                    return parent.tagName + " is scrolled by " + parent.scrollTop;
                }
            }
            return null;
        });
        if (moved !== null) {
            throw new Error(moved);
        }
        await this.Sees("[id=medal_search]");
    }

    async Scrolls() {
        const sidebar = this.page.locator(SIDEBAR);
        await sidebar.hover();
        await this.page.mouse.wheel(0, -100000);
        await this.page.waitForFunction((selector) => document.querySelector(selector).scrollTop === 0, SIDEBAR, { timeout: this.timeout });
        await this.page.mouse.wheel(0, 300);
        await this.page.waitForFunction((selector) => document.querySelector(selector).scrollTop > 0, SIDEBAR, { timeout: this.timeout });
    }

    async Run() {
        const size = this.page.viewportSize();
        // short, so there's always something to scroll
        await this.page.setViewportSize({ width: 1280, height: 500 });
        try {
            await this.Go("/medals");
            await this.Sees(BUTTON + ".obtained");
            const missing = await this.page.locator(BUTTON + ":not(.obtained)").last().getAttribute("test");
            const obtained = await this.page.locator(BUTTON + ".obtained").last().getAttribute("test");
            await this.Click("[id=filter-button]");
            await this.Click("Hide Achieved");
            await this.DoesntSee(BUTTON + ".obtained");

            await this.Go("/medals/" + missing.replace("medal-", ""));
            await this.Sees("[test=" + missing + "].active");
            await this.NothingMoved();
            await this.Reload();
            await this.Sees("[test=" + missing + "].active");
            await this.NothingMoved();
            await this.Scrolls();

            // this one isn't in the sidebar at all
            await this.Go("/medals/" + obtained.replace("medal-", ""));
            await this.Sees("[id=medal_obtained]");
            await this.DoesntSee("[test=" + obtained + "]");
            await this.NothingMoved();
            await this.Scrolls();

            await this.Click("[id=filter-button]");
            await this.Click("Show All");
            await this.Sees(BUTTON + ".obtained");
        } finally {
            await this.page.setViewportSize(size);
        }
    }
}
