// writes dist/translate-sources.json, which source files end up in which page bundles
// /translate uses it with the pot references to work out which pages a string can be on

const path = require('path');
const {Compilation, sources} = require('webpack');

const root = path.resolve(__dirname, '../..');

class TranslateSourcesPlugin {
    apply(compiler) {
        compiler.hooks.thisCompilation.tap('TranslateSourcesPlugin', (compilation) => {
            compilation.hooks.processAssets.tap({
                name: 'TranslateSourcesPlugin',
                stage: Compilation.PROCESS_ASSETS_STAGE_SUMMARIZE,
            }, () => {
                const files = {};

                for (const [entryName, entrypoint] of compilation.entrypoints) {
                    for (const chunk of chunksOf(entrypoint, new Set())) {
                        for (const module of compilation.chunkGraph.getChunkModulesIterable(chunk)) {
                            for (const file of filesOf(module)) {
                                if (files[file] === undefined) files[file] = [];
                                if (!files[file].includes(entryName)) files[file].push(entryName);
                            }
                        }
                    }
                }

                compilation.emitAsset('translate-sources.json', new sources.RawSource(JSON.stringify(files)));
            });
        });
    }
}

// the entry's own chunks and everything it loads later with import()
function chunksOf(chunkGroup, seen) {
    const chunks = [];
    if (seen.has(chunkGroup)) return chunks;
    seen.add(chunkGroup);

    for (const chunk of chunkGroup.chunks) {
        chunks.push(chunk);
    }
    for (const child of chunkGroup.getChildren()) {
        for (const chunk of chunksOf(child, seen)) {
            chunks.push(chunk);
        }
    }
    return chunks;
}

// our own js files, relative to the repo root like the pot references
function filesOf(module) {
    const files = [];

    // production concatenates modules together
    if (module.modules) {
        for (const inner of module.modules) {
            for (const file of filesOf(inner)) {
                files.push(file);
            }
        }
        return files;
    }

    if (!module.resource) return files;

    const resource = module.resource.split('?')[0];
    if (resource.includes('node_modules')) return files;
    if (!resource.endsWith('.js')) return files;

    files.push(path.relative(root, resource).split(path.sep).join('/'));
    return files;
}

module.exports = TranslateSourcesPlugin;
