// ported from anthera: frontend/lingui.config.js
const path = require('path');
const {formatter} = require('@lingui/format-po');
const {createBabelExtractor} = require('@lingui/cli/api/extractors/babel');
const phpExtractor = require('./build/lingui-php-extractor');

// the babel extractor keys /*i18n*/ strings by their raw text, the php and jsx strings by a generated id.
// both end up with the same msgid, which weblate rejects, so merge them into one entry here.
function dedupeCatalog(catalog) {
    const groups = new Map();
    for (const [id, message] of Object.entries(catalog)) {
        const text = message.message ?? id;
        const key = (message.context ?? '') + '\u0000' + text;
        if (!groups.has(key)) {
            groups.set(key, []);
        }
        groups.get(key).push([id, message]);
    }

    const deduped = {};
    for (const entries of groups.values()) {
        // only the generated-id entry carries the message text
        const [id, message] = entries.find(([, m]) => m.message !== undefined) ?? entries[0];
        const origin = [];
        for (const [, m] of entries) {
            for (const ref of m.origin ?? []) {
                const seen = origin.some(([file, line]) => file === ref[0] && line === ref[1]);
                if (!seen) {
                    origin.push(ref);
                }
            }
        }
        deduped[id] = {...message, origin};
    }
    return deduped;
}

function dedupedFormatter() {
    const po = formatter();
    return {
        ...po,
        serialize(catalog, ctx) {
            return po.serialize(dedupeCatalog(catalog), ctx);
        },
    };
}

module.exports = {
    rootDir: path.resolve(__dirname, '..'),
    sourceLocale: 'en',
    locales: ['en'],
    format: dedupedFormatter(),
    // babel for js/jsx, ours for tr() in php
    extractors: [createBabelExtractor({parserOptions: {flow: true}}), phpExtractor],
    catalogs: [
        {
            path: '<rootDir>/public/lang/{locale}',
            include: [
                '<rootDir>/views',
                '<rootDir>/templates',
                '<rootDir>/php',
                '<rootDir>/routes_backend.php',
                '<rootDir>/routes_frontend.php',
                '<rootDir>/frontend_resp.php',
                '<rootDir>/variables.php',
                '<rootDir>/frontend/src',
            ],
            exclude: ['**/node_modules/**', '<rootDir>/frontend/src/js/external/**'],
        },
    ],
};
