import express from "express";
import puppeteer from "puppeteer";
import { Client } from "memjs";
import { Messages, Service } from "tirian-services";

const app = express();
const PORT = 13426;

// set in Start(), from the config
var BASE_URL = null;


const MAX_PAGES = 4;
const MAX_QUEUE = 50;

var browserPromise = null;
var stopping = false;
var activePages = 0;
var waiting = [];

// one browser stays open and every screenshot gets its own tab
function GetBrowser() {
    if (browserPromise === null) {
        console.log("launching browser");
        var promise = puppeteer.launch({
            headless: true,
            args: [
                '--disable-gpu',
                '--no-sandbox',
                '--disable-dev-shm-usage',
                '--disable-extensions',
                '--force-device-scale-factor=1'
            ],
            // the service runner handles these, Stop() closes the browser
            handleSIGINT: false,
            handleSIGTERM: false,
            handleSIGHUP: false
        }).then(function (browser) {
            browser.on('disconnected', function () {
                browserPromise = null;
                if (stopping) return;
                console.log("browser disconnected, relaunching");
                GetBrowser();
            });
            return browser;
        });
        promise.catch(function (error) {
            console.log("browser didn't launch:", error.message);
            browserPromise = null;
        });
        browserPromise = promise;
    }
    return browserPromise;
}

// only MAX_PAGES tabs at once, the rest wait in line
function AcquireSlot() {
    if (activePages < MAX_PAGES) {
        activePages++;
        return Promise.resolve();
    }
    if (waiting.length >= MAX_QUEUE) {
        return Promise.reject(new Error("queue full"));
    }
    return new Promise(function (done) {
        waiting.push(done);
    });
}

function ReleaseSlot() {
    var next = waiting.shift();
    if (next) {
        next();
    } else {
        activePages--;
    }
}

async function Screenshot(url, scale = 1) {
    await AcquireSlot();
    var page = null;
    try {
        var browser = await GetBrowser();
        page = await browser.newPage();

        await page.setViewport({width: 1280, height: 720, deviceScaleFactor: scale});
        await page.goto(url, { waitUntil: 'load', timeout: 10000 });
        await page.evaluateHandle('document.fonts.ready');
        await new Promise(r => setTimeout(r, 1000)); // let it actually paint

        var size = await page.evaluate(function () {
            var rect = document.body.getBoundingClientRect();
            return {
                width: Math.ceil(rect.width),
                height: Math.ceil(rect.height)
            };
        });

        await page.setViewport({width: size.width, height: size.height, deviceScaleFactor: scale});

        const screenshot = await page.screenshot({ type: 'png', omitBackground: true });

        console.log("captured screenshot of ", url, " with size ", screenshot.length, " bytes");

        return screenshot;
    } finally {
        if (page !== null) {
            await page.close().catch(function () {});
        }
        ReleaseSlot();
    }
}

var cache = Client.create('127.0.0.1:11211');
var cacheSeconds = 3600;

// requests for the same banner while it's rendering share one render
var inflight = {};

async function RenderAndCache(cacheKey, url) {
    var screenshot = await Screenshot(url);
    await cache.set(cacheKey, screenshot, {expires: cacheSeconds});
    return screenshot;
}

app.get('/banner/:userid/:id.png', async (req, res) => {
    var id = req.params.id;
    var userid = req.params.userid;
    // only allow numeric ids
    if (!/^\d+$/.test(id)) {
        return res.status(400).json({error: 'Invalid banner id'});
    }
    if (!/^\d+$/.test(userid)) {
        return res.status(400).json({error: 'Invalid user id'});
    }

    var cacheKey = "banner:" + id + ":" + userid;
    var url = BASE_URL + "/profiles/banner/" + id + "/html?userCheck=" + userid;

    try {
        var cached = await cache.get(cacheKey);
        var screenshot = cached.value;
        var cacheStatus = 'HIT';

        if (!screenshot) {
            if (inflight[cacheKey] === undefined) {
                inflight[cacheKey] = RenderAndCache(cacheKey, url).finally(function () {
                    delete inflight[cacheKey];
                });
            }
            screenshot = await inflight[cacheKey];
            cacheStatus = 'MISS';
        }

        res.setHeader('Content-Type', 'image/png');
        res.setHeader('Content-Length', screenshot.length);
        res.setHeader('X-Cache', cacheStatus);
        res.end(screenshot);
    } catch (error) {
        if (error.message === "queue full") {
            return res.status(503).json({error: 'Too many banners rendering, try again soon'});
        }
        res.status(500).json({error: 'Failed to capture screenshot', details: error.message});
    }
});

// php sends this when a banner changes, see Site\DataControllers\Profiles\Banners
async function Invalidate(data) {
    var id = data.id;
    var userid = data.userid;

    if (!/^\d+$/.test(id)) {
        throw new Error('Invalid banner id');
    }
    if (!/^\d+$/.test(userid)) {
        throw new Error('Invalid user id');
    }

    await cache.delete("banner:" + id + ":" + userid);
    // the user's default banner is requested with id 0
    await cache.delete("banner:0:" + userid);
}

// cached in site/Routes/Views/Medals/{medal}/Graph[.]png.php
async function MedalGraph(data) {
    var screenshot = await Screenshot(BASE_URL + "/medals/" + data.ID + "/graph", 2);
    return Buffer.from(screenshot).toString("base64");
}


export default class Imagepier extends Service {
    server = null;

    async Start() {
        BASE_URL = this.config.URL;
        console.log("rendering banners from", BASE_URL);

        GetBrowser();

        Messages.On("invalidate", Invalidate);
        Messages.On("medal/graph", MedalGraph);

        this.server = app.listen(PORT, '127.0.0.1', () => {
            console.log(`Screenshot server running at http://127.0.0.1:${PORT}`);
        });
    }

    async Stop() {
        stopping = true;
        if (this.server !== null) {
            this.server.close();
        }
        if (browserPromise !== null) {
            var browser = await browserPromise;
            await browser.close();
        }
    }
}
