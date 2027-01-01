import fs from "node:fs";
import path from "node:path";
import {fileURLToPath} from "node:url";
import {tirian} from "tirian/vite";

const themesPath = fileURLToPath(new URL("./profiles-banners/", import.meta.url));

// the archive's ocr (ArchiveOCR.js): tesseract picks its core out of a folder by file name, so these
// keep theirs. the version is in the folder's name, browsers keep the files for a year
const tesseractFiles = /^(worker\.min\.js|tesseract-core.*\.wasm\.js|eng\.traineddata\.gz)$/;
const tesseractFolder = "assets/tesseract-" + JSON.parse(fs.readFileSync(new URL("./node_modules/tesseract.js/package.json", import.meta.url), "utf8")).version;

function keepTesseractNames(config) {
    const output = config.build.rollupOptions.output;
    const assetFileNames = output.assetFileNames;
    output.assetFileNames = (asset) => {
        if (asset.names.some((name) => tesseractFiles.test(name))) {
            return tesseractFolder + "/[name][extname]";
        }
        if (typeof assetFileNames === "function") {
            return assetFileNames(asset);
        }
        return assetFileNames;
    };
}

// turns 1000bpx into calc(1000 * 100vw / <theme width>) for profiles dyn themes
function bpxPlugin() {
    const widthCache = {};

    return {
        postcssPlugin: 'bpx',
        Declaration(decl, { result }) {
            if (!decl.value.includes('bpx')) return;

            const file = decl.source && decl.source.input.file;
            if (!file) return;

            const relative = path.relative(themesPath, file);
            if (relative.startsWith('..')) {
                throw decl.error('bpx used outside of a profiles dyn theme');
            }

            const folder = relative.split(path.sep)[0];
            const metaPath = path.resolve(themesPath, folder, 'meta.json');

            // so changing meta.json triggers a rebuild
            result.messages.push({ type: 'dependency', plugin: 'bpx', file: metaPath });

            if (!fs.existsSync(metaPath)) {
                throw decl.error('no meta.json found for theme ' + folder);
            }

            // keyed on mtime so a changed resolution gets picked up without restarting watch
            const mtime = fs.statSync(metaPath).mtimeMs;
            if (widthCache[folder] === undefined || widthCache[folder].mtime !== mtime) {
                const meta = JSON.parse(fs.readFileSync(metaPath, 'utf8'));
                widthCache[folder] = {mtime: mtime, width: meta.resolution[0]};
            }

            const width = widthCache[folder].width;
            decl.value = decl.value.replace(/(-?\d*\.?\d+)bpx\b/g, (match, number) => {
                return 'calc(' + number + ' * 100vw / ' + width + ')';
            });
        }
    };
}

// an entry per theme in profiles-banners, PHP loads it as pb-<folder>
function getThemeEntries() {
    const entryPoints = {};

    for (let folder of fs.readdirSync(themesPath)) {
        if (folder.startsWith('.')) continue;
        let jsPath = path.resolve(themesPath, folder, folder + '.js');
        if (!fs.existsSync(jsPath)) continue;

        entryPoints["pb-" + folder] = jsPath;
    }

    return entryPoints;
}

export default tirian({
    css: {
        postcss: {
            plugins: [bpxPlugin()],
        },
    },
    build: {
        rollupOptions: {
            input: {
                ...getThemeEntries(),
                "medal-graph": fileURLToPath(new URL("./src/JS/Medals/MedalGraph.js", import.meta.url)),
            },
        },
    },
}, keepTesseractNames);
