// translate mode overlay, the inex side of /translate
// finds the markers i18n.js and Translations::Mark wrap every message in, strips them out and remembers where each message ended up,
// then talks to the /translate page around it: picking a string sends it to weblate, weblate asks us to locate one

import {D2} from "../utils/d2";
import {debounce} from "../utils/debounce";
import {DoRequest} from "../utils/requests";

import "../../css/layout/translate.css";

const MARK_START = "";
const MARK_ID_END = "";
const MARK_END = "";
const MARKER_TEST = /[-]/;
const MARKER_STRIP = /([^]*)|/g;

const ATTRIBUTES = ["title", "placeholder", "aria-label", "alt", "tooltip", "value"];

// every message we've found, {id, range} for text and {id, element} for attributes and tooltips
let found = [];
// ids rendered on this page, sent to the server so /translate knows where to find them
let seen = new Set();
let reported = new Set();

let pickMode = false;
let altHeld = false;
let hovered = null;
let located = [];
let locateTimer = 0;

let layer = null;

function inFrame() {
    return window.parent !== window;
}

function send(message) {
    if (!inFrame()) return;
    message.source = "inex-translate";
    window.parent.postMessage(message, window.location.origin);
}

// strips markers out of a plain string, ids get pushed into the array
function stripMarkers(text, ids) {
    return text.replace(MARKER_STRIP, (match, id) => {
        if (id !== undefined) {
            ids.push(id);
        }
        return "";
    });
}

function skipNode(node) {
    let parent = node.parentElement;
    if (parent == null) return true;
    if (parent.closest("script, style, noscript")) return true;
    return false;
}

// markers can open in one text node and close in another when a message has <0> tags, so this keeps a stack across the walk
function scanText(root) {
    const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
    const open = [];
    const closed = [];

    let node = walker.nextNode();
    while (node) {
        const text = node.nodeValue;

        if (MARKER_TEST.test(text) && !skipNode(node)) {
            let out = "";
            let i = 0;

            while (i < text.length) {
                const char = text[i];

                if (char === MARK_START) {
                    const idEnd = text.indexOf(MARK_ID_END, i);
                    if (idEnd === -1) {
                        i++;
                        continue;
                    }
                    open.push({id: text.slice(i + 1, idEnd), startNode: node, startOffset: out.length});
                    i = idEnd + 1;
                    continue;
                }

                if (char === MARK_END) {
                    const start = open.pop();
                    if (start) {
                        start.endNode = node;
                        start.endOffset = out.length;
                        closed.push(start);
                    }
                    i++;
                    continue;
                }

                out += char;
                i++;
            }

            node.nodeValue = out;
        }

        node = walker.nextNode();
    }

    for (const item of closed) {
        const range = document.createRange();
        range.setStart(item.startNode, item.startOffset);
        range.setEnd(item.endNode, item.endOffset);
        found.push({id: item.id, range});
        seen.add(item.id);
    }
}

function scanElement(element) {
    for (const attribute of ATTRIBUTES) {
        const value = element.getAttribute(attribute);
        if (value == null) continue;
        if (!MARKER_TEST.test(value)) continue;

        const ids = [];
        element.setAttribute(attribute, stripMarkers(value, ids));
        for (const id of ids) {
            found.push({id, element});
            seen.add(id);
        }
    }

    // index.js turns [tooltip] into tippy and drops the attribute, so the text lives on the instance
    const tip = element._tippy;
    if (tip && typeof tip.props.content === "string" && MARKER_TEST.test(tip.props.content)) {
        const ids = [];
        tip.setContent(stripMarkers(tip.props.content, ids));
        for (const id of ids) {
            found.push({id, element});
            seen.add(id);
        }
    }
}

function scanAttributes(root) {
    if (root.nodeType !== Node.ELEMENT_NODE) return;

    scanElement(root);
    for (const element of root.querySelectorAll("*")) {
        scanElement(element);
    }
}

function scanTitle() {
    if (!MARKER_TEST.test(document.title)) return;

    const ids = [];
    document.title = stripMarkers(document.title, ids);
    for (const id of ids) {
        seen.add(id);
    }
}

function scan(root) {
    scanText(root);
    scanAttributes(root);
    scanTitle();
    reportSeen();
}

// drops anything that got removed from the page
function prune() {
    found = found.filter((item) => {
        if (item.range) {
            return item.range.startContainer.isConnected;
        }
        return item.element.isConnected;
    });
}

function rectsOf(item) {
    let rects = [];
    if (item.range) {
        rects = Array.from(item.range.getClientRects());
    } else {
        rects = [item.element.getBoundingClientRect()];
    }
    return rects.filter((rect) => rect.width > 0 && rect.height > 0);
}

// smallest message under the pointer, so a link inside a sentence beats the sentence
function itemAt(x, y) {
    let best = null;
    let bestArea = Infinity;

    for (const item of found) {
        for (const rect of rectsOf(item)) {
            if (x < rect.left || x > rect.right || y < rect.top || y > rect.bottom) continue;

            const area = rect.width * rect.height;
            if (area < bestArea) {
                best = item;
                bestArea = area;
            }
        }
    }
    return best;
}

