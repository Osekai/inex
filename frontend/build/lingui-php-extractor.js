// ported from anthera: frontend/build/lingui-php-extractor.js
// pulls tr("...") and trText("...") calls out of php files for lingui
// tr(message, values, context, tags) - message and context have to be plain string literals

const {generateMessageId} = require('@lingui/message-utils/generateMessageId');

const callPattern = /(?<![\w$>:\\])(trText|tr)\s*\(/g;

function lineAt(code, index) {
    let line = 1;
    for (let i = 0; i < index; i++) {
        if (code[i] === '\n') line++;
    }
    return line;
}

function skipWhitespace(code, i) {
    while (i < code.length && /\s/.test(code[i])) i++;
    return i;
}

// reads a php string literal at i, returns {value, end} or null if it isn't a plain literal
function readString(code, i) {
    const quote = code[i];
    if (quote !== '"' && quote !== "'") return null;

    let value = '';
    i++;
    while (i < code.length) {
        const char = code[i];

        if (char === quote) {
            return {value, end: i + 1};
        }

        if (char === '\\') {
            const next = code[i + 1];
            if (quote === "'") {
                if (next === "'" || next === '\\') {
                    value += next;
                } else {
                    value += '\\' + next;
                }
            } else {
                const escapes = {n: '\n', t: '\t', r: '\r', '"': '"', '\\': '\\', '$': '$'};
                if (escapes[next] !== undefined) {
                    value += escapes[next];
                } else {
                    value += '\\' + next;
                }
            }
            i += 2;
            continue;
        }

        // "$var" and "{$var}" are interpolation, not allowed
        if (quote === '"' && char === '$') return null;

        value += char;
        i++;
    }
    return null;
}

// skips one argument (arrays, nested calls, strings), stops at the top level , or )
function skipArgument(code, i) {
    let depth = 0;
    while (i < code.length) {
        const char = code[i];

        if (char === '"' || char === "'") {
            const quote = char;
            i++;
            while (i < code.length && code[i] !== quote) {
                if (code[i] === '\\') i++;
                i++;
            }
            i++;
            continue;
        }

        if (char === '(' || char === '[' || char === '{') depth++;
        if (char === ')' || char === ']' || char === '}') {
            if (depth === 0) return i;
            depth--;
        }
        if (char === ',' && depth === 0) return i;
        i++;
    }
    return i;
}

module.exports = {
    match(filename) {
        return filename.endsWith('.php');
    },

    extract(filename, code, onMessageExtracted) {
        for (const match of code.matchAll(callPattern)) {
            // skip the definitions themselves
            const before = code.slice(Math.max(0, match.index - 9), match.index);
            if (before.endsWith('function ')) continue;

            const line = lineAt(code, match.index);
            let i = skipWhitespace(code, match.index + match[0].length);

            const message = readString(code, i);
            if (!message) {
                console.warn(`[php extractor] couldn't read ${match[1]}() at ${filename}:${line}, message has to be a plain string`);
                continue;
            }
            i = skipWhitespace(code, message.end);

            let context;
            if (code[i] === ',') {
                // values
                i = skipArgument(code, i + 1);
                if (code[i] === ',') {
                    i = skipWhitespace(code, i + 1);
                    const contextString = readString(code, i);
                    if (contextString) {
                        context = contextString.value;
                    } else if (!code.startsWith('null', i)) {
                        console.warn(`[php extractor] couldn't read context of ${match[1]}() at ${filename}:${line}, context has to be a plain string`);
                    }
                }
            }

            onMessageExtracted({
                id: generateMessageId(message.value, context),
                message: message.value,
                context,
                origin: [filename, line],
            });
        }
    },
};
