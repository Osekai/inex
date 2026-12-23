import { plural, t } from "@lingui/core/macro";
import { D2 } from "tirian";
import { GetClub } from "../Utils/Clubs.js";
import { CurrentUser } from "../Utils/User.js";
import { FormatNumber } from "./RankingTypes.js";

function GetScoreGraphTooltip(prefix, value) {
    if (prefix === "level") {
        return t`${value} level`;
    }
    if (prefix === "accuracy") {
        return t`${value} accuracy`;
    }
    if (prefix === "hours") {
        return plural(value, {one: "# hour", other: "# hours"});
    }

    return `${value} ${prefix}`;
}

// how much of the bar each mode gets
function GetScoreGraphWeights(type, values) {
    if (type === "total") {
        return values.map((value) => Math.abs(value));
    }

    function spp(v) {
        const total = v.reduce((a, b) => a + b, 0);
        const mean = total / 4;
        const variance = v.reduce((a, b) => a + (b - mean) ** 2, 0);
        const std = Math.sqrt(variance / 3);
        return Math.max(0, total - 2 * std);
    }

    // weight each mode by 1/spp_gain_per_1pp, modes that contribute most efficiently
    // (closest to mean) get a larger bar, modes dragging the score down get smaller
    const baseline = spp(values);
    return values.map((value, index) => {
        const bumped = [...values];
        bumped[index] += 1;
        const gain = spp(bumped) - baseline;
        return 1 / (gain || 0.0001);
    });
}

function TextColumn(className, data) {
    return D2.Div(className, () => {
        if (data.html === true) {
            D2.StyledText("p", data.content);
        } else {
            D2.Text("p", data.content);
        }
    });
}

// draws a cell for each type of column in RankingTypes.js
export const RankingColumns = {
    "user": (data) => {
        return D2.CustomPlus("a", "coltype-user", {href: "/profiles/" + data.content.ID}, () => {
            D2.Image("pfp", "https://a.ppy.sh/" + data.content.ID, null, "", true);
            D2.Image("flag", "/assets/flags/1x1/" + data.content.Country.toLowerCase() + ".svg", null, "", true);
            D2.Text("p", data.content.Name);
        });
    },
    "text": (data) => {
        return TextColumn("coltype-text", data);
    },
    "text-short": (data) => {
        return TextColumn("coltype-text coltype-text-short", data);
    },
    "ranktext": (data) => {
        return D2.Div("coltype-ranktext", () => {
            D2.Text("p", data.content);
        });
    },
    "medal": (data) => {
        const el = D2.CustomPlus("a", "coltype-medal", {href: "/medals/" + encodeURIComponent(data.content.Name)}, () => {
            D2.Image("medal", "/assets/medals/web/" + data.content.Link, null, "", true);
            D2.Div("medal-name", () => {
                D2.Text("h3", data.content.Name);
                if (data.content.Description) {
                    D2.Text("p", data.content.Description);
                }
            });
        });
        if (data.label) {
            el.setAttribute("tooltip", data.label);
            el.setAttribute("tooltip-cont", data.label);
        }
        return el;
    },
    "scoreGraph": (data) => {
        return D2.Div("coltype-scoregraph", () => {
            const modes = [
                ["standard", "gamemode-osu"],
                ["taiko", "gamemode-taiko"],
                ["catch", "gamemode-catch"],
                ["mania", "gamemode-mania"]
            ];
            // pp and accuracy come as text
            const values = modes.map(([mode]) => Number(data.values[mode]));
            const weights = GetScoreGraphWeights(data.type, values);
            const total = weights.reduce((a, b) => a + b, 0) || 1;

            modes.forEach(([mode, className], index) => {
                const value = data.values[mode];
                const bar = D2.Div(className);
                bar.style.width = (weights[index] / total) * 100 + "%";
                if (data.prefix === "pp") {
                    bar.setAttribute("tooltip", FormatNumber(value) + "pp");
                } else {
                    bar.setAttribute("tooltip", GetScoreGraphTooltip(data.prefix, value));
                }
            });
        });
    },
    "medalClub": (data) => {
        return D2.Div("coltype-medalclub " + GetClub(data.content).className, () => {
            const inner = D2.Div("bar-inner");
            inner.style.width = data.content + "%";
            D2.Text("p", data.content + "%");
        });
    },
    "check": (data) => {
        let icon = "x";
        let tooltip = t`You don't have this medal yet.`;
        if (CurrentUser() === null) {
            icon = "info";
            tooltip = t`Log in to see if you have this medal!`;
        } else if (data.content) {
            icon = "check";
            tooltip = t`You have this medal!`;
        }

        const el = D2.Div("coltype-check tooltip", () => {
            D2.LucideIcon(icon);
        });
        el.setAttribute("tooltip", tooltip);
        return el;
    }
};
