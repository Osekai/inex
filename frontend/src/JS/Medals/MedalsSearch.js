// "text" in quotes only looks at names. filters look like @mods=hd,hr or @canlazer=true

const OPERATORS = {
    "=": (a, b) => a === b,
    "!=": (a, b) => a !== b,
    ">": (a, b) => a > b,
    "<": (a, b) => a < b,
    ">=": (a, b) => a >= b,
    "<=": (a, b) => a <= b,
};

export function ParseSearch(raw) {
    const words = [];
    const filters = [];
    for (const word of raw.split(" ")) {
        if (!word.startsWith("@")) {
            words.push(word);
            continue;
        }
        // half typed ones do nothing yet
        const match = word.slice(1).match(/^([^=!<>]*)(!=|>=|<=|=|>|<)(.*)$/);
        if (match !== null) {
            filters.push({ name: match[1].toLowerCase(), operator: match[2], value: match[3].toLowerCase() });
        }
    }

    let text = words.join(" ").trim().toLowerCase();
    let nameOnly = false;
    if (text.length > 1 && text.startsWith('"') && text.endsWith('"')) {
        nameOnly = true;
        text = text.slice(1, -1);
    }
    return { text: text.replaceAll('"', ""), nameOnly, filters };
}

// "" for anything that isn't a yes or no
function ToBoolean(value) {
    if (["1", "true"].includes(String(value))) {
        return true;
    }
    if (["0", "false"].includes(String(value))) {
        return false;
    }
    return "";
}

function MatchesFilter(medal, filter) {
    const compare = (value) => {
        const wanted = ToBoolean(filter.value);
        return wanted === "" || OPERATORS[filter.operator](ToBoolean(value), wanted);
    };

    switch (filter.name) {
        case "supportslazer":
        case "canlazer":
            return compare(medal.Supports_Lazer);
        case "supportsstable":
        case "canstable":
            return compare(medal.Supports_Stable);
        case "modsexact":
        case "exactmods":
            return medal.Mods !== null && medal.Mods.split(",").every((mod) => filter.value.includes(mod.toLowerCase()));
        case "mods":
        case "hasmod":
        case "mod":
            return medal.Mods !== null && medal.Mods.split(",").some((mod) => filter.value.includes(mod.toLowerCase()));
    }
    return true;
}

export function MatchesSearch(medal, search) {
    const texts = [medal.Name];
    if (!search.nameOnly) {
        texts.push(medal.Description, medal.Instructions);
    }
    const found = texts.some((text) => (text ?? "").toLowerCase().includes(search.text));
    return found && search.filters.every((filter) => MatchesFilter(medal, filter));
}
