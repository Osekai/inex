import { TestTask } from "tirian-testing";

// asks discord if the invites still work
export class HomeDiscordLinks extends TestTask {
    async Run() {
        await this.Go("/");
        await this.Sees("[class~=panel-help] a[href^=\"https://discord.gg/\"]");
        const links = await this.page.locator("a[href^=\"https://discord.gg/\"]").evaluateAll((nodes) => {
            return nodes.map((node) => node.href);
        });

        for (const link of new Set(links)) {
            const code = link.split("/").pop();
            const response = await this.page.request.get("https://discord.com/api/v10/invites/" + code);
            if (response.status() !== 200) {
                throw new Error(link + " doesn't work, discord answered " + response.status());
            }
        }
    }
}
