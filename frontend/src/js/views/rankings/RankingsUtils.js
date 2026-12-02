import {D2} from "../../utils/d2";
import {Clubs} from "../../utils/clubs";
import {formatPlayTime} from "../../utils/time";
import {t, plural} from "@lingui/core/macro";

function formatNumber(value, decimals = 0) {
    return Number(value).toLocaleString(undefined, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

// categories, type names, options and search columns are keys, these map them to what is shown
export function getCategoryLabel(category) {
    const labels = {
        "Medals": t`Medals`,
        "Mappers": t`Mappers`,
        "Badges": t`Badges`
    };

    return labels[category] ?? category;
}

export function getTypeName(key) {
    const names = {
        "medals_users": t`Users`,
        "medals_rarity": t`Rarity`,
        "pp": "PP",
        "level": t`Level`,
        "accuracy": t`Accuracy`,
        "replays": t`Replays`,
        "mapsets": t`Mapsets`,
        "subscribers": t`Subscribers`,
        "badges": t`Badges`,
        "playtime": t`Playtime`
    };

    return names[key] ?? key;
}

export function getOptionLabel(key) {
    const labels = {
        "stdev": t`Standard Deviation`,
        "total": t`Total`,
        "ranked": "Ranked",
        "loved": "Loved"
    };

    return labels[key] ?? key;
}

export function getSearchableLabel(key) {
    const labels = {
        "Username": t`Username`,
        "User ID": t`User ID`,
        "Rarest Medal": t`Rarest Medal`,
        "Country": t`Country`,
        "Medal Name": t`Medal Name`
    };

    return labels[key] ?? key;
}

function getScoreGraphTooltip(prefix, value) {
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

export const helpers = {
    "stdev": {
        "type": "toggle",
        "options": {
            "stdev": {},
            "total": {}
        }
    },

    "user": {
        "type": "user",
        "data": (data) => {
            return {
                "content": {
                    "ID": data.ID,
                    "Name": data.Name,
                    "Country": data.Country_Code
                },
            }
        },
    },
    "rank": {
        "type": "ranktext",
        "data": (data) => {
            return {
                "label": t`Rank`,
                "content": "#" + data.Rank
            }
        },
    },
}


export const types = {

    "medals_users": {
        "category": "Medals",
        "icon": "users",
        "searchable": [
            "Username",
            "User ID",
            "Rarest Medal",
            "Country"
        ],
        "columns": [
            helpers.rank,
            helpers.user,
            {
                "type": "text",
                "data": (data) => {
                    const medalCount = Number(data.Count_Medals);
                    return {
                        "label": t`Medals`,
                        "content": plural(medalCount, {one: "# medal", other: "# medals"})
                    }
                }
            },
            {
                "type": "medal",
                "data": (data) => {
                    return {
                        "label": t`Rarest Medal`,
                        "content": data.Medal_Data
                    }
                }
            },
            {
                "type": "medalClub",
                "data": (data) => {
                    return {
                        "label": t`Club`,
                        "content": data.Medal_Percentage
                    }
                }
            }
        ]
    },

    "medals_rarity": {
        "category": "Medals",
        "icon": "star",
        "searchable": ["Medal Name"],
        "columns": [
            helpers.rank,
            {
                "type": "check",
                "data": (data) => {
                    return {
                        "label": " ",
                        "content": data.Achieved
                    }
                }
            },
            {
                "type": "medal",
                "data": (data) => {
                    return {
                        "label": null,
                        "content": data
                    }
                },
                "fill": true
            },
            {
                "type": "text",
                "data": (data) => {
                    return {
                        "label": t`Group`,
                        "content": `<i class="icon-gamemode-${data.Gamemode}"></i>` + data.Grouping,
                        "html": true
                    }
                }
            },
            {
                "type": "text",
                "data": (data) => {
                    return {
                        "label": t`held by`,
                        "content": "<strong>" + (data.Frequency * 100).toFixed(6) + "%</strong>",
                        "html": true
                    }
                }
            },
            {
                "type": "text",
                "data": (data) => {
                    return {
                        "label": t`users`,
                        "content": formatNumber(data.Count_Achieved_By)
                    }
                }
            }
        ]
    },

    "pp": {
        "category": "All Mode",
        "icon": "area-chart",
        "searchable": [
            "Username",
            "User ID",
            "Country"
        ],
        "options": {
            "type": helpers.stdev
        },
        "columns": [
            helpers.rank,
            helpers.user,
            {
                "type": "text",
                "data": (data, options) => {
                    return {
                        "label": (options.type === "total" ? t({message: "total pp", comment: "pp is an osu! term, keep it in English"}) : t({message: "standard deviated pp", comment: "pp is an osu! term, keep it in English"})),
                        "content": formatNumber(options.type === "total" ? data.PP_Total : data.PP_Stdev) + "pp",
                        "labelPosition": "after"
                    }
                }
            },
            {
                "type": "text",
                "data": (data, options) => {
                    return {
                        "label": (options.type === "total" ? t({message: "standard deviated pp", comment: "pp is an osu! term, keep it in English"}) : t({message: "total pp", comment: "pp is an osu! term, keep it in English"})),
                        "content": formatNumber(options.type === "total" ? data.PP_Stdev : data.PP_Total) + "pp",
                        "labelPosition": "after"
                    }
                }
            },
            {
                "type": "scoreGraph",
                "data": (data, options) => {
                    return {
                        "type": options.type,
                        "values": {
                            "standard": data.PP_Standard,
                            "taiko": data.PP_Taiko,
                            "mania": data.PP_Mania,
                            "catch": data.PP_Catch
                        },
                        "prefix": "pp"
                    }
                }
            }
        ]
    },

    "level": {
        "category": "All Mode",
        "icon": "hexagon",
        "searchable": [
            "Username",
            "User ID",
            "Country"
        ],
        "options": {
            "type": helpers.stdev
        },
        "columns": [
            helpers.rank,
            helpers.user,
            {
                "type": "text",
                "data": (data, options) => {
                    return {
                        "label": (options.type === "total" ? t`total level` : t`standard deviated level`),
                        "content": formatNumber(options.type === "total" ? data.Level_Total : data.Level_Stdev, 2),
                        "labelPosition": "after"
                    }
                }
            },
            {
                "type": "scoreGraph",
                "data": (data, options) => {
                    return {
                        "type": options.type,
                        "values": {
                            "standard": data.Level_Standard,
                            "taiko": data.Level_Taiko,
                            "mania": data.Level_Mania,
                            "catch": data.Level_Catch
                        },
                        "prefix": "level"
                    }
                }
            }
        ]
    },

    "accuracy": {
        "category": "All Mode",
        "icon": "target",
        "searchable": [
            "Username",
            "User ID",
            "Country"
        ],
        "options": {
            "type": helpers.stdev
        },
        "columns": [
            helpers.rank,
            helpers.user,
            {
                "type": "text",
                "data": (data, options) => {
                    let label = (options.type === "total" ? t`total accuracy` : t`standard deviated accuracy`);
                    return {
                        "label": label,
                        "content": (options.type === "total" ? data.Accuracy_Total : data.Accuracy_Stdev)
                    }
                }
            },
            {
                "type": "scoreGraph",
                "data": (data, options) => {
                    return {
                        "type": options.type,
                        "values": {
                            "standard": data.Accuracy_Standard,
                            "taiko": data.Accuracy_Taiko,
                            "mania": data.Accuracy_Mania,
                            "catch": data.Accuracy_Catch
                        },
                        "prefix": "accuracy"
                    }
                }
            }
        ]
    },

    "replays": {
        "category": "All Mode",
        "icon": "rotate-ccw",
        "searchable": [
            "Username",
            "User ID",
            "Country"
        ],
        "columns": [
            helpers.rank,
            helpers.user,
            {
                "type": "text",
                "data": (data) => {
                    const replayCount = Number(data.Count_Replays_Watched);
                    return {
                        "label": t`replays watched`,
                        "content": plural(replayCount, {one: "# replay watched", other: "# replays watched"})
                    }
                }
            }
        ]
    },

    "mapsets": {
        "category": "Mappers",
        "icon": "map",
        "searchable": [
            "Username",
            "User ID",
            "Country"
        ],
        "options": {
            "type": {
                "type": "toggle",
                "options": {
                    "ranked": {},
                    "loved": {}
                }
            }
        },
        "columns": [
            helpers.rank,
            helpers.user,
            {
                "type": "text",
                "data": (data, options) => {
                    const rankedCount = Number(data.Count_Maps_Ranked);
                    const lovedCount = Number(data.Count_Maps_Loved);
                    return {
                        "label": (options.type === "ranked" ? t({message: "ranked maps", comment: "Ranked and Loved are osu! beatmap statuses, keep them in English"}) : t({message: "loved maps", comment: "Ranked and Loved are osu! beatmap statuses, keep them in English"})),
                        "content": (options.type === "ranked" ? t({message: plural(rankedCount, {one: "# ranked map", other: "# ranked maps"}), comment: "Ranked and Loved are osu! beatmap statuses, keep them in English"}) : t({message: plural(lovedCount, {one: "# loved map", other: "# loved maps"}), comment: "Ranked and Loved are osu! beatmap statuses, keep them in English"}))
                    }
                }
            }
        ]
    },

    "subscribers": {
        "category": "Mappers",
        "icon": "user-plus",
        "searchable": [
            "Username",
            "User ID",
            "Country"
        ],
        "columns": [
            helpers.rank,
            helpers.user,
            {
                "type": "text",
                "data": (data) => {
                    const subscriberCount = Number(data.Count_Subscribers);
                    return {
                        "label": t`subscribers`,
                        "content": plural(subscriberCount, {one: "# subscriber", other: "# subscribers"})
                    }
                }
            }
        ]
    },

    "badges": {
        "category": "Badges",
        "icon": "award",
        "searchable": [
            "Username",
            "User ID",
            "Country"
        ],
        "columns": [
            helpers.rank,
            helpers.user,
            {
                "type": "text",
                "data": (data) => {
                    const badgeCount = Number(data.Count_Badges);
                    return {
                        "label": t`badges`,
                        "content": plural(badgeCount, {one: "# badge", other: "# badges"})
                    }
                }
            }
        ]
    },

    "playtime": {
        "category": "All Mode",
        "icon": "clock-o",
        "searchable": [
            "Username",
            "User ID",
            "Country"
        ],
        "options": {
            "type": helpers.stdev
        },
        "columns": [
            helpers.user,
            {
                "type": "text",
                "data": (data, options) => {
                    const stdevHours = Math.round(data.Play_Time_Stdev / 60);
                    return {
                        "label": t`playtime`,
                        "content": options.type === "total"
                            ? formatPlayTime(data.Play_Time_Total)
                            : plural(stdevHours, {one: "# hour", other: "# hours"})
                    }
                }
            },
            {
                "type": "scoreGraph",
                "data": (data, options) => {
                    return {
                        "type": options.type,
                        "values": {
                            "standard": Math.round(data.Play_Time_Standard/60/60),
                            "taiko": Math.round(data.Play_Time_Taiko/60/60),
                            "mania": Math.round(data.Play_Time_Mania/60/60),
                            "catch": Math.round(data.Play_Time_Catch/60/60)
                        },
                        "prefix": "hours"
                    }
                }
            }
        ]
    }

};


export const columnTypes = {
    "user": (data) => {
        return D2.CustomPlus("a", "coltype-user", {href: "/profiles/" + data.content.ID}, () => {
            D2.Image("pfp", "https://a.ppy.sh/" + data.content.ID, null, "", true);
            D2.Image("flag", "/assets/flags/1x1/" + data.content.Country.toLowerCase() + ".svg", null, "", true);
            D2.Text("p", data.content.Name);
        })
    },
    "text": (data) => {
        return D2.Div("coltype-text", () => {
            if (data.html === true) {
                D2.StyledText("p", data.content);
            } else {
                D2.Text("p", data.content);
            }
        })
    },
    "text-short": (data) => {
        return D2.Div("coltype-text coltype-text-short", () => {
            if (data.html === true) {
                D2.StyledText("p", data.content);
            } else {
                D2.Text("p", data.content);
            }
        })
    },
    "ranktext": (data) => {
        return D2.Div("coltype-ranktext", () => {
            D2.Text("p", data.content);
        })
    },
    "medal": (data) => {
        let el = D2.CustomPlus("a", "coltype-medal", {href: "/medals/" + encodeURIComponent(data.content.Name)}, () => {
            D2.Image("medal", "/assets/medals/web/" + data.content.Link, null, "", true)
            D2.Div("medal-name", () => {
                D2.Text("h3", data.content.Name);
                if(data.content.Description) D2.Text("p", data.content.Description);
            })
        })
        if (data.label) el.setAttribute("tooltip", data.label ?? null)
        if (data.label) el.setAttribute("tooltip-cont", data.label ?? null)
        return el
    },
    "scoreGraph": (data) => {
        return D2.Div("coltype-scoregraph", () => {
            let type = data.type
            let v = data.values

            let s = v.standard
            let t = v.taiko
            let c = v.catch
            let m = v.mania

            let weights

            if (type === "total") {
                weights = {
                    standard: Math.abs(s),
                    taiko: Math.abs(t),
                    catch: Math.abs(c),
                    mania: Math.abs(m)
                }
            } else {
                // weight each mode by 1/spp_gain_per_1pp — modes that contribute most efficiently
                // (closest to mean) get a larger bar, modes dragging the score down get smaller
                let raw = [
                    s,
                    t,
                    c,
                    m
                ]
                let keys = [
                    "standard",
                    "taiko",
                    "catch",
                    "mania"
                ]

                function spp(v) {
                    let total = v.reduce((a, b) => a + b, 0)
                    let mean = total / 4
                    let variance = v.reduce((a, b) => a + (b - mean) ** 2, 0)
                    let std = Math.sqrt(variance / 3)
                    return Math.max(0, total - 2 * std)
                }

                let baseline = spp(raw)
                weights = {}
                for (let i = 0; i < 4; i++) {
                    let bumped = [...raw]
                    bumped[i] += 1
                    let gain = spp(bumped) - baseline
                    weights[keys[i]] = 1 / (gain || 0.0001)
                }
            }

            let total = weights.standard + weights.taiko + weights.catch + weights.mania
            if (!total) total = 1

            let modes = [
                [
                    "standard",
                    "gamemode-osu"
                ],
                [
                    "taiko",
                    "gamemode-taiko"
                ],
                [
                    "catch",
                    "gamemode-catch"
                ],
                [
                    "mania",
                    "gamemode-mania"
                ]
            ]

            for (let [k, cls] of modes) {
                let pct = (weights[k] / total) * 100
                let bar = D2.Div(cls)
                bar.style.width = pct + "%"
                if (data.prefix === "pp") {
                    bar.setAttribute("tooltip", formatNumber(v[k]) + "pp")
                } else {
                    bar.setAttribute("tooltip", getScoreGraphTooltip(data.prefix, v[k]))
                }
            }
        })
    },
    "medalClub": (data) => {
        return D2.Div(("coltype-medalclub " + Clubs.GetClubClass(Clubs.GetClub(data.content))), () => {
            let inner = D2.Div("bar-inner");
            inner.style.width = (data.content) + "%";
            D2.Text("p", data.content + "%");
        })
    },
    "check": (data) => {
        if(loggedIn) {
            let el = D2.Div("coltype-check tooltip", () => {
                if (data.content) {
                    D2.Icon("check")
                } else {
                    D2.Icon("x")
                }
            })
            if(data.content) {
                el.setAttribute("tooltip", t`You have this medal!`);
            } else {
                el.setAttribute("tooltip", t`You don't have this medal yet.`);
            }
            return el;
        }
        else {
            let x = D2.Div("coltype-check tooltip", () => {
                D2.Icon("info")
            })
            x.setAttribute("tooltip", t`Log in to see if you have this medal!`);
            return x;
        }
    }
}