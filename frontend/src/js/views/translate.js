// /translate, weblate and inex side by side
// inex runs in translate mode inside its iframe (see layout/translate.js), weblate gets public/static/weblate-bridge.js injected by nginx

import {D2} from "../utils/d2";
import {DoRequest} from "../utils/requests";
import "../elements/searchable-dropdown";

import "../../css/views/translate.css";

const config = window.be.translate;
const weblateOrigin = new URL(config.weblate).origin;

// checksum => lingui id, the other way round from config.units
const idsByChecksum = {};
for (const id in config.units) {
    idsByChecksum[config.units[id]] = id;
}

let language = null;
let currentPath = "/";
let pickMode = false;
let desktopLayout = true;
// set when we navigate inex to find a string, sent once the new page says hello
let pendingLocate = null;

let page, weblateFrame, inexFrame, inexOuter, pathInput, statusText, pickButton, layoutButton, languageDropdown;

function languages() {
    return window.be.lang.languages.filter((item) => item.Code !== "en" && item.Code !== "debug");
}

function readCookie(name) {
    for (const part of document.cookie.split(";")) {
        const [key, value] = part.trim().split("=");
        if (key === name) return decodeURIComponent(value);
    }
    return null;
}

function pickLanguage() {
    const codes = languages().map((item) => item.Code);

    const cookie = readCookie("translate");
    if (cookie && codes.includes(cookie)) return cookie;

    // browser language, then the first one
    for (const tag of navigator.languages) {
        const base = tag.split("-")[0];
        for (const code of codes) {
            if (code === tag.replace("-", "_") || code === base) return code;
        }
    }
    return codes[0];
}

function setStatus(text) {
    statusText.innerText = text;
}

function weblateUrl(checksum = null) {
    let url = config.weblate + config.weblatePath + language + "/";
    if (checksum) {
        url += "?checksum=" + checksum;
    }
    return url;
}

// read by php, only counts for pages inside the inex iframe
function setLanguageCookie(code) {
    document.cookie = "translate=" + encodeURIComponent(code) + "; path=/; max-age=31536000; SameSite=Lax";
}

function setLanguage(code, reloadWeblate = true) {
    language = code;
    setLanguageCookie(code);

    if (reloadWeblate) {
        weblateFrame.src = weblateUrl();
    }
    // the cookie only changes what inex renders on the next load
    inexFrame.src = currentPath;
}

function sendToInex(message) {
    message.source = "inex-translate-page";
    inexFrame.contentWindow.postMessage(message, window.location.origin);
}

function navigateInex(path) {
    if (!path.startsWith("/")) {
        path = "/" + path;
    }
    // no /translate inside /translate
    if (path.startsWith("/translate")) return;
    inexFrame.src = path;
}

function setPickMode(enabled) {
    pickMode = enabled;
    pickButton.classList.toggle("active", pickMode);
    sendToInex({type: "pick", enabled: pickMode});
}

// inex -> weblate
function selectOnWeblate(id) {
    const checksum = config.units[id];
    if (checksum == null) {
        setStatus("This string isn't on Weblate yet, the sync runs every hour");
        return;
    }
    weblateFrame.src = weblateUrl(checksum);
    setStatus("Opened on Weblate");
}

// weblate -> inex, tries the current page first
function showOnInex(id) {
    pendingLocate = null;
    setStatus("Looking for the string...");
    sendToInex({type: "locate", id});
}

async function findElsewhere(id) {
    let response;
    try {
        response = await DoRequest("GET", "/api/translate/path/" + encodeURIComponent(id));
    } catch (e) {
        setStatus("Couldn't look up where this string is");
        return;
    }

    if (!response.success) {
        setStatus("Not seen on any page yet, if you find it, it'll be remembered");
        return;
    }
    if (response.content === currentPath) {
        setStatus("Not on this page right now, it might need something opened first");
        return;
    }

    pendingLocate = id;
    setStatus("Going to " + response.content);
    navigateInex(response.content);
}

function onInexMessage(message) {
    if (message.type === "page") {
        currentPath = message.path;
        pathInput.value = message.path;
        // new document, it starts with pick mode off
        sendToInex({type: "pick", enabled: pickMode});

        if (pendingLocate) {
            const id = pendingLocate;
            pendingLocate = null;
            sendToInex({type: "locate", id});
        }
    }

    if (message.type === "select") {
        selectOnWeblate(message.id);
    }

    if (message.type === "located") {
        if (message.count > 0) {
            if (message.count === 1) {
                setStatus("Found it");
            } else {
                setStatus("Found it in " + message.count + " places");
            }
            return;
        }
        if (message.rendered) {
            setStatus("It's on this page but hidden, it might be in a popup or another tab");
            return;
        }
        findElsewhere(message.id);
    }
}

