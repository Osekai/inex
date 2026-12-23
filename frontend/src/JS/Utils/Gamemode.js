const NAMES = {
    osu: "osu!",
    taiko: "Taiko",
    mania: "Mania",
    catch: "Catch",
    fruits: "Catch",
    all: "All Mode",
};

export function GamemodeName(gamemode) {
    return NAMES[gamemode] ?? gamemode;
}
