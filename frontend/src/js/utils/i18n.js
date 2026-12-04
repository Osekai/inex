// ported from anthera: frontend/src/js/utils/i18n.js
// translations, php ships the active locale's catalog in window.be.lang
import {i18n} from "@lingui/core";
import {compileMessage} from "@lingui/message-utils/compileMessage";
import {generateMessageId} from "@lingui/message-utils/generateMessageId";

// catalogs are raw icu strings straight from the po files, so compile them on load
i18n.setMessagesCompiler(compileMessage);

let locale = "en";
let messages = {};
if (window.be.lang && !window.be.lang.debug) {
    locale = window.be.lang.locale.replace("_", "-");
    messages = window.be.lang.messages;
}

i18n.loadAndActivate({locale, messages});

// debug language: swaps the words in an icu message, leaves placeholders, plural keys and tags alone
// same as Translations::Scramble in php
const debugWords = ["test1", "test2", "test3", "test4"];

function scrambleWords(text) {
    return text.replace(/[a-zA-Z]+/g, (word) => {
        let hash = 0;
        for (let c = 0; c < word.length; c++) {
            hash = (hash * 31 + word[c].toLowerCase().charCodeAt(0)) % 2147483647;
        }
        const replacement = debugWords[hash % debugWords.length];

        if (word.toUpperCase() === word && word.length > 1) return replacement.toUpperCase();
        if (word[0] !== word[0].toLowerCase()) return replacement[0].toUpperCase() + replacement.slice(1);
        return replacement;
    });
}

// plain text up to the end, or up to the closing } when inside a plural/select option
function scrambleText(message, state, nested) {
    let out = "";
    let text = "";
    while (state.i < message.length) {
        const char = message[state.i];

        if (char === "}" && nested) break;

        if (char === "{") {
            out += scrambleWords(text);
            text = "";
            out += scrambleArgument(message, state);
            continue;
        }

        text += char;
        state.i++;
    }
    return out + scrambleWords(text);
}

// {name}, {name, number} or {name, plural, one {...} other {...}}
function scrambleArgument(message, state) {
    const start = state.i;
    state.i++;
    while (state.i < message.length && message[state.i] !== "," && message[state.i] !== "}") state.i++;
    if (state.i >= message.length || message[state.i] === "}") {
        state.i++;
        return message.slice(start, state.i);
    }

    state.i++;
    while (state.i < message.length && message[state.i] !== "," && message[state.i] !== "}") state.i++;
    if (state.i >= message.length || message[state.i] === "}") {
        state.i++;
        return message.slice(start, state.i);
    }

    // options, each key followed by a {message}
    state.i++;
    let out = message.slice(start, state.i);
    while (state.i < message.length && message[state.i] !== "}") {
        if (message[state.i] === "{") {
            state.i++;
            out += "{" + scrambleText(message, state, true) + "}";
            state.i++;
            continue;
        }
        out += message[state.i];
        state.i++;
    }
    state.i++;
    return out + "}";
}

export function scramble(message) {
    return scrambleText(message, {i: 0}, false);
}

// debug language, every message becomes "id scrambled english" (macros go through _, useLingui goes through t)
if (window.be.lang && window.be.lang.debug) {
    const translate = i18n._.bind(i18n);
    const debugTranslate = (id, values, options) => {
        let descriptor = id;
        if (typeof id !== "object") {
            descriptor = {id, message: options?.message};
        }

        const message = descriptor.message ?? descriptor.id;
        const result = translate({id: descriptor.id, message: scramble(message)}, values ?? descriptor.values, {formats: options?.formats});
        return descriptor.id + " " + result;
    };
    i18n._ = debugTranslate;
    i18n.t = debugTranslate;
}

// translate mode markers: \uE002id\uE003text\uE004, the overlay finds and strips them
// same as Translations::Mark in php
export function markMessage(id, text) {
    return "\uE002" + id + "\uE003" + text + "\uE004";
}

// translate mode (the inex side of /translate), every message gets wrapped in markers with its id
if (window.be.lang && window.be.lang.translate) {
    const translate = i18n._.bind(i18n);
    const markedTranslate = (id, values, options) => {
        let messageId = id;
        if (typeof id === "object") {
            messageId = id.id;
        }

        return markMessage(messageId, translate(id, values, options));
    };
    i18n._ = markedTranslate;
    i18n.t = markedTranslate;
}

// for plain english strings from shared code that can't use the macros, marked with /*i18n*/ where they're written
export function translateMessage(message, values = {}) {
    // lingui-extract-ignore
    return i18n._({id: generateMessageId(message), message}, values);
}

// for messages from msg`` that pass extra values the english text doesn't use, so translators can select on them
export function translateWithValues(descriptor, values) {
    // lingui-extract-ignore
    return i18n._({...descriptor, values: {...descriptor.values, ...values}});
}

// rough last letter type of a name, for languages that inflect names differently (finnish -n / -in etc)
export function nameEnding(name) {
    const last = name.normalize("NFD").replace(/[\u0300-\u036f]/g, "").slice(-1).toLowerCase();

    if (/[aeiouy]/.test(last)) {
        return "vowel";
    }
    if (/[a-z]/.test(last)) {
        return "consonant";
    }
    return "other";
}

export {i18n};
