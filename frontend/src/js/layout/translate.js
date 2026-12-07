// translate mode overlay, the inex side of /translate
// finds the markers i18n.js and Translations::Mark wrap every message in, strips them out and remembers where each message ended up,
// then talks to the /translate page around it: picking a string sends it to weblate, weblate asks us to locate one

import {D2} from "../utils/d2";
import {debounce} from "../utils/debounce";
import {DoRequest} from "../utils/requests";
import {otabOwner} from "../ui/otabs";

import "../../css/layout/translate.css";

const MARK_START = "";
const MARK_ID_END = "";
const MARK_END = "";
const MARKER_TEST = /[-]/;
const MARKER_STRIP = /([^]*)|/g;

const ATTRIBUTES = ["title", "placeholder", "aria-label", "alt", "tooltip", "value"];

// every message we've found, by kind:
// text {id, range, startNode, endNode}, attribute {id, element, attribute}, tooltip {id, element}, title {id}
let found = [];
// ids rendered on this page, sent to the server so /translate knows where to find them
let seen = new Set();
let reported = new Set();

let pickMode = false;
let altHeld = false;
let hovered = null;
let located = [];
let locateTimer = 0;
let locateRequest = null;
// set when the string is hidden and the best we can do is point at what it's inside
let locatedParent = null;

