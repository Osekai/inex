import {i18n} from "@lingui/core"
import {t, plural} from "@lingui/core/macro"

// native intl instead of javascript-time-ago, so every site language works without shipping extra locale data
const MINUTE = 60
const HOUR = 60 * MINUTE
const DAY = 24 * HOUR
const WEEK = 7 * DAY
const MONTH = 30.4375 * DAY
const YEAR = 365.25 * DAY

const defaultSteps = [
    {unit: "second", size: 1, limit: MINUTE},
    {unit: "minute", size: MINUTE, limit: HOUR},
    {unit: "hour", size: HOUR, limit: DAY},
    {unit: "day", size: DAY, limit: WEEK},
    {unit: "week", size: WEEK, limit: 30 * DAY},
    {unit: "month", size: MONTH, limit: YEAR},
    {unit: "year", size: YEAR, limit: Infinity},
]

// no weeks, "in 2 weeks" is too precise for approximate times
const approxSteps = defaultSteps.filter((step) => step.unit !== "week").map((step) => {
    if (step.unit === "day") return {...step, limit: 30 * DAY}
    return step
})

function getLocale() {
    return i18n.locale || "en"
}

function formatRelative(date, steps) {
    const seconds = (date.getTime() - Date.now()) / 1000
    const step = steps.find((s) => Math.abs(seconds) < s.limit)
    const value = Math.round(seconds / step.size)

    try {
        return new Intl.RelativeTimeFormat(getLocale(), {numeric: "auto"}).format(value, step.unit)
    } catch (e) {
        return new Intl.RelativeTimeFormat("en", {numeric: "auto"}).format(value, step.unit)
    }
}

function joinParts(parts) {
    try {
        return new Intl.ListFormat(getLocale(), {type: "unit", style: "narrow"}).format(parts)
    } catch (e) {
        return parts.join(" ")
    }
}

export function timeAgo(date) {
    return formatRelative(date, defaultSteps)
}

export function timeAgoApprox(date) {
    return formatRelative(date, approxSteps)
}


export function timeAgoLarge(date) {
    const target = date instanceof Date ? date : new Date(date)
    const now = new Date()

    const future = target.getTime() > now.getTime()
    const start = future ? now : target
    const end = future ? target : now

    // calendar-accurate diff by walking year/month/day components
    let years = end.getFullYear() - start.getFullYear()
    let months = end.getMonth() - start.getMonth()
    let days = end.getDate() - start.getDate()

    if (days < 0) {
        months -= 1
        // days in the month before `end`'s month
        const prevMonth = new Date(end.getFullYear(), end.getMonth(), 0)
        days += prevMonth.getDate()
    }

    if (months < 0) {
        years -= 1
        months += 12
    }

    const parts = []
    if (years > 0) parts.push(plural(years, {one: "# year", other: "# years"}))
    if (months > 0) parts.push(plural(months, {one: "# month", other: "# months"}))
    // only show days if under a year, otherwise it gets noisy
    if (years === 0 && days > 0) parts.push(plural(days, {one: "# day", other: "# days"}))

    if (parts.length === 0) {
        return t`just now`
    }

    const joined = joinParts(parts)
    return future ? t`in ${joined}` : t`${joined} ago`
}