function onWeblateMessage(message) {
    if (message.lang && message.lang !== language) {
        const known = languages().some((item) => item.Code === message.lang);
        if (known) {
            setLanguage(message.lang, false);
            languageDropdown.value = message.lang;
            languageDropdown.querySelector(".dropdown").innerText = languageName(message.lang);
        }
    }

    if (message.type === "unit") {
        const id = idsByChecksum[message.checksum];
        if (id == null) {
            setStatus("Osekai doesn't know this string yet, the sync runs every hour");
            return;
        }
        showOnInex(id);
    }
}

function onMessage(event) {
    const message = event.data;
    if (message == null || typeof message !== "object") return;

    if (event.origin === window.location.origin && event.source === inexFrame.contentWindow) {
        if (message.source !== "inex-translate") return;
        onInexMessage(message);
        return;
    }

    if (event.origin === weblateOrigin && event.source === weblateFrame.contentWindow) {
        if (message.source !== "weblate-bridge") return;
        onWeblateMessage(message);
    }
}

function languageName(code) {
    const item = languages().find((item) => item.Code === code);
    if (item == null) return code;
    return item.EnglishName + " (" + item.Name + ")";
}

// desktop keeps inex at a desktop width and scales it down to fit
const DESKTOP_WIDTH = 1280;
const MOBILE_WIDTH = 400;

function fitInex() {
    const width = inexOuter.clientWidth;
    const height = inexOuter.clientHeight;

    if (!desktopLayout) {
        inexFrame.style.width = Math.min(MOBILE_WIDTH, width) + "px";
        inexFrame.style.height = height + "px";
        inexFrame.style.transform = "";
        return;
    }

    if (width >= DESKTOP_WIDTH) {
        inexFrame.style.width = width + "px";
        inexFrame.style.height = height + "px";
        inexFrame.style.transform = "";
        return;
    }

    const scale = width / DESKTOP_WIDTH;
    inexFrame.style.width = DESKTOP_WIDTH + "px";
    inexFrame.style.height = (height / scale) + "px";
    inexFrame.style.transform = "scale(" + scale + ")";
}

function setLayout(desktop) {
    desktopLayout = desktop;
    inexOuter.classList.toggle("mobile", !desktopLayout);
    if (desktopLayout) {
        layoutButton.querySelector("p").innerText = "Desktop";
    } else {
        layoutButton.querySelector("p").innerText = "Mobile";
    }
    fitInex();
}

// dragging the divider, iframes would eat the pointer events so they get turned off while dragging
function startDrag(event) {
    event.preventDefault();
    page.classList.add("dragging");

    const move = (moveEvent) => {
        const rect = page.querySelector(".translate-frames").getBoundingClientRect();
        let fraction = (moveEvent.clientX - rect.left) / rect.width;
        fraction = Math.max(0.2, Math.min(0.8, fraction));
        page.style.setProperty("--translate-split", (fraction * 100) + "%");
    };
    const stop = () => {
        page.classList.remove("dragging");
        window.removeEventListener("pointermove", move);
        window.removeEventListener("pointerup", stop);
    };

    window.addEventListener("pointermove", move);
    window.addEventListener("pointerup", stop);
}

function build() {
    page = document.getElementById("translate-page");
    language = pickLanguage();
    // the cookie has to be there before inex loads
    setLanguageCookie(language);

    const options = languages().map((item) => ({name: languageName(item.Code), value: item.Code}));

    const bar = D2.Div("translate-bar", () => {
        D2.Div("translate-bar-title", () => {
            D2.Image("logo", "/public/img/branding/icon_monochrome.svg");
            D2.Text("h1", "Translate");
        });

        languageDropdown = D2.Dropdown(options, language, true, (value) => {
            setLanguage(value);
        });

        pickButton = D2.IconButton("mouse-pointer-click", "Pick strings");
        pickButton.setAttribute("tooltip", "Click a string on the site to open it on Weblate. You can also hold Alt");
        pickButton.addEventListener("click", () => {
            setPickMode(!pickMode);
        });

        D2.Div("translate-path", () => {
            pathInput = D2.Input("/", "text", "/");
            pathInput.addEventListener("keydown", (event) => {
                if (event.key === "Enter") {
                    navigateInex(pathInput.value.trim());
                }
            });
        });

        layoutButton = D2.IconButton("monitor-smartphone", "Desktop");
        layoutButton.addEventListener("click", () => {
            setLayout(!desktopLayout);
        });

        statusText = D2.Text("p", "", "translate-status");
    });

    const frames = D2.Div("translate-frames", () => {
        weblateFrame = D2.CustomPlus("iframe", "translate-weblate", {src: weblateUrl(), title: "Weblate"});

        const divider = D2.Div("translate-divider");
        divider.addEventListener("pointerdown", startDrag);

        inexOuter = D2.Div("translate-inex", () => {
            inexFrame = D2.CustomPlus("iframe", "", {src: "/", title: "Osekai"});
        });
    });

    page.appendChild(bar);
    page.appendChild(frames);

    new ResizeObserver(fitInex).observe(inexOuter);
    window.addEventListener("message", onMessage);

    setStatus("Press \"Show on Osekai\" on Weblate, or pick a string here");
}

if (document.readyState === "loading") {
    document.addEventListener("DOMContentLoaded", build);
} else {
    build();
}