// last time the page changed, locate waits for it to go quiet before saying a string isn't here
let lastMutation = performance.now();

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
        found.push({
            id: item.id,
            kind: "text",
            range,
            startNode: item.startNode,
            endNode: item.endNode,
            empty: range.collapsed,
        });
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
            // index.js turns [tooltip] into tippy, so that one counts as a tooltip
            if (attribute === "tooltip") {
                found.push({id, kind: "tooltip", element});
            } else {
                found.push({id, kind: "attribute", element, attribute});
            }
            seen.add(id);
        }
    }

    // index.js turns [tooltip] into tippy and drops the attribute, so the text lives on the instance
    const tip = element._tippy;
    if (tip && typeof tip.props.content === "string" && MARKER_TEST.test(tip.props.content)) {
        const ids = [];
        tip.setContent(stripMarkers(tip.props.content, ids));
        for (const id of ids) {
            found.push({id, kind: "tooltip", element});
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

    // only the current title counts
    found = found.filter((item) => item.kind !== "title");
    for (const id of ids) {
        found.push({id, kind: "title"});
        seen.add(id);
    }
}

function scan(root) {
    scanText(root);
    scanAttributes(root);
    scanTitle();
    reportSeen();
}

// drops anything that got removed from the page.
// a range whose text node gets removed doesn't go away, it collapses onto the parent, so the nodes get checked too
function prune() {
    found = found.filter((item) => {
        if (item.kind === "title") return true;

        if (item.kind === "text") {
            if (!item.startNode.isConnected) return false;
            if (!item.endNode.isConnected) return false;
            if (item.range.collapsed && !item.empty) return false;
            return true;
        }

        return item.element.isConnected;
    });
}

function elementOf(item) {
    if (item.kind === "text") {
        return item.startNode.parentElement;
    }
    if (item.kind === "title") {
        return null;
    }
    return item.element;
}

function isVisible(element) {
    if (element == null) return false;

    const rect = element.getBoundingClientRect();
    if (rect.width === 0 || rect.height === 0) return false;

    if (element.checkVisibility) {
        return element.checkVisibility({opacityProperty: true, visibilityProperty: true});
    }
    return true;
}

function rectsOf(item) {
    if (item.kind === "title") return [];
    if (!isVisible(elementOf(item))) return [];

    let rects = [];
    if (item.kind === "text") {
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
    if (locatedParent) {
        items.push({item: {kind: "element", element: locatedParent}, className: "translate-box translate-box-parent"});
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

// other sites can't be translated and usually won't load in a frame, so they get their own tab
function openOutsideLinks(event) {
    if (!inFrame()) return;

    const link = event.target.closest("a[href]");
    if (link == null) return;
    if (link.target === "_blank") return;

    const url = new URL(link.href, window.location.href);
    if (url.protocol !== "http:" && url.protocol !== "https:") return;
    if (url.origin === window.location.origin) return;

    event.preventDefault();
    window.open(url.href, "_blank", "noopener");
}

function onClick(event) {
    if (!picking()) {
        openOutsideLinks(event);
        return;
    }

    prune();
    const item = itemAt(event.clientX, event.clientY);
    if (item == null) return;

    // picking shouldn't follow links or open things
    event.preventDefault();
    event.stopImmediatePropagation();

    located = [item];
    locatedParent = null;
    draw();
    send({type: "select", id: item.id});
}

function scrollToElement(element) {
    if (element == null) return;

    const rect = element.getBoundingClientRect();
    if (rect.top >= 0 && rect.bottom <= window.innerHeight) return;

    element.scrollIntoView({block: "center", behavior: "smooth"});
}

function pageQuiet() {
    if (document.readyState !== "complete") return false;

    // requests.js shows this while anything is loading
    const loader = document.getElementById("request-loader");
    if (loader && !loader.classList.contains("loader-hidden")) return false;

    return performance.now() - lastMutation > 300;
}

// opens whatever is hiding the element: an inactive otab or a closed dropdown. true if it changed anything
function revealElement(element) {
    let changed = false;

    // nested ones, a tab inside a dropdown and so on
    for (let i = 0; i < 4; i++) {
        let changedThisRound = false;

        const tab = element.closest("[otab-name].otab-hidden");
        if (tab) {
            const container = tab.parentElement.closest("[otab-container]");
            const name = tab.getAttribute("otab-name");
            if (container) {
                for (const button of container.querySelectorAll("[otab-button]")) {
                    if (button.getAttribute("otab-button") !== name) continue;
                    if (otabOwner(button) !== container) continue;
                    button.click();
                    changedThisRound = true;
                    break;
                }
            }
        }

        const dropdownElement = element.closest("[dropdown]");
        if (dropdownElement && !dropdownElement.classList.contains("jsdropdown-open")) {
            let instance = dropdownElement.dropdown;
            if (instance == null && window.DropdownInstances) {
                window.DropdownInstances.forEach((candidate) => {
                    if (candidate.dropdown === dropdownElement) instance = candidate;
                });
            }
            if (instance) {
                instance.open();
                changedThisRound = true;
            }
        }

        if (!changedThisRound) break;
        changed = true;
    }

    return changed;
}

function nearestVisibleParent(element) {
    let current = element;
    while (current && current !== document.body) {
        if (isVisible(current)) return current;
        current = current.parentElement;
    }
    return null;
}

function finishLocate(request, result, extra = {}) {
    clearTimeout(locateTimer);
    locateRequest = null;
    draw();

    const message = {type: "located", request: request.request, id: request.id, result};
    for (const key in extra) {
        message[key] = extra[key];
    }
    send(message);
}

function showLocated(request, items, result) {
    located = items;
    locatedParent = null;

    const kinds = [];
    for (const item of items) {
        if (!kinds.includes(item.kind)) kinds.push(item.kind);
        // the text is in the tooltip, so show it
        if (item.kind === "tooltip" && item.element._tippy) {
            item.element._tippy.show();
        }
    }

    const attributes = [];
    for (const item of items) {
        if (item.kind === "attribute" && !attributes.includes(item.attribute)) attributes.push(item.attribute);
    }

    scrollToElement(elementOf(items[0]));
    finishLocate(request, result, {count: items.length, kinds, attributes});
}

// answers as soon as the string is visible, or once the page has gone quiet and it still isn't.
// a hidden string gets its tab/dropdown opened, otherwise whatever it's inside gets pointed at
function locate(requestId, id) {
    clearTimeout(locateTimer);

    const request = {request: requestId, id, started: performance.now(), revealed: false};
    locateRequest = request;
    located = [];
    locatedParent = null;
    draw();

    const tick = () => {
        if (locateRequest !== request) return;
        prune();

        const items = found.filter((item) => item.id === id);
        const visible = items.filter((item) => rectsOf(item).length > 0);

        if (visible.length > 0) {
            let result = "found";
            if (request.revealed) result = "revealed";
            showLocated(request, visible, result);
            return;
        }

        const waitedTooLong = performance.now() - request.started > 4000;
        if (!pageQuiet() && !waitedTooLong) {
            locateTimer = setTimeout(tick, 100);
            return;
        }

        if (items.length === 0) {
            finishLocate(request, "absent");
            return;
        }

        const onPage = items.filter((item) => item.kind !== "title");
        if (onPage.length === 0) {
            finishLocate(request, "title");
            return;
        }

        // try opening what hides it once, then give the page a moment to show it
        if (!request.revealed) {
            request.revealed = true;
            let changed = false;
            for (const item of onPage) {
                if (revealElement(elementOf(item))) changed = true;
            }
            if (changed) {
                request.started = performance.now();
                lastMutation = performance.now();
                locateTimer = setTimeout(tick, 150);
                return;
            }
        }

        const parent = nearestVisibleParent(elementOf(onPage[0]));
        located = [];
        locatedParent = parent;
        scrollToElement(parent);

        let result = "hidden";
        if (parent) result = "inside";
        finishLocate(request, result);
    };

    tick();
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
        locate(message.request, message.id);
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
        if (located.length === 0 && hovered == null && locatedParent == null) return;
        draw();
    });
}

export function InitTranslateOverlay() {
    layer = D2.Div("translate-overlay");
    document.body.appendChild(layer);

    scan(document.body);

    const observer = new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            // our own boxes don't count as the page changing
            if (mutation.target === layer || layer.contains(mutation.target)) continue;
            lastMutation = performance.now();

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
            locatedParent = null;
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
