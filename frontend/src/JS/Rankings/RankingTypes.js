import { plural, t } from "@lingui/core/macro";
import { FormatPlayTime } from "../Utils/PlayTime.js";

export function FormatNumber(value, decimals = 0) {
    return Number(value).toLocaleString(undefined, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals
    });
}

// categories, type names, options and search columns are keys, these map them to what is shown
export function GetCategoryLabel(category) {
    const labels = {
        "Medals": t`Medals`,
        "Mappers": t`Mappers`,
        "Badges": t`Badges`
    };

    return labels[category] ?? category;
}

export function GetTypeName(key) {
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

export function GetOptionLabel(key) {
    const labels = {
        "stdev": t`Standard Deviation`,
        "total": t`Total`,
        "ranked": "Ranked",
        "loved": "Loved"
    };

    return labels[key] ?? key;
}

export function GetSearchableLabel(key) {
    const labels = {
        "Username": t`Username`,
        "User ID": t`User ID`,
        "Rarest Medal": t`Rarest Medal`,
        "Country": t`Country`,
        "Medal Name": t`Medal Name`
    };

    return labels[key] ?? key;
}

const helpers = {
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

export const RankingTypes = {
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
                        "content": `<i class="osekai-gamemode-${data.Gamemode}"></i>` + data.Grouping,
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
                        "content": FormatNumber(data.Count_Achieved_By)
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
                        "content": FormatNumber(options.type === "total" ? data.PP_Total : data.PP_Stdev) + "pp",
                        "labelPosition": "after"
                    }
                }
            },
            {
                "type": "text",
                "data": (data, options) => {
                    return {
                        "label": (options.type === "total" ? t({message: "standard deviated pp", comment: "pp is an osu! term, keep it in English"}) : t({message: "total pp", comment: "pp is an osu! term, keep it in English"})),
                        "content": FormatNumber(options.type === "total" ? data.PP_Stdev : data.PP_Total) + "pp",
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
                        "content": FormatNumber(options.type === "total" ? data.Level_Total : data.Level_Stdev, 2),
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
        "icon": "clock",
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
                            ? FormatPlayTime(data.Play_Time_Total)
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
