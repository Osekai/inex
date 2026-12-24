import { TestTask } from "tirian-testing";

// what the other Rankings tasks share, it does nothing by itself
export class RankingsTask extends TestTask {
    // some of them go through every user
    timeout = 30000;

    // waits for the table and returns what's in it
    async Rows() {
        await this.Sees("[class~=ranking-table] tbody tr");
        const rows = await this.page.locator(".ranking-table tbody tr").evaluateAll((elements) => {
            return elements.map((element) => {
                const Text = (selector) => {
                    return element.querySelector(selector)?.innerText.trim() ?? null;
                };
                const flag = element.querySelector(".coltype-user .flag");
                return {
                    rank: Text(".coltype-ranktext"),
                    // the link can go to osu! instead, it ends in the id too
                    id: Number(element.querySelector(".coltype-user")?.getAttribute("href").split("/").pop()),
                    name: Text(".coltype-user p"),
                    // lazy images don't have a src yet
                    flag: flag?.getAttribute("data-src") ?? flag?.getAttribute("src"),
                    medal: Text(".coltype-medal h3"),
                    texts: [...element.querySelectorAll(".coltype-text")].map((text) => text.innerText.trim()),
                };
            });
        });
        for (const row of rows) {
            // playtime doesn't have one
            if (row.rank !== null) {
                row.rank = Number(row.rank.replace("#", ""));
            }
        }
        return rows;
    }

    // "1,234pp" is 1234, and "2 days, 1 hour" is in minutes
    Value(text) {
        const minutes = { day: 1440, hour: 60, minute: 1 };
        let time = null;
        for (const [, amount, unit] of text.matchAll(/([\d,]+) (day|hour|minute)/g)) {
            time = (time ?? 0) + Number(amount.replaceAll(",", "")) * minutes[unit];
        }
        if (time !== null) {
            return time;
        }
        return Number(text.replace(/[^\d.]/g, ""));
    }

    // counts up from #1, with the most on top
    CheckOrder(rows) {
        for (let i = 0; i < rows.length; i++) {
            if (rows[i].rank !== null && rows[i].rank !== i + 1) {
                throw new Error("#" + (i + 1) + " says it's #" + rows[i].rank);
            }
            if (i > 0 && this.Value(rows[i].texts[0]) > this.Value(rows[i - 1].texts[0])) {
                throw new Error(rows[i].name + " has " + rows[i].texts[0] + " but is under " + rows[i - 1].texts[0]);
            }
        }
    }

    CheckSame(before, after) {
        if (JSON.stringify(before) !== JSON.stringify(after)) {
            throw new Error("the rows aren't the same ones as before");
        }
    }

    // null for when it shouldn't be in there
    async SeesParam(key, value) {
        await this.page.waitForURL((url) => url.searchParams.get(key) === value, { timeout: this.timeout });
    }

    async SearchBy(column) {
        await this.Click("[id=searchtype-dropdown] button");
        await this.Click("[class~=dropdown-inner] >> text=\"" + column + "\"");
        // it loads again, and doesn't listen to anything else until that's done
        await this.Rows();
    }

    async Search(text) {
        await this.Type("Search", text);
        await this.page.keyboard.press("Enter");
        let param = text;
        if (text === "") {
            param = null;
        }
        await this.SeesParam("q", param);
    }
}
