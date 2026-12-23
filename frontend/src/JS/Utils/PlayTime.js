import { plural } from "@lingui/core/macro";

export function FormatPlayTime(minutes) {
    const totalMinutes = Math.round(minutes);
    const days = Math.floor(totalMinutes / (60 * 24));
    const hours = Math.floor((totalMinutes % (60 * 24)) / 60);
    const mins = totalMinutes % 60;

    const parts = [];
    if (days > 0) {
        parts.push(plural(days, {one: "# day", other: "# days"}));
    }
    if (hours > 0) {
        parts.push(plural(hours, {one: "# hour", other: "# hours"}));
    }
    if (mins > 0 || parts.length === 0) {
        parts.push(plural(mins, {one: "# minute", other: "# minutes"}));
    }
    return parts.join(", ");
}