function draw() {
    layer.innerHTML = "";

    const items = [];
    for (const item of located) {
        items.push({item, className: "translate-box translate-box-located"});
    }
    if (hovered) {
        items.push({item: hovered, className: "translate-box translate-box-hover"});
    }

    for (const entry of items) {
        for (const rect of rectsOf(entry.item)) {
            const box = D2.Div(entry.className);
            box.style.left = rect.left + "px";
            box.style.top = rect.top + "px";
            box.style.width = rect.width + "px";
            box.style.height = rect.height + "px";
            layer.appendChild(box);
        }
    }
}

function picking() {
    return pickMode || altHeld;
}

function setHovered(item) {
    if (item === hovered) return;
    hovered = item;
    draw();
}

function onMouseMove(event) {
    altHeld = event.altKey;
    if (!picking()) {
        setHovered(null);
        return;
    }

    prune();
    setHovered(itemAt(event.clientX, event.clientY));
}

function onClick(event) {
    if (!picking()) return;

    prune();
    const item = itemAt(event.clientX, event.clientY);
    if (item == null) return;

    // picking shouldn't follow links or open things
    event.preventDefault();
    event.stopImmediatePropagation();

    located = [item];
    draw();
    send({type: "select", id: item.id});
}

function scrollToItem(item) {
    let element = item.element;
    if (item.range) {
        element = item.range.startContainer.parentElement;
    }
    if (element == null) return;

    const rect = element.getBoundingClientRect();
    if (rect.top >= 0 && rect.bottom <= window.innerHeight) return;

    element.scrollIntoView({block: "center", behavior: "smooth"});
}

// content can load in after the page, so this keeps trying for a bit
function locate(id) {
    clearInterval(locateTimer);
    let attempts = 0;

    const attempt = () => {
        prune();
        located = found.filter((item) => item.id === id && rectsOf(item).length > 0);

        if (located.length > 0) {
            clearInterval(locateTimer);
            scrollToItem(located[0]);
            draw();
            send({type: "located", id, count: located.length});
            return;
        }

        attempts++;
        if (attempts >= 10) {
            clearInterval(locateTimer);
            draw();
            // it might be on the page but hidden, a popup or tab that isn't open
            send({type: "located", id, count: 0, rendered: seen.has(id)});
        }
    };

    attempt();
    if (located.length === 0) {
        locateTimer = setInterval(attempt, 500);
    }
}

function onMessage(event) {
    if (event.origin !== window.location.origin) return;
    if (event.source !== window.parent) return;

    const message = event.data;
    if (message == null || message.source !== "inex-translate-page") return;

    if (message.type === "pick") {
        pickMode = message.enabled;
        if (!pickMode) setHovered(null);
    }

    if (message.type === "locate") {
        locate(message.id);
    }
}

const reportSeen = debounce(() => {
    const ids = [];
    for (const id of seen) {
        if (reported.has(id)) continue;
        ids.push(id);
    }
    if (ids.length === 0) return;

    for (const id of ids) {
        reported.add(id);
    }
    DoRequest("POST", "/api/translate/seen", {path: window.location.pathname, ids}).catch(() => {});
}, 2000);

let redrawQueued = false;
function queueRedraw() {
    if (redrawQueued) return;
    redrawQueued = true;
    requestAnimationFrame(() => {
        redrawQueued = false;
        if (located.length === 0 && hovered == null) return;
        draw();
    });
}

export function InitTranslateOverlay() {
    layer = D2.Div("translate-overlay");
    document.body.appendChild(layer);

    scan(document.body);

    const observer = new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            if (mutation.type === "childList") {
                for (const node of mutation.addedNodes) {
                    if (node === layer || layer.contains(node)) continue;
                    if (node.nodeType === Node.ELEMENT_NODE) {
                        scan(node);
                    }
                    if (node.nodeType === Node.TEXT_NODE && node.parentNode) {
                        scan(node.parentNode);
                    }
                }
            }
            if (mutation.type === "characterData" && mutation.target.parentNode && MARKER_TEST.test(mutation.target.nodeValue)) {
                scan(mutation.target.parentNode);
            }
            if (mutation.type === "attributes") {
                scanElement(mutation.target);
            }
        }
    });
    observer.observe(document.documentElement, {
        childList: true,
        subtree: true,
        characterData: true,
        attributes: true,
        attributeFilter: ATTRIBUTES,
    });

    // the title isn't in body
    const titleElement = document.querySelector("title");
    if (titleElement) {
        new MutationObserver(scanTitle).observe(titleElement, {childList: true, characterData: true, subtree: true});
    }

    document.addEventListener("mousemove", onMouseMove, {passive: true});
    document.addEventListener("click", onClick, true);
    document.addEventListener("keydown", (event) => {
        altHeld = event.altKey;
        if (event.key === "Escape") {
            located = [];
            draw();
        }
    });
    document.addEventListener("keyup", (event) => {
        altHeld = event.altKey;
        if (!picking()) setHovered(null);
    });
    window.addEventListener("scroll", queueRedraw, {passive: true, capture: true});
    window.addEventListener("resize", queueRedraw);
    window.addEventListener("message", onMessage);

    send({type: "page", path: window.location.pathname + window.location.search, title: document.title});
}
