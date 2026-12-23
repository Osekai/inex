import { PageData } from "tirian";
import { GetSetting, SetSetting } from "tirian/utils";
import { CurrentUser } from "../Utils/User.js";
import { Medal } from "./Medal.js";

export class MedalData {
    static Medals = [];
    static Current = null;

    static Load() {
        const user = CurrentUser();
        const obtained = new Set(user?.medals ?? []);

        this.Medals = PageData("medals", []).map((row) => {
            const medal = new Medal(row);
            medal.Obtained = obtained.has(medal.Medal_ID);
            return medal;
        });
    }

    static FromID(id) {
        return this.Medals.find((medal) => medal.Medal_ID === id) ?? null;
    }

    // the last part of /medals/{medal}, old links have ids or _ and + for spaces
    static FromUrl(name) {
        const spaced = name.replaceAll("_", " ").replaceAll("+", " ");
        return this.Medals.find((medal) => medal.Name === name)
            ?? this.Medals.find((medal) => medal.Name === spaced)
            ?? this.Medals.find((medal) => String(medal.Medal_ID) === name)
            ?? null;
    }

    static GetMod(id) {
        return PageData("mods", []).find((mod) => mod.ID === id) ?? null;
    }

    // all, mark or hide
    static GetObtainedFilter() {
        if (CurrentUser() === null) {
            return "all";
        }
        return GetSetting("medals.obtainedFilter", "all");
    }

    static SetObtainedFilter(filter) {
        SetSetting("medals.obtainedFilter", filter);
    }
}
