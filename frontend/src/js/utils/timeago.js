import {i18n} from "@lingui/core"
import {msg, t} from "@lingui/core/macro"
import {translateWithValues} from "./i18n"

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

// no weeks for approximate times
const approxSteps = defaultSteps.filter((step) => step.unit !== "week").map((step) => {
    if (step.unit === "day") return {...step, limit: 30 * DAY}
    return step
})

const formatters = {}

// formatters are cached per locale, unknown locales fall back to english
// returns null if the browser doesn't have this intl formatter at all
function getFormatter(type, options) {
    if (!Intl[type]) {
        return null
    }

    const locale = i18n.locale || "en"
    const key = type + "|" + locale + "|" + JSON.stringify(options)
    if (formatters[key]) {
        return formatters[key]
    }

    let formatter
    try {
        formatter = new Intl[type](locale, options)
    } catch (e) {
        formatter = new Intl[type]("en", options)
    }

    formatters[key] = formatter
    return formatter
}

function getStep(date, steps) {
    const seconds = (date.getTime() - Date.now()) / 1000

    for (const step of steps) {
        const value = Math.round(seconds / step.size)

        // check the rounded value too, otherwise 59.6 minutes shows as "60 minutes ago"
        if (Math.abs(seconds) < step.limit && Math.abs(value) * step.size < step.limit) {
            return {step, value}
        }
    }
}

function formatRelative(value, unit) {
    return getFormatter("RelativeTimeFormat", {numeric: "auto"}).format(value, unit)
}

export function timeAgo(date) {
    const {step, value} = getStep(date, defaultSteps)
    return formatRelative(value, step.unit)
}

export function timeAgoApprox(date) {
    const {step, value} = getStep(date, approxSteps)

    // seconds stay exact, "in around 5 seconds" sounds silly
    if (step.unit === "second") {
        return formatRelative(value, step.unit)
    }

    // let intl build the sentence, then swap the number for "around <number>"
    // so translators only deal with one string and intl handles plurals and word order
    const parts = getFormatter("RelativeTimeFormat", {numeric: "always"}).formatToParts(value, step.unit)

    let before = ""
    let number = ""
    let after = ""
    for (const part of parts) {
        if (part.type !== "literal") {
            number += part.value
        } else if (number === "") {
            before += part.value
        } else {
            after += part.value
        }
    }

    const around = t({
        message: `around ${number}`,
        comment: "Goes in front of the number in relative times, so \"in 2 hours\" becomes \"in around 2 hours\" and \"3 days ago\" becomes \"around 3 days ago\". Only translate the word for around/about.",
    })

    return before + around + after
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

    // under a day isn't "large", the normal one says it better
    if (years === 0 && months === 0 && days === 0) {
        return timeAgo(target)
    }

    const durationFormat = getFormatter("DurationFormat", {style: "long"})

    // older browsers without DurationFormat just get the biggest unit
    if (durationFormat === null) {
        return timeAgo(target)
    }

    const parts = {years, months}
    // only show days if under a year, otherwise it gets noisy
    if (years === 0) {
        parts.days = days
    }

    const duration = durationFormat.format(parts)

    // single unit fallback, for languages where the combined duration can't be made grammatical
    const simple = timeAgo(target)

    if (future) {
        const message = msg({
            message: `in ${duration}`,
            comment: "{duration} is already translated, like \"4 years, 2 months\". This is for a time in the future. If your language can't make this grammatical, translate it as just {simple}, which is already translated like \"in 4 years\".",
        })
        return translateWithValues(message, {simple})
    }

    const message = msg({
        message: `${duration} ago`,
        comment: "{duration} is already translated, like \"4 years, 2 months\". This is for a time in the past. If your language can't make this grammatical, translate it as just {simple}, which is already translated like \"4 years ago\".",
    })
    return translateWithValues(message, {simple})
}
