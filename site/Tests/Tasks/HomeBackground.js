import { TestTask } from "tirian-testing";

// the background used to stay small after shrinking the window
export class HomeBackground extends TestTask {
    // without webgl there's a picture instead
    async Fits() {
        await this.page.waitForFunction(() => {
            let background = document.querySelector("#unicorn-holder canvas");
            if (document.body.classList.contains("saros-loaded-fail")) {
                background = document.querySelector(".saros-header-fallback");
            }
            const rect = background.getBoundingClientRect();
            const width = document.documentElement.clientWidth;
            return Math.abs(rect.width - width) <= 1 && Math.abs(rect.height - window.innerHeight) <= 1;
        }, null, { timeout: this.timeout });
    }

    async Run() {
        const size = this.page.viewportSize();
        await this.Go("/");
        // the scene can take a while
        await this.page.waitForFunction(() => document.body.classList.contains("saros-loaded"), null, { timeout: this.timeout * 3 });
        try {
            this.step = "the background at full size";
            await this.Fits();
            this.step = "the background after shrinking";
            await this.page.setViewportSize({ width: 800, height: 600 });
            await this.Fits();
            this.step = "the background after growing back";
            await this.page.setViewportSize(size);
            await this.Fits();
            this.step = null;
        } finally {
            await this.page.setViewportSize(size);
        }
    }
}
